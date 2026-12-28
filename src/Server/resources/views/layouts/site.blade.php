@php
    // $pageItem: the Item the page is about. It gives the page its shared picture and address, and its visit count.
    $pageItem = $pageItem ?? null;
    $share = app(\App\Site\Share::class)->tags($pageItem, $description ?? null, $pictureOf ?? null);
    request()->attributes->set(\App\Http\Middleware\CountVisits::ITEM, $pageItem?->id);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? 'Pinoy Central' }} — Pinoy Central</title>
    <meta name="description" content="{{ $share['description'] }}" />
    <link rel="canonical" href="{{ $share['url'] }}" />
    <link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}" />
    <link rel="icon" href="/img/favicon-32.png" type="image/png" sizes="32x32" />
    <link rel="apple-touch-icon" href="/img/logo-pin.png" />
    <meta property="og:site_name" content="Pinoy Central" />
    <meta property="og:title" content="{{ $title ?? 'Pinoy Central' }}" />
    <meta property="og:description" content="{{ $share['description'] }}" />
    <meta property="og:url" content="{{ $share['url'] }}" />
    <meta property="og:type" content="{{ $share['type'] }}" />
    <meta property="og:locale" content="en_AU" />
    <meta property="og:image" content="{{ $share['image'] }}" />
    @if ($share['size'])<meta property="og:image:width" content="{{ $share['size'][0] }}" />
    <meta property="og:image:height" content="{{ $share['size'][1] }}" />@endif
    <meta name="twitter:card" content="summary_large_image" />
    <script src="/js/site.js?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</head>
<body>
    <header class="topbar">
        <a class="topbar-logo" href="/"><img src="/img/logo-wordmark.png" alt="Pinoy Central" width="135" height="50" /></a>
        <nav class="topbar-nav" aria-label="Main">
            <a href="/market" @if (request()->is('market*')) aria-current="page" @endif>Market</a>
            <a href="/states" @if (request()->is('states*') || request()->is('cities*')) aria-current="page" @endif>Places</a>
            <a href="/organisations" @if (request()->is('organisations*')) aria-current="page" @endif>Organisations</a>
            <a href="/blogs" @if (request()->is('blogs*')) aria-current="page" @endif>Blogs</a>
        </nav>
        <div class="topbar-tools">
            <form class="topbar-search" action="/search" method="get" role="search">
                <label class="visually-hidden" for="siteSearch">Search Pinoy Central</label>
                <input id="siteSearch" type="search" name="q" placeholder="Search Pinoy Central" value="{{ request()->is('search') ? request('q') : '' }}" />
                <button type="submit" class="topbar-search-orb"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="visually-hidden">Search</span></button>
            </form>
            @auth
                <div class="nav-menu">
                    <button type="button" class="nav-menu-toggle" aria-expanded="false" aria-controls="userMenuList">
                        <span class="nav-menu-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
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
                <a class="topbar-link" href="/login">Sign in</a>
                <a href="/register" class="btn btn-primary btn-sm btn-pill">Join</a>
            @endauth
        </div>
    </header>

    <main role="main">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    @include('partials.partners-strip')

    <footer class="footer">
        <div class="footer-cols">
            <div>
                <h2>Explore</h2>
                <ul><li><a href="/market">Market</a></li><li><a href="/states">Places</a></li><li><a href="/organisations">Organisations</a></li><li><a href="/blogs">Blogs</a></li></ul>
            </div>
            <div>
                <h2>Community</h2>
                <ul><li><a href="/ambassadors">Community ambassadors</a></li><li><a href="/users">Members</a></li><li><a href="/partners">Partners</a></li><li><a href="/register">Join Pinoy Central</a></li><li><a href="/account/new/business">List your business</a></li></ul>
            </div>
            <div>
                <h2>Pinoy Central</h2>
                <p>The Filipino community's market, places, organisations and stories.</p>
            </div>
        </div>
        <div class="footer-legal">
            <span>© {{ date('Y') }} Pinoy Central</span>
            <span><a href="/search">Search</a></span>
        </div>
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
