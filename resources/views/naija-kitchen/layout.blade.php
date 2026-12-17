<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title') - Naija Kitchen</title>
        <style>
            :root { color-scheme: light; }
            * { box-sizing: border-box; }
            body { margin: 0; background: #f6f8f6; color: #1d2b22; font: 17px/1.6 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
            header { background: #0b5d35; color: #fff; }
            .bar { display: flex; flex-wrap: wrap; gap: 6px 20px; align-items: center; max-width: 760px; margin: 0 auto; padding: 18px 22px; }
            .bar b { margin-right: auto; font-size: 19px; }
            .bar a { color: #dcebe2; font-size: 15px; text-decoration: none; }
            .bar a[aria-current] { color: #fff; font-weight: 600; }
            main { max-width: 760px; margin: 0 auto; padding: 28px 22px 60px; }
            h1 { margin: 0 0 4px; font-size: 30px; line-height: 1.2; }
            h2 { margin: 34px 0 8px; font-size: 21px; line-height: 1.3; }
            p, li { margin: 0 0 12px; }
            ul { padding-left: 22px; }
            .muted { color: #5b6b61; font-size: 15px; }
            a { color: #0b5d35; }
            .card { margin: 22px 0; padding: 22px; border-radius: 16px; background: #fff; box-shadow: 0 0 0 1px #dde5df; }
            .btn { display: inline-block; min-height: 48px; padding: 12px 22px; border: 0; border-radius: 12px; background: #0b5d35; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
            .btn.bad { background: #b42318; }
            .btn.ghost { background: transparent; color: #0b5d35; box-shadow: inset 0 0 0 1.5px #0b5d35; }
            .err { color: #b42318; }
            .hide { display: none; }
        </style>
    </head>
    <body>
        <header>
            <nav class="bar" aria-label="Naija Kitchen">
                <b>Naija Kitchen</b>
                <a href="{{ route('naija-kitchen.privacy') }}" @if (request()->routeIs('naija-kitchen.privacy')) aria-current="page" @endif>Privacy</a>
                <a href="{{ route('naija-kitchen.terms') }}" @if (request()->routeIs('naija-kitchen.terms')) aria-current="page" @endif>Terms</a>
                <a href="{{ route('naija-kitchen.delete-account') }}" @if (request()->routeIs('naija-kitchen.delete-account')) aria-current="page" @endif>Delete account</a>
            </nav>
        </header>
        <main>
            @yield('content')
        </main>
    </body>
</html>
