@php
    $activeId = 'dashboard';
    if (request()->routeIs('manager.dashboard')) {
        $activeId = 'dashboard';
    } elseif (request()->routeIs('manager.menu-items.*', 'manager.menu-import.*')) {
        $activeId = 'menu-items';
    } elseif (request()->routeIs('manager.categories.*')) {
        $activeId = 'categories';
    } elseif (request()->routeIs('manager.sections.*')) {
        $activeId = 'sections';
    } elseif (request()->routeIs('manager.orders.*')) {
        $activeId = 'orders';
    } elseif (request()->routeIs('manager.bank-transfers.*')) {
        $activeId = 'bank-transfers';
    } elseif (request()->routeIs('manager.reservations.*')) {
        $activeId = 'reservations';
    } elseif (request()->routeIs('manager.table-inventory.*')) {
        $activeId = 'table-inventory';
    } elseif (request()->routeIs('manager.qr.*')) {
        $activeId = 'qr-code';
    } elseif (request()->routeIs('manager.customization')) {
        $activeId = 'customization';
    } elseif (request()->routeIs('manager.billing.payment-settings')) {
        $activeId = 'payment-settings';
    } elseif (request()->routeIs('manager.billing.*')) {
        $activeId = 'billing';
    } elseif (request()->routeIs('manager.settings.*')) {
        $activeId = 'settings';
    }

    $activeGroupIds = [];
    foreach ($layoutNavItems as $navItem) {
        if (empty($navItem['children'])) {
            continue;
        }
        foreach ($navItem['children'] as $child) {
            if (($child['id'] ?? '') === $activeId) {
                $activeGroupIds[] = $navItem['id'];
                break;
            }
        }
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
                @if($layoutLogoUrl)
                    <img src="{{ $layoutLogoUrl }}" alt="{{ $layoutRestaurant->name ?? 'Restaurant' }}" class="logo-image-modern">
                @else
                    <div class="logo-icon-modern">{{ strtoupper(substr($layoutRestaurant->name ?? 'M', 0, 1)) }}</div>
                @endif
                <div class="logo-text">
                    <span class="logo-title">{{ $layoutRestaurant->name ?? 'Manager' }}</span>
                    <span class="logo-subtitle">Restaurant Dashboard</span>
                </div>
            </div>
        </div>
        <button type="button" onclick="toggleCollapse(event)" class="collapse-btn-modern" aria-label="Open sidebar" aria-controls="sidebar" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="collapse-icon" data-when="closed">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="collapse-icon is-close-icon" data-when="open">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Manager">
        <ul class="nav-list">
            @foreach($layoutNavItems as $item)
                @if(!empty($item['children']))
                    @php
                        $groupHasActive = in_array($item['id'], $activeGroupIds, true);
                        $groupBadge = $item['badge'] ?? null;
                    @endphp
                    <li class="nav-group {{ $groupHasActive ? 'has-active' : '' }}" data-nav-group="{{ $item['id'] }}">
                        <button
                            type="button"
                            class="nav-item nav-group-toggle {{ $groupHasActive ? 'active' : '' }}"
                            title="{{ $item['name'] }}"
                            aria-expanded="false"
                            onclick="toggleNavGroup(this, event)"
                        >
                            <div class="nav-icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                @if(!empty($groupBadge))
                                    <span class="nav-badge nav-badge--icon">{{ (int) $groupBadge > 99 ? '99+' : $groupBadge }}</span>
                                @endif
                            </div>
                            <span class="nav-text">{{ $item['name'] }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="nav-chevron" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <ul class="nav-submenu">
                            @foreach($item['children'] as $child)
                                <li>
                                    <a
                                        href="{{ $child['href'] }}"
                                        class="nav-item nav-subitem {{ $activeId === $child['id'] ? 'active' : '' }}"
                                        title="{{ $child['name'] }}"
                                    >
                                        <div class="nav-icon-wrapper">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $child['icon'] }}" />
                                            </svg>
                                            @if(!empty($child['badge']))
                                                <span class="nav-badge nav-badge--icon">{{ (int) $child['badge'] > 99 ? '99+' : $child['badge'] }}</span>
                                            @endif
                                        </div>
                                        <span class="nav-text">{{ $child['name'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li>
                        <a href="{{ $item['href'] }}" class="nav-item {{ $activeId === $item['id'] ? 'active' : '' }}" title="{{ $item['name'] }}">
                            <div class="nav-icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                @if(!empty($item['badge']))
                                    <span class="nav-badge nav-badge--icon">{{ (int) $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </div>
                            <span class="nav-text">{{ $item['name'] }}</span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
    <div class="sidebar-footer-modern">
        <div class="sidebar-profile">
            <div class="profile-card">
                <div class="profile-avatar">{{ $layoutUserInitials }}</div>
                <div class="profile-info">
                    <p class="profile-name">{{ $layoutUsername }}</p>
                    <p class="profile-role">{{ $layoutRestaurant->name ?? '' }}</p>
                </div>
            </div>
        </div>
        <div class="sidebar-logout">
            <a href="https://resmenu.net/contact" class="logout-btn help-btn" target="_blank" rel="noopener noreferrer" title="Help Center">
                <div class="nav-icon-wrapper" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                    </svg>
                </div>
                <span class="nav-text">Help Center</span>
            </a>
        </div>
        <div class="sidebar-logout">
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="logout-btn" title="Logout">
                    <div class="nav-icon-wrapper" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="nav-icon logout-icon">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                    </div>
                    <span class="nav-text">Logout</span>
                </button>
            </form>
        </div>
    </div>
</aside>
