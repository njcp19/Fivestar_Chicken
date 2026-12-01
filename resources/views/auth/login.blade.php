@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <h1>Welcome back</h1>
    <p class="hint">Log in to continue to Five Star Chicken Shop.</p>

    @include('partials.alerts')

    @unless ($hasUsers)
        <div class="alert alert-success">
            <x-icon name="check-circle"/>
            <div>No accounts yet. <a href="{{ route('register') }}" class="link-brand">Create the first account</a> &mdash; it becomes the administrator.</div>
        </div>
    @endunless

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="form-row">
            <label class="field-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input @error('email') input-error @enderror" required autofocus autocomplete="username">
        </div>

        <div class="form-row">
            <label class="field-label" for="password">Password</label>
            <input id="password" type="password" name="password" class="input" required autocomplete="current-password">
        </div>

        <div class="login-row" style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin:4px 0 18px;">
        <label class="check-row" style="margin:0; white-space:nowrap; font-size:13px; gap:8px;">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Remember me
        </label>
        <a href="{{ route('password.request') }}" class="link-brand" style="font-size:13px; white-space:nowrap;">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; padding:13px;">Log in</button>
    </form>

    <div class="guest-foot" style="margin-top:18px;">
        New here? <a href="{{ route('register') }}" class="link-brand">Create an account</a>
    </div>
@endsection

