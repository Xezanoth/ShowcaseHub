@extends('layouts.app')

@section('title', 'Change password · ShowcaseHub')

@section('content')
<section class="auth-layout">
    <div class="auth-card">
        <h2>Change password</h2>
        <p class="auth-subtitle">Your temporary password must be replaced before continuing.</p>
        <form method="post" action="{{ route('password.change.update') }}" class="form-stack">
            @csrf
            <label class="form-label">Current password<input name="current_password" type="password" required></label>
            <label class="form-label">New password<input name="new_password" type="password" minlength="10" maxlength="72" required></label>
            <label class="form-label">Confirm new password<input name="new_password_confirmation" type="password" minlength="10" maxlength="72" required></label>
            <button class="button button-primary button-full button-large" type="submit">Update password</button>
        </form>
    </div>
</section>
@endsection
