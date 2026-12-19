# FansAPI engineering exercise

A small Laravel 13 service that fetches OnlyFans profiles in background jobs (Redis, Horizon, Scout), with the incident of the brief reproduced, fixed and measured.

How AI was used is in [AI.md](AI.md). Raw results are in [results/](results/).

## Run it

You need PHP 8.3 or newer with the `redis` extension, Composer, and a Redis server on `127.0.0.1:6379`.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

php artisan serve          # terminal 1
php artisan horizon        # terminal 2
php artisan schedule:work  # terminal 3, optional: queues the due profiles every minute
php artisan test           # 31 tests
```

Open http://127.0.0.1:8000. It is a test page with one box per feature. Nothing on it runs without a click.

**The real profile.** With the default `.env` the app calls the real site. Click **Queue refresh** (box 03), then **Load saved** (box 04): `madison420ivy` is saved with its likes and its full answer (87 fields on 19 December 2026). No login and no account are used: it is the request a logged-out browser sends. The token and the signing rules in `config/services.php` are the public values the site gives to every visitor, they are not credentials.

**The incident.** It runs against a fake OnlyFans that lives in the app. Set this line in `.env`, then restart Horizon:

```
ONLYFANS_BASE_URL=http://127.0.0.1:8000/api/fake-onlyfans
```

Then, on the page:

1. Handler **Broken**, answer **New format** (box 01), **Queue refresh**: the job is "completed" in Horizon and the profile holds 0 likes.
2. Handler **Fixed**, **Reset profile**, **Queue refresh** again: 121,000 likes, revision 11.
3. **Run workload** (box 05) on each handler gives the before and after numbers below.

## The failure

Nothing was deployed. The upstream changed: `likes` moved inside `profile`, and some requests got a 429 with no `Retry-After` or a 500 with an empty body. The handler read `likes` at the top level, used 0 when it was missing, and counted every answer as a success.

What each handler does, starting from the last valid profile (120,000 likes, revision 10):

| Upstream answer | Broken handler | Fixed handler |
| --- | --- | --- |
| Old format, `likes: 120000`, revision 10 | saves 120,000, success | saves 120,000, success |
| New format, `profile.likes: 121000`, revision 11 | **saves 0 likes**, success | saves 121,000, revision 11 |
| 429, no `Retry-After` | **saves 0 likes**, success | keeps 120,000, records `rate_limited`, pauses the account, retries |
| 500, empty body | **saves 0 likes**, success | keeps 120,000, records `server_error`, retries later |
| Revision 10 arriving after revision 11 | **overwrites the newer data** | ignored, recorded as `stale` |

So the workers reported completed jobs while the profiles went empty: a completed job says nothing about the data.

## Evidence

- **Failing tests first.** Commit `4f0faa0` adds the tests, they fail, and commit `88bed0f` is the fix. The broken handler is still in the code, so you can see it again: `PROFILE_HANDLER=broken php artisan test` gives 17 failures out of 31 ([results/tests-before.txt](results/tests-before.txt)). With the fix: 31 passed, 99 assertions ([results/tests-after.txt](results/tests-after.txt)).
- **The tests cover** the format bug (old, new and real format), failed requests (429, 500, timeout, 404, a body that is not JSON), invalid likes (missing, negative, not a number, and zero which is valid), duplicate execution, an older answer arriving last, each retry rule, and the 24 / 72 hour schedule.
- **The workload** below, with the stored data checked after each run.

## The fix

**Data** ([FixedProfileHandler.php](app/Services/OnlyFans/FixedProfileHandler.php)). An answer is validated before anything is saved:

1. A failed request (429, 5xx, 4xx) is never read.
2. The body must be a JSON object.
3. Likes are read at the top level, inside `profile`, or from `favoritedCount` (the real site).
4. Missing, negative or non-numeric likes are rejected. Zero is valid.
5. When the profile has a revision, the answer must bring one that is not older.
6. Only then the profile is saved. A rejected answer changes no data: it sets `last_failed_at` and `last_error`, and `last_success_at` does not move.

Every request also leaves one row in `refresh_attempts` (job, attempt, result, HTTP status, error), so the last attempt, the last success and the failure details stay apart. A username is unique in the database, so duplicate jobs cannot create a second profile.

**Queue** ([RefreshProfileJob.php](app/Jobs/RefreshProfileJob.php)). Each failure has its own rule:

| Failure | What the job does |
| --- | --- |
| 429 | Pauses the whole account for a random 10 to 20 seconds. Its other jobs wait and send no request, so they use no worker time. |
| Timeout | Retries after 5 seconds x the attempt. |
| 5xx | Retries after 10 seconds x the attempt. |
| 404, invalid data | Fails now. A retry cannot help. |
| Any of them, 5th attempt | Fails for good. The profile keeps its last valid data and waits for its next normal refresh. |

**Schedule** ([QueueDueProfiles.php](app/Console/Commands/QueueDueProfiles.php)). A profile above 100,000 likes is due again after 24 hours, all the others after 72 hours (exactly 100,000 is in the 72 hour group). Every minute a command takes up to 500 due profiles, claims each one in a single query (`locked_at`) and queues its job. A claimed profile is not queued again, so pending work is never scheduled twice.

## Before and after

The workload queues 36 jobs at once: account A has 30 profiles and is rate limited for 20 seconds, account B has 6 healthy profiles. A's jobs are queued first. The fake answers in 300 ms, Horizon runs up to 3 workers.

| Same workload | Before (broken handler) | After (fix) |
| --- | --- | --- |
| Account B, successful refreshes | 6 reported, **0 real** | 6 |
| Account A, successful refreshes | 30 reported, **0 real** | 30, after the limit cleared |
| Requests per successful refresh, account A | 1.0 reported, no real success | 1.03 (31 requests for 30 profiles) |
| Longest wait of a job, account B | 6.9 s, behind account A | 3.0 s |
| Longest wait of a job, account A | 5.9 s | 27.1 s, waiting for its rate limit on purpose |
| Stored data | 36 profiles hold **0 likes** | 36 profiles hold 121,000 likes, revision 11 |
| Jobs failed for good | 0 | 0 |

"Longest wait of a job" is the age of the oldest waiting job: the time from the moment it was queued to its first request to the upstream.

After the fix, account B is finished at second 5 while account A is still rate limited, and account A recovers alone at second 28 ([results/workload-after.txt](results/workload-after.txt), [results/workload-before.txt](results/workload-before.txt)). In between, with the data fix but before the queue fix (commit `b9aa3c3`), account A stayed at 0 of 30 and never recovered, and account B still waited 7 seconds behind it.

## Timeouts, duplicates and the replay

| Setting | Value | Meaning |
| --- | --- | --- |
| Request timeout | 5 s (`ONLYFANS_TIMEOUT`) | How long one request waits for the upstream. |
| Job timeout | 30 s (`#[Timeout(30)]`) | The worker kills a job that runs longer. |
| Worker timeout | 60 s (`config/horizon.php`) | The same limit for jobs that set none. |
| Redis `retry_after` | 90 s (`config/queue.php`) | A job that was taken and never acknowledged is given to another worker after this time. |

