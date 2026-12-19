# AI.md

## Tools

- **Claude Code** in VS Code, the only AI tool I used. Almost every message ran on Claude Fable 5.2, the first ones on Claude Opus.
- It wrote most of the code. I directed the work, corrected it when it was wrong, and decided what stayed.

## How I worked with it

- **One step at a time.** Each step is one change and one commit.
- **I gave the direction and the corrections.** They are listed below.
- **A test page for everything.** Every feature has a button, so each piece can be run and seen, not only read.
- **Tests before the fix.** I ran them on the broken handler and saw them fail (4 failed, 3 passed), then again after the fix.
- **A session log** was kept all along. This file is written from it.

## What was checked

| Check | Result |
| --- | --- |
| The real profile answer, logged out | 87 fields, likes in `favoritedCount`, no `likes`, no `revision` |
| The signing formula against 8 calls captured in a browser | The same `sign` for all 8 |
| Which headers the real site requires, 7 live calls | All five are required |
| The signed request from Laravel | The real profile comes back |
| The fake site and the broken handler, on the test page | Old format keeps 120,000, new format saves 0 |
| The first 7 tests on the broken handler | 4 failed, 3 passed, as predicted |
| The final suite, then on the broken handler | 31 passed (99 assertions), then 17 failed |
| The workload before and after, with the stored data | The table in the README |
| Retry rules on the real queue | Timeout then recovery on attempt 2, 404 fails at once, 500 gives up after 5 attempts |
| The scheduler on the real queue | First run queued 37, second run 0, a second click on Queue refresh is refused |
| The replay on the real Redis queue | Same job id, attempt 1 then 2, one profile, same data |
| One refresh of the real profile through the queue, final code | 617,384 likes, 87 fields saved |
| Log files searched for the token, the signing secret and the signed headers | 0 lines |
| Setup from a clean copy of the repository | Install, migrate and the 31 tests pass |

## Incorrect suggestions I caught

1. **A removed import.** Claude replaced a `use` line with a full class path. I had it restored, and made it a rule.
2. **Sanctum.** `install:api` installed Sanctum, which this exercise does not need. I had it removed.
3. **A plain string for a known list.** The `outcome` column was a string. I asked for a PHP enum and an enum column.
4. **No `accounts` table.** Claude dropped it from the schema. The brief is about accounts, so I put it back.
5. **README notes instead of work.** Twice Claude proposed a note that excuses a simplification. I refused: build what the brief asks.
6. **A page that polls.** Two boxes reloaded every 2 seconds. I removed that: nothing runs without a click.
7. **A frozen server.** The dev server called the fake on itself and handled one request at a time, so every request hung. The fix is 4 server workers.
8. **Three gaps in the data fix.** It did not check the body is JSON, accepted an answer with no revision for a profile that has one, and did not handle the name like the likes. All three are fixed and tested.
9. **A rule hidden in a query.** The revision check was conditions of the update, then nested ifs. I asked for one plain check before the save.
10. **Too much code.** The plan for the queue fix had an upstream switch, a lock middleware and a live Redis reading. I cut them.

One mistake Claude caught itself: the tests were writing in the same `refresh.log` as the real runs. They now write nothing in it.

One decision I took against its advice: Claude leaned towards MySQL. I chose SQLite so you can run the project with no database setup.

## What is not verified

- **Rate limits of the real site.** I never triggered a real 429. The pause of 10 to 20 seconds is a choice, not a measured value.
- **How long the signing rules stay valid.** They worked from 17 to 19 December 2026.
- **A real worker crash.** The replay loses the acknowledgement on purpose. No process was killed in the middle of a job.
- **Scale.** Everything ran on SQLite with up to 3 workers, for minutes.
- **The 50 million jobs section.** It is reasoning from the brief's numbers. Nothing was measured at that scale.