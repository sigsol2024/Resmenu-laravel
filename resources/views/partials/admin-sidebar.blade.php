@php
    $activeId = 'dashboard';
    $path = request()->path();
    foreach ($layoutNavItems as $item) {
        $itemPath = trim(parse_url($item['href'], PHP_URL_PATH) ?? '', '/');
        if ($itemPath !== '' && str_contains($path, $itemPath)) {
            $activeId = $item['id'];
        }
    }
    if (request()->routeIs('admin.dashboard')) {
        $activeId = 'dashboard';
    }
    if (request()->routeIs('admin.restaurants.show', 'admin.restaurants.impersonate', 'admin.restaurants.hub')) {
        $activeId = 'restaurants';
    }
    if (request()->routeIs('admin.admins.*')) {
        $activeId = 'admins';
    }
    if (request()->routeIs('admin.profile.*')) {
        $activeId = 'profile';
    }
@endphp
<button type="button" onclick="toggleMobile(event)" class="mobile-hamburger" aria-label="Open sidebar" aria-controls="sidebar" aria-expanded="false">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="hamburger-icon">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
    </svg>
</button>
<div class="sidebar-overlay" aria-hidden="true"></div>
<aside class="sidebar-modern" id="sidebar">
    <div class="sidebar-header-modern">
        <div class="sidebar-logo-wrapper">
            <div class="sidebar-logo">
                <div class="logo-icon-modern">S</div>
                <div class="logo-text">
                    <span class="logo-title">{{ $layoutRoleLabel ?? 'Administrator' }}</span>
                    <span class="logo-subtitle">Dashboard</span>
                </div>
            </div>
        </div>
        <button type="button" onclick="toggleCollapse(event)" class="collapse-btn-modern" aria-label="Open sidebar" aria-controls="sidebar" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="collapse-icon" data-when="closed">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="collapse-icon is-close-icon" data-when="open">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Admin">
        <ul class="nav-list">
            @foreach($layoutNavItems as $item)
                <li>
                    <a href="{{ $item['href'] }}" class="nav-item {{ $activeId === $item['id'] ? 'active' : '' }}" data-tooltip="{{ $item['name'] }}">
                        <div class="nav-icon-wrapper">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                        </div>
                        <span class="nav-text">{{ $item['name'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <div class="sidebar-footer-modern sidebar-footer-mobile">
        <a href="{{ $layoutProfileUrl ?? route('admin.profile.show') }}" class="logout-btn help-btn" data-tooltip="Profile">
            <div class="nav-icon-wrapper" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </div>
            <span class="nav-text">Profile</span>
        </a>
        <form action="{{ route('admin.logout') }}" method="post">
            @csrf
            <button type="submit" class="logout-btn" data-tooltip="Logout">
                <div class="nav-icon-wrapper" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon logout-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                </div>
                <span class="nav-text">Logout</span>
            </button>
        </form>
    </div>
</aside>
