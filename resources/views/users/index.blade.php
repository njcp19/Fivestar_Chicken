@extends('layouts.app')

@section('page_title', 'Users')

@section('content')
@if (session('temp_password'))
    @php $tp = session('temp_password'); @endphp
    <div class="card" style="border:1.5px solid var(--green); background:var(--green-soft); margin-bottom:18px;">
        <h2 style="margin:0 0 4px;">New password for {{ $tp['name'] }}</h2>
        <p class="sub" style="margin:0 0 10px;">Give this to the staff member and ask them to change it right away in <b>Settings</b>. It will not be shown again.</p>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <code id="temp-pass" style="font-size:20px; font-weight:800; letter-spacing:1px; background:#fff; padding:8px 14px; border-radius:10px; border:1px dashed var(--green);">{{ $tp['password'] }}</code>
            <button type="button" class="btn btn-green btn-sm" id="copy-pass">Copy</button>
            <span class="sub" style="margin:0;">Email: {{ $tp['email'] }}</span>
        </div>
    </div>
@endif

<div class="layout-with-panel">
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Staff</h2>
                <p class="sub" style="margin:0;">{{ $cashiers }} {{ \Illuminate\Support\Str::plural('cashier', $cashiers) }}{{ $pending ? ' · '.$pending.' pending approval' : '' }}{{ $resetRequests ? ' · '.$resetRequests.' password '.\Illuminate\Support\Str::plural('request', $resetRequests) : '' }}</p>
            </div>
            <form method="GET" class="input-icon" style="width:240px;">
                <x-icon name="search"/>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search staff..." class="input">
            </form>
        </div>

        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th style="width:56px;">No.</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr class="user-row">
                            <td><b style="color:var(--muted);">{{ method_exists($users, 'firstItem') ? $users->firstItem() + $loop->index : $loop->iteration }}</b></td>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    @if ($u->avatarUrl())
                                        <img src="{{ $u->avatarUrl() }}" alt="" style="width:34px; height:34px; min-width:34px; object-fit:cover; border-radius:50%;">
                                    @else
                                        <div class="avatar" style="width:34px; height:34px; font-size:13px;">{{ $u->initial() }}</div>
                                    @endif
                                    @if ($u->idLabel())<span class="badge badge-blue" style="white-space:nowrap;">{{ $u->idLabel() }}</span>@endif
                                    <b>{{ $u->name }}</b>
                                    @if ($u->reset_requested_at)<span class="badge badge-red">Reset requested</span>@endif
                                </div>
                            </td>
                            <td>{{ $u->email }}</td>
                            <td>{{ $u->phone ?: '—' }}</td>
                            <td><span class="badge badge-blue">{{ $u->roleLabel() }}</span></td>
                            <td><span class="badge {{ $u->is_approved ? 'badge-green' : 'badge-yellow' }}">{{ $u->is_approved ? 'Active' : 'Pending' }}</span></td>
                            <td>{{ $u->created_at->format('M j, Y') }}</td>
                            <td>
                                <button type="button" class="btn btn-ghost btn-sm u-view"
                                    data-id="{{ $u->id }}" data-name="{{ $u->name }}"
                                    data-first="{{ $u->first_name }}" data-middle="{{ $u->middle_name }}" data-last="{{ $u->last_name }}" data-suffix="{{ $u->suffix }}" data-cashier="{{ $u->cashier_id }}" data-gender="{{ $u->gender }}"
                                    data-email="{{ $u->email }}" data-phone="{{ $u->phone }}"
                                    data-birthday="{{ $u->birthday ? \Carbon\Carbon::parse($u->birthday)->format('Y-m-d') : '' }}"
                                    data-birthday-text="{{ $u->birthday ? \Carbon\Carbon::parse($u->birthday)->format('M j, Y').' ('.\Carbon\Carbon::parse($u->birthday)->age.' yrs old)' : '' }}"
                                    data-address="{{ $u->address }}" data-role="{{ $u->role }}" data-role-text="{{ $u->roleLabel() }}"
                                    data-approved="{{ $u->is_approved ? '1' : '0' }}" data-status="{{ $u->is_approved ? 'Active' : 'Pending' }}"
                                    data-joined="{{ $u->created_at->format('M j, Y') }}" data-photo="{{ $u->avatarUrl() }}"
                                    data-reset-requested="{{ $u->reset_requested_at ? '1' : '' }}"
                                    data-url-approve="{{ route('users.approve', $u) }}" data-url-update="{{ route('users.update', $u) }}"
                                    data-url-reset="{{ route('users.reset', $u) }}" data-url-delete="{{ route('users.destroy', $u) }}">View</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="sub">No staff yet. Cashiers register at the Register page, then show up here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('vendor.pagination.custom') }}
    </div>

    <div>
        <div class="card" style="position:sticky; top:20px;">
            <h2>How accounts work</h2>
            <p class="sub">Cashiers register themselves at the <b>Register</b> page. Their account stays <b>Pending</b> until you confirm they really work here.</p>
            <div class="kv"><span class="k">Pending approval</span><span class="v">{{ $pending }}</span></div>
            <div class="kv"><span class="k">Password requests</span><span class="v">{{ $resetRequests }}</span></div>
            <p class="sub" style="margin-top:12px;">Click <b>View</b> to see the full staff details. You can also <b>Approve</b>, <b>Edit details / role</b>, <b>Reset password</b>, or <b>Delete</b> from there.</p>
        </div>
    </div>
