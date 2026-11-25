<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Pharmacy Marketplace</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; background: #f3f6f5; color: #182a24; }
        body { margin: 0; }
        header { background: #12352c; color: white; }
        header a { color: white; }
        main, nav { max-width: 68rem; margin: auto; padding: 1.25rem; }
        nav, .actions { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; }
        section, .card { background: white; border: 1px solid #d7e4de; border-radius: .75rem; padding: 1.25rem; margin-block: 1rem; }
        .narrow { max-width: 26rem; margin-inline: auto; }
        .metrics, .fields { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); }
        .metrics div { padding: .85rem; border-radius: .5rem; background: #eaf4ee; }
        .metrics dt { font-size: .9rem; }
        .metrics dd { margin: .3rem 0 0; font-size: 1.6rem; font-weight: 700; }
        label { display: grid; gap: .35rem; margin-bottom: .75rem; }
        input, select, button { font: inherit; padding: .5rem .7rem; border-radius: .35rem; border: 1px solid #a5bdb2; }
        input, select { min-width: 0; }
        button { background: #176046; color: white; border-color: #176046; cursor: pointer; }
        button.danger { background: #9b302e; border-color: #9b302e; }
        a { color: #136047; }
        svg { width: 1em; height: 1em; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        td, th { padding: .75rem .5rem; border-bottom: 1px solid #d7e4de; vertical-align: top; }
        .feedback { padding: .75rem 1rem; border-radius: .35rem; background: #eaf4ee; }
        .error { background: #f9e5e3; color: #821f1d; }
    </style>
</head>
<body>
<header>
    <nav aria-label="Main navigation">
        @auth
            <a href="{{ route('dashboard') }}">Pharmacy dashboard</a>
            <form method="post" action="{{ route('logout') }}">@csrf <button>Sign out</button></form>
        @else
            <strong>Pharmacy Marketplace</strong>
        @endauth
    </nav>
</header>
<main>
    @if (session('status'))
        <p class="feedback" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul class="feedback error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @yield('content')
</main>
</body>
</html>
