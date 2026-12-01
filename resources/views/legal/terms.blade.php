@extends('layouts.guest')
@section('title', 'Terms of Service')
@section('content')
<div class="legal">
    <h1>Terms of Service</h1>
    <p class="hint">Last updated: November 10, 2026</p>

    <h2>1. Accounts</h2>
    <p>The first account becomes the administrator. Later sign-ups are cashiers and must be approved by an administrator before logging in. Keep your password private and give accurate information. You are responsible for all activity under your account.</p>

    <h2>2. Acceptable use</h2>
    <p>Use the system only for shop operations: sales, products, inventory and reports. Do not enter false transactions, tamper with records, share your login, or try to access data you are not allowed to see.</p>

    <h2>3. Roles</h2>
    <p>Administrators manage products, inventory, users, settings, reports, refunds and voids. Cashiers process sales and view transactions. Access can be changed or removed at any time.</p>

    <h2>4. Records</h2>
    <p>Sales, voids, refunds, stock changes and log-ins are recorded with the user who did them. These records belong to the shop.</p>

    <h2>5. Availability</h2>
    <p>The system is provided "as is" without guarantee of uninterrupted service. Keep backups of important data.</p>

    <h2>6. Suspension</h2>
    <p>An administrator may suspend or delete accounts that break these Terms.</p>

    <h2>7. Changes</h2>
    <p>These Terms may be updated. Continued use means you accept the changes.</p>
</div>
@endsection
@section('footer')
    <div class="guest-foot"><a href="javascript:history.back()" class="link-brand">&larr; Back</a></div>
@endsection
