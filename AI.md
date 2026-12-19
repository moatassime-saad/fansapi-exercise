# AI.md

## Tools

- **Claude Code** in VS Code, the only AI tool I used. Almost every message ran on Claude Fable 5.2, the first ones on Claude Opus.
- It wrote most of the code. I directed the work, reviewed each change, and decided what stayed.

## How I worked with it

- **One change at a time.** For the first sixteen commits (install, signed request, tables, job, fake, broken handler, dashboard, failing tests, data fix) Claude showed one change, I read it and asked questions until I understood it, and only then told it to commit.
- **From the fake site on, I tested each piece myself**, on the test page and in the terminal, because I have to be able to explain it. Claude gave me the steps and did not run them for me. Before that point Claude ran its own checks.
- **A session log** was kept all along: what I asked, what Claude answered, what changed, and every mistake caught. This file is written from it.
- **The last day** I was short on time. I asked Claude to finish the remaining steps in one pass (queue fix, schedule, replay, search, final numbers, the README and this file), one commit per step, and to run every check itself before each commit. The table below says who ran what.

## What was checked

| Check | Result | Run by |
| --- | --- | --- |
| The real profile answer, logged out | 87 fields, likes in `favoritedCount`, no `likes`, no `revision` | Claude fetched it, I read the raw answer |
| The signing formula against 8 calls captured in a browser | The same `sign` for all 8 | Claude |
| Which headers the real site requires, 7 live calls | All five are required | Claude |
| The signed request from Laravel, test route | The real profile comes back | Me |
| The fake site: old format, new format, 429 | Each answers as the brief says | Me |
| Broken handler on the test page | Old format keeps 120,000, new format saves 0 | Me |
| The first 7 tests on the broken handler | 4 failed, 3 passed, as predicted | Me |
| 16 tests after the data fix, then on the broken handler | 16 passed, then 13 failed and 3 passed | Me |
| The final suite, then on the broken handler | 31 passed (99 assertions), then 17 failed | Claude |
| The workload before and after, with the stored data | The table in the README | Claude |
| Retry rules on the real queue | Timeout then recovery on attempt 2, 404 fails at once, 500 gives up after 5 attempts | Claude |
| The scheduler on the real queue | First run queued 37, second run 0, a second click on Queue refresh is refused | Claude |
| The replay on the real Redis queue | Same job id, attempt 1 then 2, one profile, same data | Claude |
| One refresh of the real profile through the queue, final code | 617,384 likes, 87 fields saved | Claude |
| Log files searched for the token, the signing secret and the signed headers | 0 lines | Claude |
| Every button of the test page, in a headless browser | All answer, no script error | Claude |
| Setup from a clean copy of the repository | Install, migrate and the 31 tests pass | Claude |

## Incorrect suggestions I caught

1. **A removed import.** After `horizon:install`, Claude left a full class path in the code where a `use` line had been. I had it restored, and made it a rule.
2. **Sanctum.** `install:api` installed Sanctum, which this exercise does not need. I had it removed, with its table and config.
3. **A plain string for a known list.** The `outcome` column was a string. I asked for a PHP enum and an enum column, so the database refuses an unknown value.
4. **No `accounts` table.** Claude dropped it from the schema. The brief is about accounts (one busy account delays the others), so I put it back.
5. **README notes instead of work.** Twice Claude proposed to write a note that excuses a simplification. I refused: build what the brief asks.
6. **A page that polls.** Claude made two boxes reload every 2 seconds. I removed that: nothing runs without a click.
7. **A frozen server.** "Fetch now" made the dev server call the fake on itself, and it handled one request at a time, so every request hung for 30 seconds. I reported it, the fix is 4 server workers.
8. **Three gaps in the data fix.** In review I found that it did not check the body is JSON first, accepted an answer with no revision for a profile that has one, and did not handle the name like the likes. All three are fixed and tested.
9. **A rule hidden in a query.** The revision check was written as conditions of the update, then as nested ifs. I asked for one plain check before the save, with the reason recorded.
10. **Too much code.** The plan for the last steps had an upstream switch, a lock middleware and a live Redis reading. I cut them: the brief asks for a small app.

One mistake Claude caught itself: the tests were writing in the same `refresh.log` as the real runs. They now write nothing in it.

One decision I took against its advice: Claude leaned towards MySQL. I chose SQLite so you can run the project with no database setup, and wrote the trade-off in the README.

## What is not verified

- **The checks marked "Claude" were run by the tool on my laptop.** I did not repeat every one of them by hand before the deadline.
- **Rate limits of the real site.** I never triggered a real 429, so its body, its headers and how long it lasts are unknown to me. The pause of 10 to 20 seconds is my choice, not a measured value.
- **How long the signing rules stay valid.** They worked from 17 to 19 December 2026.
- **A real worker crash.** The replay loses the acknowledgement on purpose. No process was killed in the middle of a job, and the real 90 seconds of `retry_after` were not waited for.
- **More than 3 workers, another database, hours of running.** Everything ran on SQLite with up to 3 workers, for minutes. The scheduler was run one minute at a time, not left running.
- **The 50 million jobs section.** It is reasoning from the brief's numbers and from what this small workload showed. Nothing was measured at that scale.