The order must stay request < job < `retry_after`. If `retry_after` was shorter than the job timeout, Redis would give a job that is still running to a second worker. Here a job is killed at 30 seconds, long before Redis gives it away at 90. If two workers still run the same attempt, the data is safe: the profile is read again before the save, an older revision is refused, and the username is unique. The next guard I would add is a lock per profile.

**Replay** (box 07). The job is taken from the real Redis queue and run, so the database is written. Its acknowledgement is never sent, as if the worker died. Redis gives the same job back and it runs a second time. Result: the same job id with attempt 1 then 2, one profile, the same likes and revision, two requests recorded.

- It proves: a second delivery of the same job creates no duplicate and changes no valid data.
- It does not prove: a kill at any exact line (for example between the save and the attempt row), the real 90 seconds under Horizon (the test uses 1 second), two workers at the same moment, or the behaviour of another database under load.

## Logs and memory

`storage/logs/refresh.log` has one line per request, enough to follow one profile or one job:

```
[17:45:06] refresh rate_limited {"account_id":2,"profile_id":183,"username":"account-a-1","job_id":"4d3270e8-9bf4-4f54-9b63-b546db5e3dc1","attempt":1,"waited_ms":2089,"http_status":429,"error":"The upstream answered HTTP 429.","memory_mb":38.5}
[17:45:06] refresh waiting {"account_id":2,"profile_id":185,"username":"account-a-3","job_id":"4f2bb176-05da-490a-9246-2318672609d6","attempt":1,"error":"The account is paused after a rate limit."}
[17:45:27] refresh success {"account_id":2,"profile_id":185,"username":"account-a-3","job_id":"4f2bb176-05da-490a-9246-2318672609d6","attempt":2,"waited_ms":23097,"http_status":200,"error":null,"memory_mb":38.5}
```

