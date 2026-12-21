@extends('layouts.app')

@section('title', 'Create your account · ShowcaseHub')

@section('content')
<section class="auth-layout">
    <div class="auth-aside"><div class="eyebrow"><span class="eyebrow-line"></span> YOUR WORK, YOUR WAY</div><h1>A space to<br><span class="accent-text">show up.</span></h1><p>Build your corner of the creative internet.</p></div>
    <div class="auth-card">
        <h2>Create your account</h2>
        <form method="post" action="{{ route('register.store') }}" class="form-stack">
            @csrf
            <label class="form-label">Username<input name="username" type="text" value="{{ old('username') }}" minlength="3" maxlength="24" required></label>
            <label class="form-label">Email address<input name="email" type="email" value="{{ old('email') }}" maxlength="190" required></label>
            <label class="form-label">Password<input name="password" type="password" minlength="10" maxlength="72" required></label>
            <label class="form-label">Confirm password<input name="password_confirmation" type="password" minlength="10" maxlength="72" required></label>
            <button class="button button-primary button-full button-large" type="submit">Create account <span aria-hidden="true">↗</span></button>
        </form>
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
</section>
@endsection
