<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? 'Pinoy Central' }} — Pinoy Central</title>
    @isset($description)<meta name="description" content="{{ $description }}" />@endisset
    <link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}" />
    <link rel="icon" href="/img/favicon-32.png" type="image/png" sizes="32x32" />
    <link rel="apple-touch-icon" href="/img/logo-pin.png" />
    <meta property="og:site_name" content="Pinoy Central" />
    <meta property="og:title" content="{{ $title ?? 'Pinoy Central' }}" />
    <meta property="og:image" content="{{ url('/img/pinoycentral-og.jpg') }}" />
</head>
<body>
    <header class="topbar">
        <a class="topbar-logo" href="/"><img src="/img/logo-wordmark.png" alt="Pinoy Central" width="135" height="50" /></a>
        <nav class="topbar-nav" aria-label="Main">
            <a href="/market">Market</a>
            <a href="/states">Places</a>
            <a href="/organisations">Organisations</a>
            <a href="/blogs">Blogs</a>
            <form class="topbar-search" action="/search" method="get" role="search">
                <label class="visually-hidden" for="siteSearch">Search Pinoy Central</label>
                <input id="siteSearch" class="form-control" type="search" name="q" placeholder="Search" value="{{ request()->is('search') ? request('q') : '' }}" />
            </form>
            @auth
                <div class="nav-menu">
                    <button type="button" class="nav-menu-toggle" aria-expanded="false" aria-controls="userMenuList">
                        <span class="nav-menu-name">{{ auth()->user()->name }}</span> <span aria-hidden="true">▾</span>
                    </button>
                    <div id="userMenuList" class="nav-menu-list" hidden>
                        <a href="/account">My account</a>
                        <a href="/account/profile">Profile</a>
                        <a href="/account/new/business">List a business</a>
                        <form method="post" action="/logout">@csrf<button type="submit" class="nav-menu-button">Sign out</button></form>
                    </div>
                </div>
            @else
                <a href="/login">Sign in</a>
                <a href="/register" class="btn btn-primary btn-sm">Join</a>
            @endauth
        </nav>
    </header>

    <main role="main">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    @include('partials.partners-strip')

    <footer class="footer">
        <p>Pinoy Central · the Filipino community's market, places, organisations and stories</p>
        <p class="footer-links"><a href="/market">Market</a> · <a href="/states">Places</a> · <a href="/organisations">Organisations</a> · <a href="/blogs">Blogs</a> · <a href="/partners">Partners</a> · <a href="/users">Members</a></p>
    </footer>

    <script>
        (function () {
            var menus = Array.prototype.slice.call(document.querySelectorAll('.nav-menu'));
            function parts(m) { return { toggle: m.querySelector('.nav-menu-toggle'), list: m.querySelector('.nav-menu-list') }; }
            function setOpen(m, open) { var p = parts(m); p.toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); p.list.hidden = !open; }
            menus.forEach(function (m) {
                parts(m).toggle.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var open = parts(m).list.hidden;
                    menus.forEach(function (o) { if (o !== m) setOpen(o, false); });
                    setOpen(m, open);
                });
            });
            document.addEventListener('click', function (e) { menus.forEach(function (m) { if (!m.contains(e.target)) setOpen(m, false); }); });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                menus.forEach(function (m) { if (!parts(m).list.hidden) { setOpen(m, false); parts(m).toggle.focus(); } });
            });
        })();
    </script>
</body>
</html>
