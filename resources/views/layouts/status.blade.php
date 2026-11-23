<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Status') | OmniRecord</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/status.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="container nav-row">
            <a class="nav-home" href="{{ route('status') }}" aria-label="OmniRecord status home">
                <img class="logo" src="{{ asset('images/omnirecord-horizontal.png') }}" alt="OmniRecord">
            </a>
            <nav class="nav-links" aria-label="Status">
                <a href="{{ route('status') }}" @class(['is-active' => request()->routeIs('status')])>Status</a>
                <a href="{{ route('history') }}" @class(['is-active' => request()->routeIs('history')])>History</a>
                @auth
                    <a href="{{ route('admin.incidents.index') }}" @class(['is-active' => request()->routeIs('admin.*')])>Admin</a>
                @endauth
                <button type="button" class="btn-primary" data-subscribe>Subscribe</button>
                @auth
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="btn-outline">Log out</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container page">
        @if (session('status'))
            <p class="flash" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-row">
            <img class="logo" src="{{ asset('images/omnirecord-horizontal.png') }}" alt="OmniRecord">
            <p>System status</p>
        </div>
    </footer>

    <dialog id="subscribe-dialog" aria-labelledby="subscribe-title">
        <form method="POST" action="{{ route('subscribe.store') }}">
            @csrf
            <div class="dialog-head">
                <h2 id="subscribe-title">Subscribe to updates</h2>
                <button type="button" class="dialog-close" data-close aria-label="Close">×</button>
            </div>
            <p class="dialog-copy">Get an email when a status update is posted.</p>
            <label for="subscribe-email">Email address</label>
            <input id="subscribe-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
            <button type="submit" class="btn-primary">Subscribe</button>
        </form>
    </dialog>

    <script src="{{ asset('js/status.js') }}"></script>
    @if ($errors->has('email'))
        <script>document.getElementById('subscribe-dialog')?.showModal();</script>
    @endif
</body>
</html>
