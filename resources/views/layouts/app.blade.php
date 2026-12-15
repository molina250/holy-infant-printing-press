<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Holy Infant Printing Press Co.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v=3">
</head>
<body>
@php
    $authUser = auth()->user();
    $allowed = $authUser->allowedModules();
    $navItems = [
        ['key' => 'dashboard',  'label' => 'Dashboard',        'icon' => 'dashboard',   'route' => 'dashboard'],
        ['key' => 'orders',     'label' => 'Print Orders',     'icon' => 'orders',      'route' => 'orders'],
        ['key' => 'pos',        'label' => 'POS & Quotation',  'icon' => 'pos-receipt', 'route' => 'pos'],
        ['key' => 'cash_balancing', 'label' => 'Cash Balancing', 'icon' => 'wallet',    'route' => 'cash-balancing'],
        ['key' => 'production',    'label' => 'Production Board', 'icon' => 'kanban',       'route' => 'production'],
        ['key' => 'staff_records', 'label' => 'Completed Tasks',  'icon' => 'check-circle', 'route' => 'production.records'],
        ['key' => 'customers',  'label' => 'Customers',        'icon' => 'customers',   'route' => 'customers'],
        ['key' => 'inventory',  'label' => 'Inventory',        'icon' => 'inventory',   'route' => 'inventory'],
        ['key' => 'suppliers',  'label' => 'Suppliers',        'icon' => 'suppliers',   'route' => 'suppliers'],
        ['key' => 'reports',    'label' => 'Reports',          'icon' => 'reports',     'route' => 'reports'],
        ['key' => 'settings',   'label' => 'Settings',         'icon' => 'settings',    'route' => 'settings'],
    ];
@endphp

<div class="app-shell" id="appShell">
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeMobileSidebar()"></div>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <img src="{{ asset('images/holy-infant-logo.png') }}" alt="Holy Infant Printing Press Co." class="sidebar-logo-img">
            <div class="sidebar-brand-text">
                <div class="brand-title">Holy Infant</div>
                <div class="brand-sub">Printing Press Co.</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            @foreach($navItems as $item)
                @if(in_array($item['key'], $allowed, true))
                    <a href="{{ route($item['route']) }}"
                       title="{{ $item['label'] }}"
                       class="nav-item {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" />
                        <span class="nav-label">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <a href="{{ route('profile') }}"
               title="My Profile"
               class="nav-item {{ request()->routeIs('profile') ? 'active' : '' }}"
               style="margin-bottom:4px;">
                <x-icon name="customers" :size="18" />
                <span class="nav-label">My Profile</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="signout-btn" title="Sign Out">
                    <x-icon name="logout" :size="18" />
                    <span class="signout-label">Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleSidebar()" aria-label="Toggle Menu">
                    <x-icon name="menu" :size="18" />
                </button>
                <div>
                    <h1 class="topbar-title">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="topbar-subtitle">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="topbar-right">
                <div class="topbar-actions">
                    @yield('header_actions')
                </div>

                <a href="{{ route('profile') }}" class="topbar-user" title="Edit Profile" style="text-decoration:none;color:inherit;">
                    <div class="topbar-avatar">{{ $authUser->initials() }}</div>
                    <div class="topbar-user-text">
                        <div class="topbar-user-name">{{ $authUser->name }}</div>
                        <div class="topbar-user-role">{{ $authUser->roleLabel() }}</div>
                    </div>
                </a>
            </div>
        </header>

        <main class="page-content">
            @if(session('success'))
                <div class="alert-strip alert-success">
                    <div class="alert-strip-left">
                        <span class="alert-icon"><x-icon name="check-circle" :size="17" /></span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="btn-icon" onclick="this.parentElement.remove()" aria-label="Dismiss">
                        <x-icon name="close" :size="15" />
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-strip alert-danger">
                    <div class="alert-strip-left">
                        <span class="alert-icon"><x-icon name="alert" :size="17" /></span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" class="btn-icon" onclick="this.parentElement.remove()" aria-label="Dismiss">
                        <x-icon name="close" :size="15" />
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('modals')

<script>
    const appShell = document.getElementById('appShell');
    const sidebarEl = document.getElementById('sidebar');
    const backdropEl = document.getElementById('sidebarBackdrop');

    // Restore desktop collapsed preference
    if (window.innerWidth > 960 && localStorage.getItem('hi_sidebar_collapsed') === '1') {
        appShell.classList.add('sidebar-collapsed');
    }

    function closeMobileSidebar() {
        sidebarEl.classList.remove('open');
        backdropEl.classList.remove('open');
    }

    function toggleSidebar() {
        if (window.innerWidth <= 960) {
            const open = !sidebarEl.classList.contains('open');
            sidebarEl.classList.toggle('open', open);
            backdropEl.classList.toggle('open', open);
        } else {
            const collapsed = appShell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('hi_sidebar_collapsed', collapsed ? '1' : '0');
        }
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth > 960) {
            closeMobileSidebar();
        }
    });
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('open');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('open');
    }
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-backdrop')) e.target.classList.remove('open');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.open').forEach(m => m.classList.remove('open'));
    });
</script>
@stack('scripts')
</body>
</html>
