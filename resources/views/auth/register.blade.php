@extends('layouts.guest')

@section('title', 'Register')

@section('content')
    <h1>{{ $isFirstUser ? 'Set up your shop' : 'Create an account' }}</h1>
    <p class="hint">
        @if ($isFirstUser)
            This first account will be the <b>administrator</b>.
        @else
            Sign up as a <b>cashier</b>. An administrator will confirm your account before you can log in.
        @endif
    </p>

    @include('partials.alerts')

    <form method="POST" action="{{ route('register.store') }}">
        @csrf


        <div class="form-cols">
            <div class="form-row">
                <label class="field-label" for="first_name">First name <span class="req">*</span></label>
                <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" class="input @error('first_name') input-error @enderror" required autofocus autocomplete="given-name">
            </div>
            <div class="form-row">
                <label class="field-label" for="last_name">Last name <span class="req">*</span></label>
                <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" class="input @error('last_name') input-error @enderror" required autocomplete="family-name">
            </div>
        </div>

        <div class="form-row">
            <label class="field-label" for="middle_name">Middle name / initial <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
            <input id="middle_name" type="text" name="middle_name" value="{{ old('middle_name') }}" class="input @error('middle_name') input-error @enderror" autocomplete="additional-name">
        </div>

        <div class="form-row">
            <label class="field-label" for="suffix">Suffix <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
            <select id="suffix" name="suffix" class="input">
                <option value="">None</option>
                @foreach (['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'] as $sfx)
                    <option value="{{ $sfx }}" {{ old('suffix') === $sfx ? 'selected' : '' }}>{{ $sfx }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-row">
            <label class="field-label" for="gender">Gender <span class="req" style="color:#e11d48;">*</span></label>
            <select id="gender" name="gender" class="input" required>
                <option value="" disabled {{ old('gender') ? '' : 'selected' }}>Select gender</option>
                @foreach (['Male', 'Female'] as $g)
                    <option value="{{ $g }}" {{ old('gender') === $g ? 'selected' : '' }}>{{ $g }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-row">
            <label class="field-label" for="birthday">Birthday <span class="req">*</span></label>
            <input id="birthday" type="date" name="birthday" value="{{ old('birthday') }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="input @error('birthday') input-error @enderror" required autocomplete="bday">
        </div>

        <div class="form-row">
            <label class="field-label" for="address">Address <span class="req">*</span></label>
            <input id="address" type="text" name="address" value="{{ old('address') }}" class="input @error('address') input-error @enderror" required autocomplete="street-address" placeholder="House no., street, barangay, city">
        </div>

        <div class="form-row">
            <label class="field-label" for="email">Email <span class="req">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input @error('email') input-error @enderror" required autocomplete="username">
        </div>

        <div class="form-row">
            <label class="field-label" for="phone">Phone</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror" autocomplete="tel">
        </div>

        <div class="form-cols">
            <div class="form-row">
                <label class="field-label" for="password">Password <span class="req">*</span></label>
                <input id="password" type="password" name="password" class="input @error('password') input-error @enderror" required autocomplete="new-password">
            </div>
            <div class="form-row">
                <label class="field-label" for="password_confirmation">Confirm <span class="req">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
            </div>
        </div>
        <p class="hint" style="margin:-4px 0 18px;">At least 8 characters.</p>

        <label class="check-row terms-row">
            <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
            <span>I agree and continue. I accept the <a href="/terms" target="_blank">Terms of Service</a> and <a href="/privacy" target="_blank">Privacy Policy</a>.</span>
        </label>

        <button type="submit" class="btn btn-primary" style="width:100%; padding:13px;">{{ $isFirstUser ? 'Create administrator account' : 'Request account' }}</button>
    </form>

    <div class="guest-foot" style="margin-top:18px;">
        Already have an account? <a href="{{ route('login') }}" class="link-brand">Log in</a>
    </div>
@endsection

