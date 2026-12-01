@extends('layouts.guest')
@section('title', 'Privacy Policy')
@section('content')
<div class="legal">
    <h1>Privacy Policy</h1>
    <p class="hint">Last updated: November 10, 2026</p>

    <h2>1. What we collect</h2>
    <p>Your name, email, optional phone number, and password (stored only as a secure hash). We also record activity logs (log-ins, sales, voids, refunds, stock changes), your IP address for log-in rate limiting, and a session cookie.</p>

    <h2>2. How we use it</h2>
    <p>To create and approve your account, let you sign in, run the shop (sales, receipts, stock, reports), and keep an audit trail against misuse.</p>

    <h2>3. Who can see it</h2>
    <p>Administrators can see account details and activity logs. Cashiers only see what their role allows. We do not sell your information or use it for advertising.</p>

    <h2>4. Cookies</h2>
    <p>Only essential cookies are used: session, security (CSRF) token, and the optional "Keep me logged in" cookie.</p>

    <h2>5. Security</h2>
    <p>Data is stored in the shop's database. Passwords are hashed, log-in attempts are limited, and access is role-based. Use a strong, unique password.</p>

    <h2>6. Retention</h2>
    <p>Account details are kept while your account is active. Sales and audit records are kept for the shop's business and accounting needs.</p>

    <h2>7. Your choices</h2>
    <p>Ask an administrator to correct your details or delete your account. Some records may be kept for accounting reasons.</p>
</div>
@endsection
@section('footer')
    <div class="guest-foot"><a href="javascript:history.back()" class="link-brand">&larr; Back</a></div>
@endsection
