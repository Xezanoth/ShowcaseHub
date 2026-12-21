<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ShowcaseHub')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
<header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>showcase<span class="brand-light">hub</span><span class="brand-dot">.</span></span></a>
    <nav class="main-nav" aria-label="Main navigation">
        <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Discover</a>
        @auth
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">My workspace</a>
            <a class="{{ request()->routeIs('favorites') ? 'active' : '' }}" href="{{ route('favorites') }}">Favorites</a>
            @if(Auth::user()->isAdmin())
                <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}">Admin</a>
            @endif
        @endauth
    </nav>
    <div class="header-actions">
        <button class="theme-toggle" type="button" aria-label="Toggle light theme" title="Toggle light theme"><span aria-hidden="true">☼</span></button>
        @auth
            <span class="header-user">{{ Auth::user()->username }}</span>
            <form action="{{ route('logout') }}" method="post" class="inline-form">@csrf<button class="button button-quiet button-small" type="submit">Log out</button></form>
        @else
            <a class="button button-quiet button-small" href="{{ route('login') }}">Log in</a>
            <a class="button button-primary button-small" href="{{ route('register') }}">Join free <span aria-hidden="true">↗</span></a>
        @endauth
    </div>
</header>
<main>
@if(session('success'))
    <div class="flash flash-success" role="status">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="flash flash-error" role="alert">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="form-errors" role="alert">
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@yield('content')
</main>
<footer class="site-footer">
    <a class="brand footer-brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>showcase<span class="brand-light">hub</span><span class="brand-dot">.</span></span></a>
    <span>A home for work worth sharing.</span>
    <span>Built for the next generation of creators.</span>
</footer>
<script src="{{ asset('assets/app.js') }}" defer></script>
</body>
</html>