</div>

{{-- Staff details / actions --}}
<div id="um-back" class="um-back no-print">
    <div class="um-card" role="dialog" aria-modal="true">
        <button type="button" class="um-x" id="um-close" aria-label="Close">&times;</button>

        <div class="um-top">
            <div id="um-photo"></div>
            <div class="um-name" id="um-name"></div>
            <div class="um-tags" id="um-tags"></div>
        </div>

        {{-- View mode --}}
        <div id="um-view">
            <div class="um-rows" id="um-rows"></div>
            <div class="um-actions">
                <form method="POST" id="um-approve-form" style="display:none; flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-green" style="width:100%;">✓ Approve</button>
                </form>
                <button type="button" class="btn btn-primary" id="um-edit-btn" style="flex:1;">Edit details / role</button>
            </div>
            <div class="um-actions">
                <form method="POST" id="um-reset-form" style="flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-ghost" style="width:100%;">Reset password</button>
                </form>
                <form method="POST" id="um-delete-form" style="flex:1;">
                    @csrf
                    @method('delete')
                    <button type="submit" class="btn btn-danger-outline" style="width:100%;" id="um-delete-btn">Delete</button>
                </form>
            </div>
        </div>

        {{-- Edit mode --}}
        <form method="POST" id="um-edit-form" style="display:none;" class="um-form">
            @csrf
            @method('put')
            <input type="hidden" name="_edit_user" id="um-edit-id">
            <div class="form-row"><label class="field-label">First name <span class="req">*</span></label><input type="text" name="first_name" class="input" required></div>
            <div class="form-row"><label class="field-label">Middle name</label><input type="text" name="middle_name" class="input"></div>
            <div class="form-row"><label class="field-label">Last name <span class="req">*</span></label><input type="text" name="last_name" class="input" required></div>
            <div class="form-row"><label class="field-label">Suffix</label><select name="suffix" class="input"><option value="">None</option><option>Jr.</option><option>Sr.</option><option>II</option><option>III</option><option>IV</option><option>V</option></select></div>
            <div class="form-row"><label class="field-label">Cashier ID</label><input type="text" name="cashier_id" class="input" placeholder="e.g. FSC-001" maxlength="30"></div>
            <div class="form-row"><label class="field-label">Gender</label><select name="gender" class="input"><option value="">Not set</option><option>Male</option><option>Female</option></select></div>
            <div class="form-row"><label class="field-label">Email <span class="req">*</span></label><input type="email" name="email" class="input" required></div>
            <div class="form-row"><label class="field-label">Phone</label><input type="text" name="phone" class="input"></div>
            <div class="form-row"><label class="field-label">Birthday</label><input type="date" name="birthday" class="input" max="{{ now()->subDay()->format('Y-m-d') }}"></div>
            <div class="form-row"><label class="field-label">Address</label><input type="text" name="address" class="input"></div>
            <div class="form-row">
                <label class="field-label">Role <span class="req">*</span></label>
                <select name="role" class="input">
                    <option value="cashier">Cashier</option>
                    <option value="admin">Administrator</option>
                </select>
                <div class="sub" style="margin:4px 0 0;">Administrators are not shown in this list.</div>
            </div>
            <div class="um-actions">
                <button type="button" class="btn btn-ghost" id="um-edit-cancel" style="flex:1;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="flex:1;">Save changes</button>
            </div>
        </form>
    </div>
