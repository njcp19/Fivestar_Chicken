@php($user = auth()->user())
<div class="layout-with-panel">
    <div class="card">
        <h2>Profile Information</h2>
        <p class="sub">Update your photo, name and contact details.</p>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('put')

            <div style="display:flex; align-items:center; gap:16px; margin-bottom:18px;">
                @if ($user->avatarUrl())
                    <img id="avatarPreview" src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:84px; height:84px; border-radius:50%; object-fit:cover;">
                @else
                    <div id="avatarFallback" class="avatar" style="width:84px; height:84px; font-size:32px; background:var(--brand); color:#fff;">{{ $user->initial() }}</div>
                    <img id="avatarPreview" alt="" style="display:none; width:84px; height:84px; border-radius:50%; object-fit:cover;">
                @endif
                <div style="min-width:0;">
                    <div style="font-weight:800; font-size:16px;">{{ $user->name }}</div>
                    <div class="sub" style="margin:0 0 8px;">{{ $user->idLabel() ? $user->idLabel().' · ' : '' }}{{ $user->isAdmin() ? 'Administrator' : 'Cashier' }}</div>
                    <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp" class="input">
                    <div class="sub" style="margin:4px 0 0;">PNG, JPG or WEBP, max 3MB.</div>
                </div>
            </div>

            <div class="form-cols">
                <div class="form-row">
                    <label class="field-label">First name <span class="req">*</span></label>
                    <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="input" required>
                </div>
                <div class="form-row">
                    <label class="field-label">Last name <span class="req">*</span></label>
                    <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="input" required>
                </div>
            </div>
            <div class="form-cols">
                <div class="form-row">
                    <label class="field-label">Middle name / initial <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
                    <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" class="input">
                </div>
                <div class="form-row">
                    <label class="field-label">Suffix <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
                    <select name="suffix" class="input">
                        <option value="">None</option>
                        @foreach (['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'] as $sfx)
                            <option value="{{ $sfx }}" {{ old('suffix', $user->suffix) === $sfx ? 'selected' : '' }}>{{ $sfx }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($user->cashier_id)
                <div class="form-row">
                    <label class="field-label">Cashier ID</label>
                    <input type="text" class="input" value="{{ $user->cashier_id }}" readonly>
                </div>
                @endif

                <div class="form-row">
                    <label class="field-label">Gender</label>
                    <select name="gender" class="input">
                        <option value="">Not set</option>
                        @foreach (['Male', 'Female'] as $g)
                            <option value="{{ $g }}" {{ old('gender', $user->gender) === $g ? 'selected' : '' }}>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <label class="field-label">Birthday</label>
                    <input type="date" name="birthday" value="{{ old('birthday', $user->birthday ? substr($user->birthday, 0, 10) : '') }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="input">
                </div>
            </div>
            <div class="form-cols">
                <div class="form-row">
                    <label class="field-label">Email <span class="req">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required>
                </div>
                <div class="form-row">
                    <label class="field-label">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input">
                </div>
            </div>
            <div class="form-row">
                <label class="field-label">Address</label>
                <input type="text" name="address" value="{{ old('address', $user->address) }}" class="input" placeholder="House no., street, barangay, city">
            </div>
            <div class="form-row">
                <label class="field-label">Role</label>
                <input type="text" value="{{ $user->isAdmin() ? 'Administrator' : 'Cashier' }}" class="input" disabled>
            </div>

            <button type="submit" class="btn btn-primary">Save profile</button>
        </form>

        @if ($user->avatar)
            <form method="POST" action="{{ route('profile.avatar.remove') }}" style="margin-top:10px;" onsubmit="return confirm('Remove your profile photo?');">
                @csrf
                @method('delete')
                <button type="submit" class="btn btn-danger-outline btn-sm">Remove photo</button>
            </form>
        @endif
    </div>

    <div class="stack">
        <div class="card">
            <h2>Change Password</h2>
            <p class="sub">Use a strong password you don't use elsewhere.</p>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('put')
                <div class="form-row">
                    <label class="field-label">Current password</label>
                    <input type="password" name="current_password" class="input" required autocomplete="current-password">
                </div>
                <div class="form-row">
                    <label class="field-label">New password</label>
                    <input type="password" name="password" class="input" required autocomplete="new-password">
                </div>
                <div class="form-row">
                    <label class="field-label">Confirm new password</label>
                    <input type="password" name="password_confirmation" class="input" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var input = document.getElementById('avatarInput');
    if (!input) return;
    input.addEventListener('change', function () {
        var f = this.files[0];
        if (!f) return;
        var img = document.getElementById('avatarPreview');
        var fb = document.getElementById('avatarFallback');
        img.src = URL.createObjectURL(f);
        img.style.display = 'block';
        if (fb) fb.style.display = 'none';
    });
})();
</script>
