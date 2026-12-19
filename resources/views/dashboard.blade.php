<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Refresh bench</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=instrument-serif:400,400i|martian-mono:400,500,600">

    <style>
        :root {
            --paper: #efe8d8;
            --card: #f8f3e7;
            --ink: #17140f;
            --muted: #6f675a;
            --accent: #ff4a1c;
            --ok: #1d7a4c;
            --warn: #b06a00;
            --bad: #c3251d;
            --screen-text: #ece4d1;
            --serif: 'Instrument Serif', Georgia, serif;
            --mono: 'Martian Mono', ui-monospace, 'SF Mono', Menlo, monospace;
        }

        * { box-sizing: border-box; }

        /* The page: warm paper with a light grid, like a lab sheet. */
        body {
            margin: 0;
            color: var(--ink);
            font: 11.5px/1.65 var(--mono);
            background-color: var(--paper);
            background-image:
                linear-gradient(rgba(23, 20, 15, .06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(23, 20, 15, .06) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .sheet { max-width: 1200px; margin: 0 auto; padding: 44px 28px 72px; }

        /* The top: title on the left, upstream and Horizon on the right. */
        .top { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap; }
        .eyebrow { margin: 0 0 10px; text-transform: uppercase; letter-spacing: .18em; color: var(--muted); }
        h1 { margin: 0; font: 400 84px/.9 var(--serif); letter-spacing: -.02em; }
        h1 em { color: var(--accent); }

        .meta { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
        .chip { padding: 6px 12px; border: 1.5px solid var(--ink); background: var(--card); color: var(--ink); text-decoration: none; }
        .chip b { margin-right: 8px; padding: 2px 7px; background: var(--ink); color: var(--paper); font-weight: 500; }
        a.chip:hover { background: var(--accent); color: #fff; }

        /* Under the title: the username on the left, the handler switch on the right. */
        .controls { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap; margin: 40px 0 32px; }

        /* The username that every box works on. */
        .profile { display: flex; align-items: baseline; gap: 16px; flex-wrap: wrap; }
        .profile span, .handler span { text-transform: uppercase; letter-spacing: .18em; }

        /* The handler the jobs use. The broken one is red, so it cannot be missed. */
        .handler { display: flex; align-items: center; gap: 10px; }
        .handler span { margin-right: 6px; }
        button.active[data-handler="broken"] { background: var(--bad); color: #fff; box-shadow: 3px 3px 0 var(--ink); }
        .profile input {
            width: 320px; padding: 4px 2px; border: 0; border-bottom: 2px solid var(--ink); outline: 0;
            background: transparent; color: var(--ink); font: 500 20px var(--mono);
        }
        .profile input:focus { border-color: var(--accent); }
        .profile small { color: var(--muted); font-size: inherit; }

        /* Three boxes in a row, and the saved profile under them. */
        .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 30px; }

        .card {
            position: relative; display: flex; flex-direction: column; padding: 22px 22px 24px;
            background: var(--card); border: 1.5px solid var(--ink); box-shadow: 6px 6px 0 var(--ink);
            animation: rise .5s both;
        }
        .card:nth-child(2) { animation-delay: .08s; }
        .card:nth-child(3) { animation-delay: .16s; }
        .card:nth-child(4) { animation-delay: .24s; }
        .wide { grid-column: 1 / -1; }

        /* An arrow between the boxes of the first row. */
        .arrow::after { content: '→'; position: absolute; top: 24px; right: -25px; font-size: 16px; color: var(--accent); }

        .card header { display: flex; align-items: baseline; gap: 12px; }
        .step { font: italic 400 30px/1 var(--serif); color: var(--accent); }
        h2 { flex: 1; margin: 0; font: 400 30px/1 var(--serif); }
        .hint { min-height: 38px; margin: 10px 0 16px; color: var(--muted); }

        /* The HTTP status of the last answer. */
        .status { padding: 2px 10px; border: 1.5px solid var(--ink); border-radius: 999px; font-weight: 600; }
        .status.ok { background: var(--ok); border-color: var(--ok); color: #fff; }
        .status.warn { background: var(--warn); border-color: var(--warn); color: #fff; }
        .status.bad { background: var(--bad); border-color: var(--bad); color: #fff; }

        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .actions input {
            flex: 1; min-width: 0; padding: 4px 2px; border: 0; border-bottom: 2px solid var(--ink); outline: 0;
            background: transparent; color: var(--ink); font: 500 14px var(--mono);
        }
        .actions input:focus { border-color: var(--accent); }
        button {
            padding: 10px 14px; border: 1.5px solid var(--ink); background: var(--paper); color: var(--ink);
            box-shadow: 3px 3px 0 var(--ink); cursor: pointer;
            font: 500 10.5px var(--mono); text-transform: uppercase; letter-spacing: .08em;
            transition: transform .08s, box-shadow .08s, background .15s;
        }
        button:hover { background: var(--accent); color: #fff; }
        button:active { transform: translate(3px, 3px); box-shadow: none; }

        /* The answer the fake gives right now. */
        button.active { background: var(--ink); color: var(--paper); box-shadow: 3px 3px 0 var(--accent); }

        /* The dark screen that prints an answer. */
        .screen {
            flex: 1; min-height: 150px; max-height: 320px; margin: 0; padding: 14px 16px; overflow: auto;
            background: var(--ink); color: var(--screen-text);
            font: 11px/1.7 var(--mono); white-space: pre-wrap; word-break: break-word;
            outline: 3px solid transparent; outline-offset: 3px;
        }
        .screen.tall { max-height: 520px; }

        /* The saved profile: the numbers on the left, the full row on the right. */
        .split { display: grid; grid-template-columns: 360px minmax(0, 1fr); gap: 30px; }
        .likes strong { display: block; margin-bottom: 10px; font: italic 400 96px/1 var(--serif); letter-spacing: -.02em; }
        .likes span { text-transform: uppercase; letter-spacing: .18em; color: var(--muted); }
        dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 16px; margin: 22px 0 0; padding-top: 16px; border-top: 1.5px solid var(--ink); }
        dt { color: var(--muted); }
        dd { margin: 0; overflow-wrap: anywhere; }

        /* Under each screen: when the last answer came, and how long it took. */
        .note { margin: 12px 0 0; color: var(--muted); }

        /*
         * While a box waits for an answer: a moving bar on top, and its buttons are off.
         * Both start after 0.15 second, so a fast answer shows no flicker.
         */
        .loading::before {
            content: ''; position: absolute; top: -1.5px; left: -1.5px; right: -1.5px; height: 6px;
            background: repeating-linear-gradient(90deg, var(--accent) 0 16px, var(--ink) 16px 32px);
            animation: slide .6s linear infinite, appear .2s .15s both;
        }
        .loading button { pointer-events: none; animation: dim .2s .15s both; }

        @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
        @keyframes slide { to { background-position: 32px 0; } }
        @keyframes appear { from { opacity: 0; } }
        @keyframes dim { to { opacity: .4; } }

        @media (max-width: 960px) {
            .grid, .split { grid-template-columns: minmax(0, 1fr); }
            .arrow::after { display: none; }
            h1 { font-size: 60px; }
            .meta { align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <header class="top">
        <div>
            <p class="eyebrow">FansAPI exercise</p>
            <h1>Refresh <em>bench</em></h1>
        </div>

        <div class="meta">
            <span class="chip"><b>Upstream</b>{{ $upstream }}</span>
            <a class="chip" href="/horizon" target="_blank">Horizon ↗</a>
        </div>
    </header>

    <div class="controls">
        <label class="profile">
            <span>Profile</span>
            <input id="username" value="madison420ivy" spellcheck="false" autocomplete="off" onchange="loadScenario()">
            <small>Every box works on this username.</small>
        </label>

        <div class="handler">
            <span>Handler</span>
            @foreach ($handlers as $mode)
                <button type="button" data-handler="{{ $mode->value }}" @class(['active' => $mode === $handler]) onclick="setHandler('{{ $mode->value }}')">{{ $mode->name }}</button>
            @endforeach
        </div>
    </div>

    <main class="grid">
        <section class="card arrow" id="scenario">
            <header>
                <span class="step">01</span>
                <h2>Fake OnlyFans</h2>
                <span class="status" id="scenario-status">···</span>
            </header>
            <p class="hint">Choose what the fake site answers. The dark button is the answer now. It only matters when the upstream above is the fake.</p>
            <div class="actions">
                @foreach ($scenarios as $scenario)
                    <button type="button" data-scenario="{{ $scenario->value }}" onclick="setScenario('{{ $scenario->value }}')">{{ Str::headline($scenario->name) }}</button>
                @endforeach
            </div>
            <pre class="screen" id="scenario-body">Nothing yet.</pre>
            <p class="note" id="scenario-note">Not called yet.</p>
        </section>

        <section class="card arrow" id="upstream">
            <header>
                <span class="step">02</span>
                <h2>Upstream answer</h2>
                <span class="status" id="upstream-status">···</span>
            </header>
            <p class="hint">Ask the upstream now, and see what a job would receive.</p>
            <div class="actions">
                <button type="button" onclick="fetchUpstream()">Fetch now</button>
            </div>
            <pre class="screen" id="upstream-body">Nothing yet.</pre>
            <p class="note" id="upstream-note">Not called yet.</p>
        </section>

        <section class="card" id="refresh">
            <header>
                <span class="step">03</span>
                <h2>Refresh job</h2>
                <span class="status" id="refresh-status">···</span>
            </header>
            <p class="hint">Put one refresh job on the queue, and follow it until it ends. Every request it makes is listed, retries included.</p>
            <div class="actions">
                <button type="button" onclick="queueRefresh()">Queue refresh</button>
            </div>
            <pre class="screen" id="refresh-body">Nothing yet.</pre>
            <p class="note" id="refresh-note">Not called yet.</p>
        </section>

        <section class="card wide" id="saved">
            <header>
                <span class="step">04</span>
                <h2>Saved profile</h2>
                <span class="status" id="saved-status">···</span>
            </header>
            <p class="hint">What the database holds for this profile.</p>
            <div class="actions">
                <button type="button" onclick="loadSaved()">Load saved</button>
                <button type="button" onclick="resetProfile()">Reset profile</button>
            </div>
            <div class="split">
                <div>
                    <div class="likes">
                        <strong id="likes">—</strong>
                        <span>Likes saved</span>
                    </div>
                    <dl>
                        <dt>Revision</dt>
                        <dd id="revision">—</dd>
                        <dt>Last attempt</dt>
                        <dd id="last_attempt_at">—</dd>
                        <dt>Last success</dt>
                        <dd id="last_success_at">—</dd>
                        <dt>Last failure</dt>
                        <dd id="last_failed_at">—</dd>
                        <dt>Error</dt>
                        <dd id="last_error">—</dd>
                        <dt>Next refresh</dt>
                        <dd id="next_refresh_at">—</dd>
                        <dt>Job pending since</dt>
                        <dd id="locked_at">—</dd>
                    </dl>
                </div>
                <pre class="screen" id="saved-body">Nothing yet.</pre>
            </div>
            <p class="note" id="saved-note">Not called yet.</p>
        </section>

        <section class="card wide" id="workload">
            <header>
                <span class="step">05</span>
                <h2>Two-account workload</h2>
                <span class="status" id="workload-status">···</span>
            </header>
            <p class="hint">
                {{ $workload::ACCOUNT_A }} has {{ $workload::ACCOUNT_A_PROFILES }} profiles and is rate limited for {{ $workload::RATE_LIMIT_SECONDS }} seconds.
                {{ $workload::ACCOUNT_B }} has {{ $workload::ACCOUNT_B_PROFILES }} profiles and is healthy. All their jobs are queued at once, account A first.
            </p>
            <div class="actions">
                <button type="button" onclick="runWorkload()">Run workload</button>
                <button type="button" onclick="loadReport()">Load report</button>
            </div>
            <pre class="screen tall" id="workload-body">Nothing yet.</pre>
            <p class="note" id="workload-note">Not called yet.</p>
        </section>

        <section class="card" id="schedule">
            <header>
                <span class="step">06</span>
                <h2>Schedule</h2>
                <span class="status" id="schedule-status">···</span>
            </header>
            <p class="hint">Above 100,000 likes a profile is due every 24 hours, the others every 72 hours. The scheduler queues the due profiles, never one with a pending job.</p>
            <div class="actions">
                <button type="button" onclick="makeDue()">Make profile due</button>
                <button type="button" onclick="runScheduler()">Run scheduler</button>
            </div>
            <pre class="screen" id="schedule-body">Nothing yet.</pre>
            <p class="note" id="schedule-note">Not called yet.</p>
        </section>

        <section class="card" id="replay">
            <header>
                <span class="step">07</span>
                <h2>Replay</h2>
                <span class="status" id="replay-status">···</span>
            </header>
            <p class="hint">Run one job, lose its acknowledgement as if the worker died after the database write, and let Redis deliver it a second time.</p>
            <div class="actions">
                <button type="button" onclick="replayJob()">Replay a job</button>
            </div>
            <pre class="screen" id="replay-body">Nothing yet.</pre>
            <p class="note" id="replay-note">Not called yet.</p>
        </section>

        <section class="card" id="search">
            <header>
                <span class="step">08</span>
                <h2>Search</h2>
                <span class="status" id="search-status">···</span>
            </header>
            <p class="hint">Search the saved profiles by username or name, with Scout.</p>
            <div class="actions">
                <input id="query" value="madison" spellcheck="false" autocomplete="off">
                <button type="button" onclick="searchProfiles()">Search</button>
            </div>
            <pre class="screen" id="search-body">Nothing yet.</pre>
            <p class="note" id="search-note">Not called yet.</p>
        </section>

        <section class="card wide" id="log">
            <header>
                <span class="step">09</span>
                <h2>Refresh log</h2>
                <span class="status" id="log-status">···</span>
            </header>
            <p class="hint">The last 40 lines of storage/logs/refresh.log. One line per request: the account, the profile, the job and the attempt, and no secret.</p>
            <div class="actions">
                <button type="button" onclick="loadLog()">Load log</button>
            </div>
            <pre class="screen tall" id="log-body">Nothing yet.</pre>
            <p class="note" id="log-note">Not called yet.</p>
        </section>
    </main>
</div>

<script>
    const username = () => document.getElementById('username').value.trim();

    // Ask one address and print the answer in one box: status, body and time.
    async function ask(box, method, url) {
        const started = Date.now();
        const response = await fetch(url, { method, headers: { Accept: 'application/json' } });
        const body = await response.text();

        const status = document.getElementById(box + '-status');
        status.textContent = response.status;
        status.className = 'status ' + (response.status < 300 ? 'ok' : response.status < 500 ? 'warn' : 'bad');

        document.getElementById(box + '-body').textContent = pretty(body);
        document.getElementById(box + '-note').textContent =
            `Answered at ${new Date().toLocaleTimeString()}, in ${Date.now() - started} ms.`;

        return body;
    }

    // Turn the waiting state of a box on or off: a moving bar, and its buttons are off.
    function loading(box, on) {
        document.getElementById(box).classList.toggle('loading', on);
    }

    // Draw an orange ring around the screen of a box, once. It says: a new answer came.
    function ring(box) {
        document.getElementById(box + '-body').animate(
            [{ outlineColor: '#ff4a1c' }, { outlineColor: 'transparent' }],
            { duration: 900, easing: 'ease-out' },
        );
    }

    // One click, one answer.
    async function call(box, method, url) {
        loading(box, true);

        const body = await ask(box, method, url);

        loading(box, false);
        ring(box);

        return body;
    }

    // Print JSON on several lines. Anything else is printed as it came.
    function pretty(body) {
        try {
            return JSON.stringify(JSON.parse(body), null, 2);
        } catch {
            return body || '(empty body)';
        }
    }

    // In a group of buttons ("scenario" or "handler"), make the one in use dark.
    function mark(group, value) {
        document.querySelectorAll(`[data-${group}]`).forEach((button) => {
            button.classList.toggle('active', button.dataset[group] === value);
        });
    }

    // Choose the handler the jobs use. The reply holds the new value.
    async function setHandler(handler) {
        const response = await fetch(`/dashboard/handler/${handler}`, { method: 'POST', headers: { Accept: 'application/json' } });

        mark('handler', (await response.json()).handler);
    }

    // Read which answer the fake gives now.
    async function loadScenario() {
        mark('scenario', JSON.parse(await call('scenario', 'GET', `/dashboard/${username()}/scenario`)).scenario);
    }

    // Change the answer of the fake. Its reply already holds the new value.
    async function setScenario(scenario) {
        mark('scenario', JSON.parse(await call('scenario', 'POST', `/dashboard/${username()}/scenario/${scenario}`)).scenario);
    }

    function fetchUpstream() {
        call('upstream', 'GET', `/api/test/${username()}`);
    }

    // Queue one job and follow it in Horizon until it ends. Then load what it saved.
    async function queueRefresh() {
        loading('refresh', true);

        let job = JSON.parse(await ask('refresh', 'POST', `/dashboard/${username()}/refresh`));

        // Ask Horizon every half second, for 4 minutes at most: a job that retries takes time.
        for (let i = 0; i < 480 && ['pending', 'reserved'].includes(job.status); i++) {
            await new Promise((resolve) => setTimeout(resolve, 500));

            job = JSON.parse(await ask('refresh', 'GET', `/dashboard/jobs/${job.job_id}`));
        }

        loading('refresh', false);
        ring('refresh');

        loadSaved();
    }

    // Read the saved profile.
    async function loadSaved() {
        showSaved(await call('saved', 'GET', `/dashboard/${username()}/saved`));
    }

    // Forget everything saved for the profile. The reply is the emptied profile.
    async function resetProfile() {
        showSaved(await call('saved', 'POST', `/dashboard/${username()}/reset`));
    }

    // Fill the numbers on the left of box 04 from a saved profile.
    function showSaved(body) {
        const profile = JSON.parse(body);
        const time = (value) => value ? value.replace('T', ' ').slice(0, 19) : 'null';

        document.getElementById('likes').textContent = profile.likes?.toLocaleString() ?? '—';
        document.getElementById('revision').textContent = profile.revision ?? 'null';
        document.getElementById('last_attempt_at').textContent = time(profile.last_attempt_at);
        document.getElementById('last_success_at').textContent = time(profile.last_success_at);
        document.getElementById('last_failed_at').textContent = time(profile.last_failed_at);
        document.getElementById('last_error').textContent = profile.last_error ?? 'null';
        document.getElementById('next_refresh_at').textContent = time(profile.next_refresh_at);
        document.getElementById('locked_at').textContent = time(profile.locked_at);
    }

    // Move the next refresh of the profile to now. The reply is the profile, shown in box 04.
    async function makeDue() {
        showSaved(await call('saved', 'POST', `/dashboard/${username()}/due`));
    }

    function searchProfiles() {
        call('search', 'GET', `/dashboard/search?q=${encodeURIComponent(document.getElementById('query').value)}`);
    }

    // The log is a list of lines: print one per line.
    async function loadLog() {
        const lines = JSON.parse(await call('log', 'GET', '/dashboard/log'));

        document.getElementById('log-body').textContent = lines.join('\n') || 'The log is empty.';
    }

    // Deliver the same job twice. It takes about 3 seconds, then box 04 shows what is saved.
    async function replayJob() {
        await call('replay', 'POST', `/dashboard/${username()}/replay`);

        loadSaved();
    }

    // Run the scheduler once. When it queued a job, the saved profile changes a moment later.
    function runScheduler() {
        call('schedule', 'POST', '/dashboard/scheduler');
    }

    // Start the workload, then read its report every second until every job is finished.
    async function runWorkload() {
        loading('workload', true);

        let report = JSON.parse(await ask('workload', 'POST', '/dashboard/workload'));

        // 120 times at most. The bar keeps moving all along.
        for (let i = 0; i < 120 && report.jobs_not_finished > 0; i++) {
            await new Promise((resolve) => setTimeout(resolve, 1000));

            report = JSON.parse(await ask('workload', 'GET', '/dashboard/workload'));
        }

        loading('workload', false);
        ring('workload');
    }

    function loadReport() {
        call('workload', 'GET', '/dashboard/workload');
    }

    // Asked once when the page opens. After that, nothing is called without a click.
    loadScenario();
</script>
</body>
</html>
