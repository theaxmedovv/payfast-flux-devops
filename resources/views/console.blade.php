<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Flux Library API</title>
    <meta name="description" content="Flux Library API: tizim holati, endpointlar, biznes qoidalar va tezkor so'rov konsoli.">
    <link rel="icon" href="data:,">
    <style>
@verbatim
        :root {
            --bg: #f8fafc;
            --surface: #ffffff;
            --text: #0f172a;
            --text-2: #475569;
            --border: #e2e8f0;
            --accent: #2563eb;
            --accent-text: #ffffff;
            --success: #15803d;
            --error: #b91c1c;
            --warning: #b45309;
            --code-bg: #f1f5f9;
            --radius: 8px;
            --font: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b1220;
                --surface: #111827;
                --text: #e2e8f0;
                --text-2: #94a3b8;
                --border: #1f2937;
                --accent: #60a5fa;
                --accent-text: #0b1220;
                --success: #4ade80;
                --error: #f87171;
                --warning: #fbbf24;
                --code-bg: #0b1220;
            }
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: var(--font);
            font-size: 15px;
            line-height: 1.5;
        }

        h1, h2, h3 { margin: 0; font-weight: 600; line-height: 1.3; }
        h1 { font-size: 20px; }
        h2 { font-size: 17px; }
        h3 { font-size: 15px; }
        p { margin: 0; }
        code, pre, .mono { font-family: var(--mono); font-size: 13px; }

        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 16px; }

        .icon { flex: none; vertical-align: middle; }

        .skip {
            position: absolute; left: 16px; top: -48px; z-index: 10;
            background: var(--accent); color: var(--accent-text);
            padding: 8px 12px; border-radius: var(--radius); text-decoration: none;
        }
        .skip:focus { top: 8px; }

        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        /* Sarlavha */
        .site-header { background: var(--surface); border-bottom: 1px solid var(--border); }
        .site-header .wrap { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding-top: 16px; padding-bottom: 16px; }
        .brand { display: flex; align-items: center; gap: 12px; margin-right: auto; color: var(--accent); }
        .brand h1 { color: var(--text); }

        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 0 8px; min-height: 24px;
            border: 1px solid var(--border); border-radius: var(--radius);
            font-size: 13px; color: var(--text-2); background: var(--surface);
            white-space: nowrap;
        }
        .badge.ok { color: var(--success); }
        .badge.bad { color: var(--error); }
        .badge.warn { color: var(--warning); }

        main { padding: 24px 0 40px; }
        section { margin-top: 32px; }
        section:first-child { margin-top: 0; }
        .section-head { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .section-head .icon { color: var(--text-2); }
        .lead { color: var(--text-2); margin-bottom: 12px; }

        /* Kartalar */
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 16px;
        }
        .status-card { display: flex; flex-direction: column; gap: 8px; }
        .status-top { display: flex; align-items: center; gap: 8px; color: var(--text-2); }
        .status-top strong { color: var(--text); font-weight: 600; }
        .status-value { display: flex; align-items: center; gap: 8px; font-size: 17px; font-weight: 600; }
        .status-value.ok { color: var(--success); }
        .status-value.bad { color: var(--error); }
        .status-value.warn { color: var(--warning); }
        .status-meta { color: var(--text-2); font-size: 13px; }

        /* Jadvallar */
        .table-wrap {
            overflow-x: auto; background: var(--surface);
            border: 1px solid var(--border); border-radius: var(--radius);
        }
        table { width: 100%; border-collapse: collapse; min-width: 640px; }
        caption { text-align: left; padding: 12px 16px; font-weight: 600; background: var(--surface); border-bottom: 1px solid var(--border); }
        .caption-inner { display: inline-flex; align-items: center; gap: 8px; }
        .caption-inner .icon { color: var(--text-2); }
        th, td { padding: 8px 16px; text-align: left; vertical-align: top; border-bottom: 1px solid var(--border); }
        thead th { font-size: 13px; font-weight: 600; color: var(--text-2); }
        tbody tr:last-child td { border-bottom: 0; }
        .group { margin-top: 16px; }
        .group:first-of-type { margin-top: 0; }
        td.nowrap, th.nowrap { white-space: nowrap; }

        .method {
            display: inline-block; min-width: 56px; text-align: center;
            padding: 0 8px; border: 1px solid currentColor; border-radius: 4px;
            font-family: var(--mono); font-size: 12px; font-weight: 600; line-height: 20px;
        }
        .m-GET { color: var(--accent); }
        .m-POST { color: var(--success); }
        .m-PATCH { color: var(--warning); }
        .m-DELETE { color: var(--error); }

        .auth { display: inline-flex; align-items: center; gap: 4px; color: var(--text-2); font-size: 13px; }
        .auth.open { color: var(--success); }

        .pill {
            display: inline-block; padding: 0 8px; border-radius: 4px;
            border: 1px solid var(--border); background: var(--code-bg);
            font-family: var(--mono); font-size: 12px; line-height: 20px;
        }

        /* Tezkor so'rov */
        .req-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; }
        .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
        .field label { font-size: 13px; font-weight: 600; color: var(--text-2); }
        .row { display: grid; grid-template-columns: 112px minmax(0, 1fr); gap: 8px; }
        input, select, textarea {
            width: 100%; min-height: 36px; padding: 4px 12px;
            background: var(--bg); color: var(--text);
            border: 1px solid var(--border); border-radius: var(--radius);
            font-family: inherit; font-size: 15px;
        }
        input.mono, textarea { font-family: var(--mono); font-size: 13px; }
        textarea { resize: vertical; min-height: 96px; padding: 8px 12px; }
        .hint { font-size: 13px; color: var(--text-2); }

        .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        button {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 36px; padding: 4px 16px;
            border: 1px solid var(--border); border-radius: var(--radius);
            background: var(--surface); color: var(--text);
            font-family: inherit; font-size: 15px; font-weight: 600; cursor: pointer;
        }
        button.primary { background: var(--accent); border-color: var(--accent); color: var(--accent-text); }
        button:disabled { opacity: .6; cursor: default; }

        .resp-head { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
        .resp-head h3 { margin-right: auto; }
        pre#resp-body {
            margin: 0; padding: 12px; min-height: 160px; max-height: 360px; overflow: auto;
            background: var(--code-bg); border: 1px solid var(--border); border-radius: var(--radius);
            white-space: pre-wrap; word-break: break-word;
        }

        footer { border-top: 1px solid var(--border); background: var(--surface); }
        footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 24px; padding-top: 16px; padding-bottom: 16px; color: var(--text-2); font-size: 13px; }
        footer span { display: inline-flex; align-items: center; gap: 4px; }

        .sr-only {
            position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0;
            overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
        }

        @media (max-width: 720px) {
            .grid-2, .req-grid { grid-template-columns: minmax(0, 1fr); }
            .row { grid-template-columns: 96px minmax(0, 1fr); }
        }

        @media (prefers-reduced-motion: no-preference) {
            button, input, select, textarea { transition: border-color .15s ease, background-color .15s ease; }
        }
