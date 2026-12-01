<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Five Star Chicken Shop</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app-pos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar no-print">
        <div class="brand">
            <div class="brand-logo"><img src="{{ asset('images/logo.png') }}" alt="Five Star Chicken Shop"></div>
            <div style="text-align:center">
                <div class="brand-name">FIVE STAR</div>
                <div class="brand-sub">CHICKEN SHOP</div>
            </div>
        </div>

        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-icon name="dashboard"/> Dashboard</a>
            <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index') || request()->routeIs('sale.*') ? 'active' : '' }}"><x-icon name="sales"/> Sales</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}"><x-icon name="products"/> Products</a>
            @endif
            <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.index') ? 'active' : '' }}"><x-icon name="inventory"/> Inventory</a>
            <a href="{{ route('transactions.index') }}" class="{{ request()->routeIs('transactions.*') ? 'active' : '' }}"><x-icon name="transactions"/> Transactions</a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.index') ? 'active' : '' }}"><x-icon name="reports"/> {{ auth()->user()->isAdmin() ? 'Reports' : 'My Report' }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.index') ? 'active' : '' }}"><x-icon name="users"/> Users @if (($pendingUsers = \App\Models\User::where('role', '!=', 'admin')->where(fn ($q) => $q->where('is_approved', false)->orWhereNotNull('reset_requested_at'))->count()) > 0)<span class="nav-badge">{{ $pendingUsers }}</span>@endif</a>
                <a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.index') || request()->routeIs('logs.index') ? 'active' : '' }}"><x-icon name="settings"/> Settings</a>
            @endif
            @if (! auth()->user()->isAdmin())
                {{-- cashier-settings-link --}}
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}"><x-icon name="settings"/> Settings</a>
            @endif
        </nav>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <h1>@yield('page_title', 'Dashboard')</h1>
                <div class="shop">{{ \App\Models\Setting::get('shop_name', 'Five Star Chicken Shop') }}</div>
            </div>
            <div class="topbar-right">
                <div class="datetime-pill"><x-icon name="calendar"/> {{ now()->format('F j, Y') }}, {{ now()->format('l, g:i A') }}</div>
                <a href="{{ route('profile.edit') }}" class="user-chip" style="text-decoration:none; color:inherit;" title="My Profile">
                    @if (auth()->user()->avatarUrl())
                        <img class="avatar" src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" style="object-fit:cover;">
                    @else
                        <div class="avatar" style="background:var(--brand); color:#fff;">{{ auth()->user()->initial() }}</div>
                    @endif
                    <div class="user-meta">
                        <div class="name">{{ auth()->user()->name }}</div>
                        <div class="role">{{ auth()->user()->idLabel() ? auth()->user()->idLabel().' · ' : '' }}{{ auth()->user()->isAdmin() ? 'Administrator' : 'Cashier' }}</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-btn"><x-icon name="logout"/> Log out</button>
                </form>
            </div>
        </div>

        @include('partials.alerts')

        @yield('content')
    </main>
</div>
@include('partials.logout-modal')
<script src="{{ asset('js/password-toggle.js') }}"></script>
<script src="{{ asset('js/mobile-nav.js') }}"></script>
<script src="{{ asset('js/user-menu.js') }}"></script>
<script src="{{ asset('js/chart-values.js') }}"></script>
<script src="{{ asset('js/pos-cart-bar.js') }}"></script>
@yield('scripts')
    <script src="{{ asset('js/confirm-modal.js') }}"></script>
</body>
</html>
