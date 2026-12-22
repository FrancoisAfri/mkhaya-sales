{{--
    Shown when the system cannot serve pages for a moment: an update being put live
    (the screens are being rebuilt), "php artisan down", or an unexpected error.
    Plain HTML with nothing from the build, so it works while the build is missing.
    It checks every few seconds and reloads the page by itself once it is back.
--}}
@php
    $heading = $heading ?? 'We are updating the system';
    $message = $message ?? 'We are putting a few improvements live. This only takes a minute or two — this page will refresh by itself as soon as we are back.';
    // false for problems that waiting will not fix (no access, page not found):
    // no checking again, just the way back.
    $retry = $retry ?? true;
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Back in a moment</title>
<link rel="icon" href="/favicon.png">
<style>
    :root { --purple: #6A0DAD; --gold: #E4C746; --teal: #00CED1; --ink: #1f1633; --muted: #6b6480; --bg: #f7f4fb; --card: #ffffff; }
    @media (prefers-color-scheme: dark) { :root { --ink: #f2eefa; --muted: #b3aac6; --bg: #17121f; --card: #221a2e; } }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px;
        background: radial-gradient(1200px 600px at 10% -10%, rgba(106,13,173,.12), transparent),
                    radial-gradient(900px 500px at 110% 110%, rgba(0,206,209,.12), transparent), var(--bg);
        color: var(--ink); font-family: "Nunito Sans", "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; }
    .card { width: 100%; max-width: 560px; background: var(--card); border-radius: 20px; padding: 40px 32px 32px;
        box-shadow: 0 20px 60px rgba(31,22,51,.12); text-align: center; }
    h1 { font-family: Montserrat, "Segoe UI", system-ui, sans-serif; font-size: 1.6rem; margin: 20px 0 10px; text-wrap: balance; }
    p { color: var(--muted); line-height: 1.6; margin: 0 auto; max-width: 44ch; }
    .status { margin-top: 26px; display: inline-flex; align-items: center; gap: 10px; padding: 10px 16px; border-radius: 999px;
        background: rgba(106,13,173,.08); color: var(--purple); font-weight: 600; font-size: .92rem; }
    @media (prefers-color-scheme: dark) { .status { color: #d9b8f5; background: rgba(217,184,245,.1); } }
    .dot { width: 10px; height: 10px; border-radius: 50%; background: var(--teal); animation: pulse 1.4s ease-in-out infinite; }
    @keyframes pulse { 0%,100% { transform: scale(.7); opacity: .5 } 50% { transform: scale(1.15); opacity: 1 } }
    .gear { transform-origin: center; transform-box: fill-box; animation: spin 6s linear infinite; }
    .gear.rev { animation-direction: reverse; animation-duration: 4s; }
    @keyframes spin { to { transform: rotate(360deg) } }
    @media (prefers-reduced-motion: reduce) { .gear, .dot { animation: none } }
    button { margin-top: 18px; border: 0; background: none; color: var(--muted); text-decoration: underline; cursor: pointer; font: inherit; font-size: .88rem; }
    svg { max-width: 100%; height: auto; }
</style>
</head>
<body>
<main class="card" role="main">
    <svg width="260" height="170" viewBox="0 0 260 170" aria-hidden="true">
        <rect x="20" y="120" width="220" height="10" rx="5" fill="#6A0DAD" opacity=".12"/>
        {{-- a building being worked on --}}
        <rect x="70" y="40" width="80" height="82" rx="6" fill="#6A0DAD" opacity=".9"/>
        <rect x="82" y="54" width="16" height="14" rx="2" fill="#fff" opacity=".9"/>
        <rect x="104" y="54" width="16" height="14" rx="2" fill="#E4C746"/>
        <rect x="126" y="54" width="14" height="14" rx="2" fill="#fff" opacity=".9"/>
        <rect x="82" y="76" width="16" height="14" rx="2" fill="#E4C746"/>
        <rect x="104" y="76" width="16" height="14" rx="2" fill="#fff" opacity=".9"/>
        <rect x="126" y="76" width="14" height="14" rx="2" fill="#fff" opacity=".9"/>
        <rect x="100" y="98" width="20" height="24" rx="2" fill="#fff"/>
        <path d="M64 42 L110 16 L156 42 Z" fill="#00CED1"/>
        {{-- gears --}}
        <g class="gear"><path fill="#E4C746" d="M196 58l6 1 2 7 6 3 6-3 5 5-3 6 3 6 7 2 1 6-1 6-7 2-3 6 3 6-5 5-6-3-6 3-2 7-6 1-6-1-2-7-6-3-6 3-5-5 3-6-3-6-7-2-1-6 1-6 7-2 3-6-3-6 5-5 6 3 6-3 2-7z"/><circle cx="196" cy="94" r="11" fill="#fff"/></g>
        <g class="gear rev"><path fill="#00CED1" d="M40 74l4 1 1 4 4 2 4-2 3 3-2 4 2 4 4 1 1 4-1 4-4 1-2 4 2 4-3 3-4-2-4 2-1 4-4 1-4-1-1-4-4-2-4 2-3-3 2-4-2-4-4-1-1-4 1-4 4-1 2-4-2-4 3-3 4 2 4-2 1-4z"/><circle cx="40" cy="98" r="7" fill="#fff"/></g>
    </svg>

    <h1>{{ $heading }}</h1>
    <p>{{ $message }}</p>

    @if($retry)
    <div class="status" aria-live="polite"><span class="dot"></span><span id="state">Checking again in a few seconds…</span></div>
    <div><button type="button" onclick="location.reload()">Try now</button></div>
    @else
    <div><button type="button" onclick="history.length > 1 ? history.back() : (location.href = '/')">Go back</button> &nbsp;·&nbsp; <button type="button" onclick="location.href = '/'">Home</button></div>
    @endif
</main>

@if($retry)
<script>
(function () {
    // Ask for this same page every few seconds; once it answers without a server
    // error the system is back, so the page reloads itself.
    var wait = 5000, state = document.getElementById('state');
    function check() {
        state.textContent = 'Checking…';
        fetch(location.href, { cache: 'no-store', credentials: 'same-origin', headers: { 'X-Maintenance-Probe': '1' } })
            .then(function (r) {
                if (r.status < 500) { state.textContent = 'We are back — loading…'; location.reload(); return; }
                later();
            })
            .catch(later);
    }
    function later() {
        state.textContent = 'Checking again in a few seconds…';
        wait = Math.min(wait + 2000, 20000);
        setTimeout(check, wait);
    }
    setTimeout(check, wait);
})();
</script>
@endif
</body>
</html>
