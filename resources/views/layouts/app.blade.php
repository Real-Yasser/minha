<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Minha') | Minha</title>
    <link rel="stylesheet" href="{{ asset('css/minha.css') }}">
</head>
<body>
<header class="nav">
    <a class="brand" href="{{ route('home') }}">Minha | {{ __('Scholarships') }}</a>
    <nav>
        <a href="{{ route('scholarships.index') }}">{{ __('Scholarships') }}</a>
        @auth
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">{{ __('Admin') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf
                <button type="submit" class="link">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
            <a href="{{ route('register') }}">{{ __('Register') }}</a>
        @endauth
        <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a>
    </nav>
</header>
<main class="container">
    @if(session('status'))<div class="card ok">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer class="footer">{{ __('Information may change. Always check the official source before applying.') }}</footer>
</body>
</html>
