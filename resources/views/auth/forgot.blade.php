@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <h1 style="margin:0 0 4px; font-size:24px;">Forgot password?</h1>
    <p class="sub" style="margin:0 0 18px;">Enter your email to send a password request to the administrator. The administrator will set a new password for you.</p>

    @if (session('status'))
        <div class="alert alert-success" style="margin-bottom:14px; padding:12px 14px; border-radius:10px; background:rgba(34,197,94,.12); color:#4ade80; font-size:13px; font-weight:600;">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.request.store') }}">
        @csrf
        <div class="form-row">
            <label class="field-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input @error('email') input-error @enderror" required autofocus>
            @error('email')<div style="color:#f87171; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; padding:13px;">Send request</button>
    </form>

    <div class="guest-foot" style="margin-top:18px;">
        <a href="{{ route('login') }}" class="link-brand">Back to log in</a>
    </div>
@endsection