No header, token, cookie or body is logged. After the workload, a search of all the log files for the token, the signing secret and the signed headers finds 0 lines.

Memory stays low because a job carries one profile id and handles one profile, and the scheduler loads ids only, 500 at a time. A worker peaked at 38.5 MB during the workload, and Horizon restarts a worker above 128 MB.

## Decisions

### Database: SQLite

I chose SQLite so you can run this project with no database setup: the whole database is one file.

The trade-off is that SQLite lets only one worker write at a time, where MySQL lets many write together. That is enough for the small local workload of this exercise. In production I would use MySQL.

## Remaining limits

- **The signing rules of the site change.** I read them from the site on 17 December. When they rotate, the real site answers 4xx, the profile keeps its last valid data, and `config/services.php` must be updated. The **Real format** answer of the fake serves the response saved on 19 December, so the full path still works offline.
- **The real site sends no `revision`.** The "older answer arriving last" guard works with the brief's format. For real profiles there is nothing to compare, so the last answer wins.
- **Only a rate limited account is isolated.** A busy account that gets valid answers still shares the queue in arrival order. The next step is a cap of running jobs per account.
- **The pause is a fixed random range** (10 to 20 seconds). It does not grow when the limit lasts, and I do not know if the real site limits by account, by IP or by token.
- **After 5 attempts** a profile waits for its next 24 or 72 hour refresh. There is no earlier retry.
- **A claim expires after 60 minutes.** If the queue is ever more than an hour late, the scheduler queues some profiles a second time. The data stays correct, the load goes up.
- **The test page has no login.** It is a bench for this exercise, not something to deploy.

## Production plan

**First 15 minutes**

1. Confirm the symptom with data, not with job counts: age of the oldest waiting job, and how many profiles had their likes change to 0 in the last hours.
2. Look at raw upstream answers for a few failing profiles: status codes and body shape. No deployment on our side points to the upstream.
3. Stop the damage: pause the scheduler and the `profile_refresh` queue in Horizon. Not refreshing is safer than saving wrong data. The queued jobs stay in Redis.
4. Note when the first bad write happened. That time is needed for the repair.

**Rollout**

1. The data fix first, on one worker and a small set of profiles. Compare what is saved with the raw answers.
2. Open the queue slowly, then the retry rules and the account pause, then the schedule.
3. Repair: mark the profiles written during the incident as due, in batches, so the scheduler refreshes them without a burst.

**Roll back when** a valid profile changes to a wrong value, the success rate is lower than before the release, requests per success go above 2, or the oldest waiting job keeps getting older at normal traffic. Rolling back means the previous release with the queue paused, never the broken handler running.

**Recovery is verified when** profiles with a `last_success_at` after the fix keep growing, no profile from the incident window still holds 0 likes, a sample of profiles matches the live site, the oldest waiting job stays young, and requests per success are close to 1. Completed jobs are not part of this check.

## 50 million jobs a day

That is about 579 jobs per second on average, and the peak will be higher.

**What I would measure next**

- Peak arrivals against the average. A 24 hour schedule brings the same profiles back at the same time every day.
- Job duration, p50 and p95. Workers needed is arrivals x duration: at 300 ms that is about 175 busy workers on average.
- Requests per successful refresh. At 1.1 the upstream gets 10% more load, during a rate limit much more.
- Database writes per job (four today) and the growth of `refresh_attempts` (one row per request, 50 million a day).
- Redis memory and commands per second, with Horizon's own metrics included.
- The upstream limits: per account, per IP or per token, and the request rate where 429s start.
- The largest accounts: how many profiles the top few hold.

**The likely bottleneck** is the upstream rate limit, before our own capacity. Workers can be added, upstream quota cannot. After it: database writes, then the scheduler, which queues 500 profiles a minute today where this load needs about 35,000.

**Evidence that would confirm it:** 429s rise with the request rate while workers are idle, and the oldest waiting job gets older while worker and database load stay low.

**What I would change first:** a request budget per account, checked before the request is sent, so we stop sending requests we know will be refused. Then spread `next_refresh_at` with a random offset to flatten the peak, and write an attempt row only for failures.

## Time spent

About 5.5 hours of active work over three days (17 to 19 December 2026), measured from the Claude Code session log. Pauses longer than 5 minutes are not counted.
