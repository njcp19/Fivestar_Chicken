<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Log in') · {{ \App\Models\Setting::get('shop_name', 'Five Star Chicken Shop') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app-pos.css') }}">
</head>
<body>
<div class="guest-wrap">
    <div style="width:100%; max-width:460px;">
        <div class="guest-brand">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="Five Star Chicken Shop"></div>
            <div class="n1">FIVE STAR</div>
            <div class="n2">CHICKEN SHOP</div>
        </div>

        <div class="guest-card">
            @yield('content')
        </div>

        @yield('footer')

        <div class="guest-legal">
            <a href="/terms">Terms of Service</a> &middot; <a href="/privacy">Privacy Policy</a>
        </div>
    </div>
</div>
<script src="{{ asset('js/password-toggle.js') }}"></script>
@yield('scripts')
</body>
</html>