</div>

<style>
    .um-back { position:fixed; inset:0; background:rgba(15,18,30,.55); z-index:1300; display:none; align-items:center; justify-content:center; padding:16px; }
    .um-back.show { display:flex; }
    .um-card { background:#fff; color:#1f2430; border-radius:18px; width:100%; max-width:460px; max-height:92vh; overflow:auto; box-shadow:0 20px 50px rgba(0,0,0,.3); position:relative; padding-bottom:18px; }
    .um-x { position:absolute; top:10px; right:12px; border:0; background:#f3f4f8; width:34px; height:34px; border-radius:50%; font-size:18px; cursor:pointer; color:#555; }
    .um-top { display:flex; flex-direction:column; align-items:center; padding:24px 20px 10px; text-align:center; }
    .um-photo { width:88px; height:88px; border-radius:50%; object-fit:cover; background:#df3556; color:#fff; display:flex; align-items:center; justify-content:center; font-size:34px; font-weight:800; margin-bottom:10px; }
    .um-name { font-size:20px; font-weight:800; }
    .um-tags { display:flex; gap:6px; justify-content:center; margin-top:8px; flex-wrap:wrap; }
    .um-tag { font-size:12px; font-weight:700; padding:4px 10px; border-radius:999px; background:#eef0f5; }
    .um-tag.green { background:var(--green-soft); color:var(--green); }
    .um-tag.yellow { background:var(--yellow-soft); color:#B7791F; }
    .um-tag.warn { background:#fde8ec; color:#c81e45; }
    .um-rows { padding:4px 20px 8px; }
    .um-row { display:flex; justify-content:space-between; gap:14px; padding:10px 0; border-bottom:1px solid #eef0f5; font-size:14px; }
    .um-row:last-child { border-bottom:0; }
    .um-row span { color:#8b93a7; flex-shrink:0; }
    .um-row b { text-align:right; font-weight:600; overflow-wrap:anywhere; }
    .um-actions { display:flex; gap:10px; padding:8px 20px 0; }
    .um-actions > * { flex:1 1 0; min-width:0; }
    .um-actions .btn { width:100%; min-width:0; white-space:normal; }
    .um-form { padding:6px 20px 0; }
    tr.user-row td:first-child { cursor:pointer; }
</style>
@endsection

@section('scripts')
<script>
(function () {
    var back = document.getElementById('um-back');
    var $ = function (id) { return document.getElementById(id); };
    var current = null;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
    function row(k, v) { return '<div class="um-row"><span>' + k + '</span><b>' + (v ? esc(v) : '—') + '</b></div>'; }

    function show(mode) {
        $('um-view').style.display = mode === 'view' ? '' : 'none';
        $('um-edit-form').style.display = mode === 'edit' ? '' : 'none';
    }

    function open(btn) {
        current = btn;
        var d = btn.dataset;
        $('um-photo').innerHTML = d.photo
            ? '<img class="um-photo" src="' + esc(d.photo) + '" alt="">'
            : '<div class="um-photo">' + esc((d.name || '?').charAt(0).toUpperCase()) + '</div>';
        $('um-name').textContent = d.name;
        $('um-tags').innerHTML =
            '<span class="um-tag">' + esc(d.roleText) + '</span>' +
            '<span class="um-tag ' + (d.approved === '1' ? 'green' : 'yellow') + '">' + esc(d.status) + '</span>' +
            (d.resetRequested ? '<span class="um-tag warn">Password reset requested</span>' : '');
        $('um-rows').innerHTML =
            row('Name', d.name) + row('Email', d.email) + row('Phone', d.phone) +
            row('Birthday', d.birthdayText) + row('Address', d.address) +
            row('Role', d.roleText) + row('Status', d.status) + row('Joined', d.joined);

        var approve = $('um-approve-form');
        approve.action = d.urlApprove;
        approve.style.display = d.approved === '1' ? 'none' : '';
        $('um-reset-form').action = d.urlReset;
        $('um-delete-form').action = d.urlDelete;
        $('um-delete-btn').textContent = d.approved === '1' ? 'Delete' : 'Reject & delete';

        var f = $('um-edit-form');
        f.action = d.urlUpdate;
        $('um-edit-id').value = d.id;
        f.first_name.value = d.first || '';
        f.middle_name.value = d.middle || '';
        f.last_name.value = d.last || ''; if (f.suffix) f.suffix.value = d.suffix || ''; if (f.cashier_id) f.cashier_id.value = d.cashier || ''; if (f.gender) f.gender.value = d.gender || '';
        f.email.value = d.email || '';
        f.phone.value = d.phone || '';
        f.birthday.value = d.birthday || '';
        f.address.value = d.address || '';
        f.role.value = d.role || 'cashier';

        show('view');
        back.classList.add('show');
    }

    function close() { back.classList.remove('show'); }

    document.querySelectorAll('.u-view').forEach(function (b) {
        b.addEventListener('click', function () { open(b); });
    });
    document.querySelectorAll('tr.user-row').forEach(function (tr) {
        var b = tr.querySelector('.u-view'), c = tr.querySelector('td:first-child');
        if (b && c) c.addEventListener('click', function () { b.click(); });
    });

    $('um-edit-btn').addEventListener('click', function () { show('edit'); });
    $('um-edit-cancel').addEventListener('click', function () { show('view'); });
    $('um-close').addEventListener('click', close);
    back.addEventListener('click', function (e) { if (e.target === back) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

    $('um-reset-form').addEventListener('submit', function (e) {
        e.preventDefault(); var __cf = e.target.form || e.target.closest('form'); confirmDialog({title:'Reset password', message:'Reset password for ' + current.dataset.name + '? A new password will be generated and shown to you.', ok:'Reset'}).then(function (ok) { if (ok) __cf.submit(); });
    });
    $('um-delete-form').addEventListener('submit', function (e) {
        var verb = current.dataset.approved === '1' ? 'Delete' : 'Reject and delete';
        e.preventDefault(); var __cf = e.target.form || e.target.closest('form'); confirmDialog({title:verb + ' user', message:verb + ' ' + current.dataset.name + '?', ok:verb}).then(function (ok) { if (ok) __cf.submit(); });
    });

    var copy = $('copy-pass');
    if (copy) {
        copy.addEventListener('click', function () {
            var text = $('temp-pass').textContent.trim();
            var done = function () { copy.textContent = 'Copied ✓'; };
            if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done); }
            else {
                var r = document.createRange(); r.selectNodeContents($('temp-pass'));
                var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
                try { document.execCommand('copy'); done(); } catch (e) {}
            }
        });
    }

    // After a failed "Save changes" validation, reopen the same staff in edit mode with what they typed.
    var failedId = @json(old('_edit_user'));
    if (failedId) {
        var btn = document.querySelector('.u-view[data-id="' + failedId + '"]');
        if (btn) {
            open(btn);
            var f = $('um-edit-form'), old = @json(old());
            ['first_name', 'middle_name', 'last_name', 'email', 'phone', 'birthday', 'address', 'role'].forEach(function (k) {
                if (old[k] !== undefined && old[k] !== null) f[k].value = old[k];
            });
            show('edit');
        }
    }
})();
</script>
@endsection
