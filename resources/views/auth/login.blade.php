@extends('layouts.app')

@section('title', 'Log in · ShowcaseHub')

@section('content')
<section class="auth-layout">
    <div class="auth-aside"><div class="eyebrow"><span class="eyebrow-line"></span> GOOD TO HAVE YOU BACK</div><h1>Your next<br>chapter is <span class="accent-text">yours.</span></h1><p>Pick up where you left off.</p></div>
    <div class="auth-card">
        <h2>Welcome back</h2>
        <form method="post" action="{{ route('login.store') }}" class="form-stack">
            @csrf
            <label class="form-label">Username or email<input name="identifier" type="text" value="{{ old('identifier') }}" required></label>
            <label class="form-label">Password<input name="password" type="password" required></label>
            <button class="button button-primary button-full button-large" type="submit">Log in <span aria-hidden="true">↗</span></button>
        </form>
        <p class="auth-switch">New to ShowcaseHub? <a href="{{ route('register') }}">Create an account</a></p>
    </div>
</section>
@endsection
