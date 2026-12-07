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
    <meta name="theme-color" content="#0f5132">
    @yield('meta')
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/minha.css') }}">
</head>
<body>
<a class="skip" href="#main">{{ __('Skip to content') }}</a>
<header class="nav">
    <a class="brand" href="{{ route('home') }}">Minha | {{ __('Scholarships') }}</a>
    <nav>
        <a href="{{ route('scholarships.index') }}">{{ __('Scholarships') }}</a>
        @auth
            @php $unread = \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count(); @endphp
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
            <a href="{{ route('applications.index') }}">{{ __('My applications') }}</a>
            @unless(auth()->user()->isAdmin())<a href="{{ route('matches.index') }}">{{ __('My matches') }}</a>@endunless
            <a href="{{ route('notifications.index') }}">{{ __('Notifications') }}@if($unread) <span class="badge bad">{{ $unread }}</span>@endif</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">{{ __('Admin') }}</a>
            @endif
            <a href="{{ route('password.edit') }}">{{ __('Change password') }}</a>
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
<main id="main" class="container" tabindex="-1">
    @if(session('status'))<div class="card ok">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer class="footer">{{ __('Information may change. Always check the official source before applying.') }} · <a href="{{ route('privacy') }}">{{ __('Privacy') }}</a></footer>
</body>
</html>
