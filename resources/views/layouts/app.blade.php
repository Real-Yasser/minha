<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $pt = trim($__env->yieldContent('title')); @endphp
    <title>{{ $pt !== '' ? $pt.' | Minha' : __('Minha | Scholarship tracker for Palestinian students') }}</title>
    <meta name="description" content="@yield('description', __('Find verified scholarships, follow deadlines and keep your documents ready. Free, Arabic and English.'))">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Minha">
    <meta property="og:title" content="{{ $pt !== '' ? $pt : 'Minha' }}">
    <meta property="og:description" content="@yield('description', __('Find verified scholarships, follow deadlines and keep your documents ready. Free, Arabic and English.'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og.png') }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_AR' : 'en_US' }}">
    <meta name="twitter:card" content="summary_large_image">
    @if(trim($__env->yieldContent('noindex')) !== '' || auth()->check())
    <meta name="robots" content="noindex, nofollow">
    @endif
    <meta name="theme-color" content="#0f5132">
    @yield('meta')
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/minha.css') }}?v={{ filemtime(public_path('css/minha.css')) }}">
</head>
<body>
<a class="skip" href="#main">{{ __('Skip to content') }}</a>
<header class="nav">
    <a class="brand" href="{{ route('home') }}">Minha | {{ __('Scholarships') }}</a>
    <nav aria-label="{{ __('Main menu') }}">
        <a href="{{ route('scholarships.index') }}" @if(request()->routeIs('scholarships.index')) aria-current="page" @endif>{{ __('Scholarships') }}</a>
        @auth
            @php $unread = \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count(); @endphp
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('Dashboard') }}</a>
            <a href="{{ route('applications.index') }}" @if(request()->routeIs('applications.index')) aria-current="page" @endif>{{ __('My applications') }}</a>
            @unless(auth()->user()->isAdmin())<a href="{{ route('matches.index') }}" @if(request()->routeIs('matches.index')) aria-current="page" @endif>{{ __('My matches') }}</a>@endunless
            <a href="{{ route('notifications.index') }}" @if(request()->routeIs('notifications.index')) aria-current="page" @endif>{{ __('Notifications') }}@if($unread) <span class="badge bad">{{ $unread }}</span>@endif</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>{{ __('Admin') }}</a>
            @endif
            <a href="{{ route('password.edit') }}" @if(request()->routeIs('password.edit')) aria-current="page" @endif>{{ __('Change password') }}</a>
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf
                <button type="submit" class="link">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{{ __('Log in') }}</a>
            <a href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>{{ __('Register') }}</a>
        @endauth
        <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" hreflang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a>
    </nav>
</header>
<main id="main" class="container" tabindex="-1">
    @if(session('status'))<div class="card ok" role="status">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer class="footer">{{ __('Information may change. Always check the official source before applying.') }} · <a href="{{ route('about') }}">{{ __('How we verify') }}</a> · <a href="{{ route('privacy') }}">{{ __('Privacy') }}</a></footer>
</body>
</html>