@endverbatim
    </style>
</head>
<body>
@include('partials.icons')
<a class="skip" href="#main">Asosiy mazmunga o'tish</a>

<header class="site-header">
    <div class="wrap">
        <div class="brand">
            <svg class="icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#i-logo"/></svg>
            <h1>Flux Library API</h1>
        </div>
        <span class="badge" title="Versiya">@include('partials.icon', ['name' => 'link', 'size' => 16]) Versiya {{ $version }}</span>
        <span class="badge" id="overall" role="status">@include('partials.icon', ['name' => 'clock', 'size' => 16]) <span id="overall-text">Tekshirilmoqda</span></span>
    </div>
</header>

<main id="main">
    <div class="wrap">

        <section aria-labelledby="h-status">
            <div class="section-head">
                @include('partials.icon', ['name' => 'activity', 'size' => 20])
                <h2 id="h-status">Tizim holati</h2>
            </div>
            <div class="grid-2" aria-live="polite" aria-atomic="false">
                <div class="card status-card" id="card-api">
                    <div class="status-top">@include('partials.icon', ['name' => 'server', 'size' => 20]) <strong>API</strong></div>
                    <div class="status-value warn" id="api-state">@include('partials.icon', ['name' => 'clock', 'size' => 16]) <span class="txt">Tekshirilmoqda</span></div>
                    <div class="status-meta" id="api-meta">Javob vaqti: &ndash;</div>
                </div>
                <div class="card status-card" id="card-db">
                    <div class="status-top">@include('partials.icon', ['name' => 'database', 'size' => 20]) <strong>Baza</strong></div>
                    <div class="status-value warn" id="db-state">@include('partials.icon', ['name' => 'clock', 'size' => 16]) <span class="txt">Tekshirilmoqda</span></div>
                    <div class="status-meta" id="db-meta">PostgreSQL, /health orqali</div>
                </div>
            </div>
            <p class="hint" style="margin-top:8px">GET /health har 10 soniyada so'raladi. Oxirgi tekshiruv: <span id="last-check">&ndash;</span></p>
        </section>

        <section aria-labelledby="h-endpoints">
            <div class="section-head">
                @include('partials.icon', ['name' => 'terminal', 'size' => 20])
                <h2 id="h-endpoints">Endpointlar</h2>
            </div>
            <p class="lead">Barcha /api/v1 endpointlari <span class="mono">Authorization: Bearer &lt;API_TOKEN&gt;</span> talab qiladi. Sahifa va /health tokensiz ochiq.</p>
            @foreach ($groups as $group)
                <div class="table-wrap group">
                    <table>
                        <caption><span class="caption-inner">@include('partials.icon', ['name' => $group['icon'], 'size' => 16]) {{ $group['title'] }}</span></caption>
                        <thead>
                            <tr>
                                <th scope="col" class="nowrap">Metod</th>
                                <th scope="col">Yo'l</th>
                                <th scope="col">Tavsif</th>
                                <th scope="col" class="nowrap">Autentifikatsiya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['rows'] as [$method, $path, $desc, $auth])
                                <tr>
                                    <td><span class="method m-{{ $method }}">{{ $method }}</span></td>
                                    <td><code>{{ $path }}</code></td>
                                    <td>{{ $desc }}</td>
                                    <td>
                                        @if ($auth)
                                            <span class="auth">@include('partials.icon', ['name' => 'key', 'size' => 16]) Token kerak</span>
                                        @else
                                            <span class="auth open">ochiq</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </section>

        <section aria-labelledby="h-rules">
            <div class="section-head">
                @include('partials.icon', ['name' => 'scale', 'size' => 20])
                <h2 id="h-rules">Biznes qoidalar</h2>
            </div>
            <div class="table-wrap">
                <table>
                    <caption class="sr-only">Biznes qoidalar BR-1 dan BR-9 gacha</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="nowrap">ID</th>
                            <th scope="col">Qoida</th>
                            <th scope="col" class="nowrap">HTTP kod</th>
                            <th scope="col" class="nowrap">Xato kodi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rules as [$id, $text, $http, $code])
                            <tr>
                                <th scope="row" class="nowrap">{{ $id }}</th>
                                <td>{{ $text }}</td>
                                <td class="nowrap"><span class="pill">{{ $http }}</span></td>
                                <td class="nowrap"><code>{{ $code }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="h-request">
            <div class="section-head">
                @include('partials.icon', ['name' => 'send', 'size' => 20])
                <h2 id="h-request">Tezkor so'rov</h2>
            </div>
            <p class="lead">So'rov shu sahifaning manziliga yuboriladi. Token faqat brauzer xotirasida turadi: saqlanmaydi va sahifa yopilgach yo'qoladi.</p>
            <div class="req-grid">
                <form class="card" id="req-form" autocomplete="off">
                    <div class="field">
                        <label for="token">API token</label>
                        <input id="token" name="token" type="password" autocomplete="off" spellcheck="false" placeholder="Bearer token (ixtiyoriy: /health uchun kerak emas)">
                    </div>
                    <div class="field">
                        <span class="hint" id="path-label" style="font-weight:600">So'rov</span>
                        <div class="row">
                            <select id="method" name="method" aria-label="HTTP metod" aria-describedby="path-label">
                                <option>GET</option>
                                <option>POST</option>
                                <option>PATCH</option>
                                <option>DELETE</option>
                            </select>
                            <input id="path" name="path" class="mono" type="text" list="paths" value="/health" aria-label="Yo'l" spellcheck="false">
                        </div>
                        <datalist id="paths">
                            @foreach ($groups as $group)
                                @foreach ($group['rows'] as [$method, $path])
                                    <option value="{{ str_replace('{id}', '1', $path) }}"></option>
                                @endforeach
                            @endforeach
                        </datalist>
                    </div>
                    <div class="field">
                        <label for="body">So'rov tanasi (JSON, POST va PATCH uchun)</label>
                        <textarea id="body" name="body" spellcheck="false" placeholder='{"book_id": 1, "member_id": 1}'></textarea>
                    </div>
                    <div class="actions">
                        <button type="submit" class="primary" id="send">@include('partials.icon', ['name' => 'send', 'size' => 16]) Yuborish</button>
                        <button type="button" id="copy-curl">@include('partials.icon', ['name' => 'copy', 'size' => 16]) curl sifatida nusxalash</button>
                    </div>
                    <p class="hint" id="copy-note" role="status" style="margin-top:8px"></p>
                </form>

                <div class="card">
                    <div class="resp-head">
                        <h3>Javob</h3>
                        <span class="badge" id="resp-status">Status: &ndash;</span>
                        <span class="badge" id="resp-time">Vaqt: &ndash;</span>
                    </div>
                    <pre id="resp-body" tabindex="0" aria-live="polite" aria-label="Javob tanasi">So'rov hali yuborilmagan.</pre>
                </div>
            </div>
        </section>

    </div>
</main>

<footer>
    <div class="wrap">
        <span>@include('partials.icon', ['name' => 'shield', 'size' => 16]) Flux Library API v{{ $version }}</span>
        <span>@include('partials.icon', ['name' => 'link', 'size' => 16]) {{ $repo }}</span>
    </div>
</footer>

<script>
@verbatim
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var ICON = {
        ok: '#i-check',
        bad: '#i-alert',
        warn: '#i-clock'
    };

    function setState(el, kind, text) {
        el.className = 'status-value ' + kind;
        el.innerHTML = '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="' + ICON[kind] + '"/></svg> <span class="txt"></span>';
        el.querySelector('.txt').textContent = text;
    }

    function setOverall(kind, text) {
        var badge = $('overall');
        badge.className = 'badge ' + kind;
        badge.innerHTML = '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="' + ICON[kind] + '"/></svg> <span id="overall-text"></span>';
        $('overall-text').textContent = text;
    }

    function checkHealth() {
        var started = performance.now();
        fetch('/health', { cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (res) {
                var ms = Math.round(performance.now() - started);
                return res.json().catch(function () { return null; }).then(function (body) {
                    return { ms: ms, status: res.status, body: body };
                });
            })
            .then(function (r) {
                setState($('api-state'), 'ok', 'Ishlayapti (HTTP ' + r.status + ')');
                $('api-meta').textContent = 'Javob vaqti: ' + r.ms + ' ms';
                var dbOk = r.body && r.body.checks && r.body.checks.database === 'ok';
                if (dbOk) {
                    setState($('db-state'), 'ok', 'Ulangan');
                    $('db-meta').textContent = 'PostgreSQL javob beryapti';
                    setOverall('ok', 'Hammasi ishlayapti');
                } else {
                    setState($('db-state'), 'bad', 'Ishlamayapti');
                    $('db-meta').textContent = 'Baza tekshiruvi muvaffaqiyatsiz (503)';
                    setOverall('warn', 'Qisman ishlayapti');
                }
            })
            .catch(function () {
                setState($('api-state'), 'bad', 'Javob yo\'q');
                $('api-meta').textContent = 'Javob vaqti: xato';
                setState($('db-state'), 'warn', 'Noma\'lum');
                $('db-meta').textContent = 'API javob bermagani uchun tekshirib bo\'lmadi';
                setOverall('bad', 'Aloqa yo\'q');
            })
            .then(function () {
                $('last-check').textContent = new Date().toLocaleTimeString();
            });
    }

    checkHealth();
    setInterval(checkHealth, 10000);

    function currentRequest() {
        var path = $('path').value.trim();
        if (path.charAt(0) !== '/') { path = '/' + path; }
        var method = $('method').value;
        var body = $('body').value.trim();
        return { method: method, path: path, body: (method === 'GET' || method === 'DELETE') ? '' : body, token: $('token').value.trim() };
    }

    function shellQuote(value) {
        return "'" + String(value).replace(/'/g, "'\\''") + "'";
    }

    $('req-form').addEventListener('submit', function (event) {
        event.preventDefault();
        var req = currentRequest();
        var headers = { 'Accept': 'application/json' };
        if (req.token) { headers['Authorization'] = 'Bearer ' + req.token; }
        if (req.body) { headers['Content-Type'] = 'application/json'; }

        var button = $('send');
        button.disabled = true;
        $('resp-status').textContent = 'Status: ...';
        $('resp-time').textContent = 'Vaqt: ...';

        var started = performance.now();
        fetch(req.path, { method: req.method, headers: headers, body: req.body || undefined, cache: 'no-store' })
            .then(function (res) {
                var ms = Math.round(performance.now() - started);
                return res.text().then(function (text) {
                    var shown = text;
                    try { shown = JSON.stringify(JSON.parse(text), null, 2); } catch (e) { /* JSON emas */ }
                    var kind = res.status >= 500 ? 'bad' : (res.status >= 400 ? 'warn' : 'ok');
                    $('resp-status').className = 'badge ' + kind;
                    $('resp-status').textContent = 'Status: ' + res.status;
                    $('resp-time').textContent = 'Vaqt: ' + ms + ' ms';
                    $('resp-body').textContent = shown === '' ? '(bo\'sh javob)' : shown;
                });
            })
            .catch(function (err) {
                $('resp-status').className = 'badge bad';
                $('resp-status').textContent = 'Status: xato';
                $('resp-time').textContent = 'Vaqt: ' + Math.round(performance.now() - started) + ' ms';
                $('resp-body').textContent = 'So\'rov yuborilmadi: ' + err.message;
            })
            .then(function () { button.disabled = false; });
    });

    function curlCommand() {
        var req = currentRequest();
        var parts = ['curl', '-i', '-X', req.method, shellQuote(location.origin + req.path)];
        if (req.token) { parts.push('-H', '"Authorization: Bearer $API_TOKEN"'); }
        if (req.body) { parts.push('-H', shellQuote('Content-Type: application/json'), '-d', shellQuote(req.body)); }
        return parts.join(' ');
    }

    $('copy-curl').addEventListener('click', function () {
        var command = curlCommand();
        var note = $('copy-note');
        function done(ok) {
            note.textContent = ok ? 'curl buyrug\'i nusxalandi. Token o\'rniga $API_TOKEN muhit o\'zgaruvchisi yozilgan.' : 'Nusxalab bo\'lmadi. Buyruq: ' + command;
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(command).then(function () { done(true); }, function () { done(false); });
            return;
        }
        var area = document.createElement('textarea');
        area.value = command;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.top = '-1000px';
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(area);
        done(ok);
    });
})();
@endverbatim
</script>
</body>
</html>
