# FansAPI engineering exercise

A small Laravel 13 service that fetches OnlyFans profiles in background jobs (Redis, Horizon, Scout). The incident of the brief is reproduced, fixed and measured. AI use is in [AI.md](AI.md), raw results in [results/](results/).

## Run it

You need PHP 8.3 or newer with the `redis` extension, Composer, and Redis on `127.0.0.1:6379`.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

php artisan serve          # terminal 1
php artisan horizon        # terminal 2
php artisan schedule:work  # optional: queues the due profiles every minute
php artisan test           # 31 tests
```

Open http://127.0.0.1:8000: a test page with one box per feature.

- **Real profile.** With the default `.env`, click **Queue refresh** then **Load saved**: `madison420ivy` is saved with its likes and its full answer (87 fields). No login is used. The token and the signing rules in `config/services.php` are the public values the site gives to every visitor.
- **Incident.** Set `ONLYFANS_BASE_URL=http://127.0.0.1:8000/api/fake-onlyfans` in `.env` and restart Horizon. Handler **Broken**, answer **New format**, **Queue refresh**: the job is "completed" and the profile holds 0 likes. Handler **Fixed**, **Reset profile**, **Queue refresh**: 121,000 likes. **Run workload** on each handler gives the numbers below.

## The failure

Nothing was deployed. The upstream moved `likes` inside `profile`, and some requests got a 429 with no `Retry-After` or a 500 with an empty body. The handler read `likes` at the top level, used 0 when it was missing, and counted every answer as a success. So jobs "completed" while profiles went empty.

Starting from the last valid profile (120,000 likes, revision 10):

| Upstream answer | Broken handler | Fixed handler |
| --- | --- | --- |
| Old format, `likes: 120000`, revision 10 | saves 120,000 | saves 120,000 |
| New format, `profile.likes: 121000`, revision 11 | **saves 0 likes**, success | saves 121,000, revision 11 |
| 429, no `Retry-After` | **saves 0 likes**, success | keeps 120,000, pauses the account, retries |
| 500, empty body | **saves 0 likes**, success | keeps 120,000, retries later |
| Revision 10 arriving after revision 11 | **overwrites the newer data** | ignored |

## The fix

- **Data.** An answer is validated before anything is saved: the request succeeded, the body is JSON, the likes are a number of 0 or more (read at the top level, inside `profile`, or from `favoritedCount` on the real site), and the revision is not older than the saved one. A rejected answer changes no data. It is recorded as a failure, apart from the last success.
- **Queue.** A 429 pauses the whole account for a random 10 to 20 seconds, and its other jobs wait without a request. A timeout is retried after 5 seconds x the attempt, a 5xx after 10 seconds x the attempt. A 404 or invalid data fails at once. After 5 attempts a job fails for good.
- **Schedule.** Above 100,000 likes a profile is due every 24 hours, all the others every 72 hours (exactly 100,000 included). Every minute a command claims up to 500 due profiles and queues them. A claimed profile is never queued twice.

## Evidence: before and after

**Tests.** They were written and run on the broken handler before the fix: 7 tests then, 4 failed and 3 passed. Today `PROFILE_HANDLER=broken php artisan test` gives 17 failures out of 31, and the fix gives 31 passed.

**Workload.** 36 jobs queued at once: account A first (30 profiles, rate limited for 20 seconds), then account B (6 healthy profiles).

| Same workload | Before (broken handler) | After (fix) |
| --- | --- | --- |
| Successful refreshes, account B | 6 reported, **0 real** | 6, done at second 5 |
| Successful refreshes, account A | 30 reported, **0 real** | 30, at second 28 when the limit cleared |
| Requests per successful refresh, account A | 1.0 reported, no real success | 1.03 |
| Oldest waiting job, account B | 6.9 s, behind account A | 3.0 s |
| Stored data | 36 profiles hold **0 likes** | 36 profiles hold 121,000 likes |

## Timeouts, replay, logs

- **Timeouts.** Request 5 s, job 30 s, worker 60 s, Redis `retry_after` 90 s. The order matters: if `retry_after` was shorter than the job timeout, Redis would give a running job to a second worker. If two workers still run the same attempt, the data is safe: the profile is read again before the save, an older revision is refused, and the username is unique.
- **Replay** (box 07). A job is taken from Redis and run, its acknowledgement is never sent, and Redis delivers it again. Result: the same job id, attempt 1 then 2, one profile, the same data. It proves a second delivery changes nothing. It does not prove a kill at an exact line, the real 90 seconds (the test uses 1), or two workers at the same moment.
- **Logs.** `storage/logs/refresh.log` has one line per request, with the account, profile, job and attempt. No header, token or body is logged: a search of the logs for them finds nothing.
- **Memory.** A job handles one profile. A worker peaked at 38.5 MB during the workload.

## Database: SQLite

I chose SQLite so you can run this project with no database setup: the whole database is one file.

The trade-off is that SQLite lets only one worker write at a time, where MySQL lets many write together. That is enough for the small local workload of this exercise. In production I would use MySQL.

## Remaining limits

- **The signing rules of the site change.** When they do, the real site answers 4xx, the profile keeps its last valid data, and `config/services.php` must be updated. The **Real format** answer of the fake still shows the full path.
- **The real site sends no `revision`**, so the "older answer arriving last" guard only works with the brief's format.
- **Only a rate limited account is isolated.** A busy account with valid answers still shares the queue in arrival order.
- **I never saw a real 429**, so the pause of 10 to 20 seconds is a choice, not a measured value.

## Production plan

- **First 15 minutes.** Confirm with data, not job counts: the age of the oldest waiting job, and the profiles whose likes went to 0. Look at raw upstream answers. Pause the scheduler and the queue: not refreshing is safer than saving wrong data. Note when the first bad write happened.
- **Rollout.** The data fix first, on one worker and a few profiles, compared with the raw answers. Then open the queue slowly. Then mark the profiles written during the incident as due, in batches.
- **Roll back when** a valid profile gets a wrong value, the success rate drops, or the oldest waiting job keeps getting older. Rolling back means the previous release with the queue paused.
- **Recovery is verified when** no profile from the incident still holds 0 likes, a sample matches the live site, the oldest waiting job stays young, and requests per success are close to 1. Completed jobs are not proof.

## 50 million jobs a day

About 579 jobs per second on average.

- **Measure next:** peak arrivals, job duration (at 300 ms that is about 175 busy workers), requests per success, database writes per job, Redis memory, the upstream limits, and the largest accounts.
- **Likely bottleneck:** the upstream rate limit. Workers can be added, upstream quota cannot. Then database writes, then the scheduler: it queues 500 profiles a minute today, this load needs about 35,000.
- **Evidence:** 429s rise with the request rate while workers are idle.
- **First change:** a request budget per account, checked before the request is sent.

## Time spent

About 4 hours over three days (17 to 19 December 2026).
