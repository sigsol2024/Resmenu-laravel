@extends('layouts.manager')

@section('title', 'Dashboard - ' . $restaurant->name)

@push('head')
<link rel="stylesheet" href="{{ resmenu_public_asset('css/pages/manager-dashboard.css') }}">
@endpush

@section('content')
@if($dashCss = resmenu_inline_page_css('manager-dashboard.css'))
<style>{!! $dashCss !!}</style>
@endif

<div class="page-header">
    <h1 class="page-title">{{ $restaurant->name }}</h1>
    <p class="page-subtitle">Overview of your restaurant menu and orders</p>
</div>

@if($pendingTransfers > 0)
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;margin-bottom:24px;border-radius:10px;background:#fffbeb;border:1px solid #fcd34d;border-left:4px solid #f59e0b;">
        <div style="color:#92400e;">
            <strong style="display:block;font-size:1rem;margin-bottom:2px;">{{ $pendingTransfers }} bank transfer {{ $pendingTransfers === 1 ? 'payment is' : 'payments are' }} waiting for your approval</strong>
            <span style="font-size:0.875rem;">Check your account for the money, then approve to create the order (or confirm the reservation deposit).</span>
        </div>
        <a href="{{ route('manager.bank-transfers.index') }}" class="btn btn-primary" style="white-space:nowrap;text-decoration:none;">Review payments</a>
    </div>
@endif

@if(isset($planVisibility) && $planVisibility->hasHiddenContent())
    @php
        $hiddenCategories = (int) ($planVisibility->summary['categories']['hidden_count'] ?? 0);
        $hiddenMenuItems = (int) ($planVisibility->summary['menu_items']['hidden_count'] ?? 0);
        $visibleMenuItems = (int) ($planVisibility->summary['menu_items']['visible_count'] ?? 0);
        $menuItemLimit = $planVisibility->summary['menu_items']['limit'] ?? null;
    @endphp
    <div class="settings-card plan-compliance-card" style="margin-bottom:24px;padding:20px;border-left:4px solid #dc2626;">
        <h2 style="font-size:1.125rem;font-weight:700;margin:0 0 8px;">Some menu content is hidden</h2>
        <p style="font-size:0.9375rem;color:#374151;margin:0 0 12px;">
            @if($hiddenMenuItems > 0 && is_numeric($menuItemLimit))
                Your plan shows {{ (int) $menuItemLimit }} menu items ({{ $visibleMenuItems }} visible now).
                {{ $hiddenMenuItems }} {{ $hiddenMenuItems === 1 ? 'item is' : 'items are' }} saved but not shown on your public menu.
            @elseif($hiddenMenuItems > 0)
                {{ $hiddenMenuItems }} menu {{ $hiddenMenuItems === 1 ? 'item is' : 'items are' }} saved but not shown on your public menu.
            @else
                Some categories exceed your plan and are not shown on your public menu.
            @endif
            Upgrade to make the rest visible.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <div style="font-size:0.8rem;color:#6b7280;">Visible Categories</div>
                <div style="font-size:1.25rem;font-weight:700;">{{ (int)($planVisibility->summary['categories']['visible_count'] ?? 0) }}</div>
            </div>
            <div>
                <div style="font-size:0.8rem;color:#6b7280;">Hidden Categories</div>
                <div style="font-size:1.25rem;font-weight:700;color:#dc2626;">{{ $hiddenCategories }}</div>
            </div>
            <div>
                <div style="font-size:0.8rem;color:#6b7280;">Visible Menu Items</div>
                <div style="font-size:1.25rem;font-weight:700;">{{ $visibleMenuItems }}</div>
            </div>
            <div>
                <div style="font-size:0.8rem;color:#6b7280;">Hidden Menu Items</div>
                <div style="font-size:1.25rem;font-weight:700;color:#dc2626;">{{ $hiddenMenuItems }}</div>
            </div>
        </div>
        <p style="font-size:0.875rem;color:#6b7280;margin:0 0 12px;">Hidden content is not deleted. It appears automatically when you upgrade.</p>
        <a href="{{ route('manager.billing.index') }}" class="btn btn-primary" style="display:inline-block;text-decoration:none;">Upgrade Plan</a>
    </div>
@endif

@if(isset($subscription) && $subscription)
    @if(($subscription['status'] ?? '') === 'trial' && $trialDaysRemaining > 0)
        <div class="subscription-banner trial-banner">
            <div class="banner-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="banner-content">
                <strong>{{ $trialDaysRemaining }} days left in your free trial</strong>
                <span>Your trial ends on {{ \Illuminate\Support\Carbon::parse($subscription['trial_ends_at'])->format('F j, Y') }}. Subscribe to keep all features.</span>
            </div>
            <a href="{{ route('manager.billing.index') }}" class="banner-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                Subscribe Now
            </a>
        </div>
    @elseif(($subscription['status'] ?? '') === 'trial' && $trialDaysRemaining <= 0)
        <div class="subscription-banner expired-banner">
            <div class="banner-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="banner-content">
                <strong>Your free trial has ended</strong>
                <span>Subscribe now to continue using all features.</span>
            </div>
            <a href="{{ route('manager.billing.index') }}" class="banner-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                Subscribe Now
            </a>
        </div>
    @elseif(($subscription['status'] ?? '') === 'expired' || (!($access['valid'] ?? true) && ($access['lockout_reason'] ?? '') === 'subscription_expired'))
        <div class="subscription-banner expired-banner">
            <div class="banner-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="banner-content">
                <strong>Your subscription has expired</strong>
                <span>Renew now to continue managing your menu.</span>
            </div>
            <a href="{{ route('manager.billing.index') }}" class="banner-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Renew Now
            </a>
        </div>
    @endif
@endif

<section class="stats">
    <div class="stat-card">
        <div class="stat-label">Menu Items</div>
        <div class="stat-value">{{ $stats['menu_items'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Categories</div>
        <div class="stat-value">{{ $stats['categories'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Available Items</div>
        <div class="stat-value">{{ $stats['available_items'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Unavailable Items</div>
        <div class="stat-value">{{ $stats['unavailable_items'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value">{{ $stats['total_orders'] + $pendingTransferOrders }}</div>
        @if($pendingTransferOrders > 0)
            <a href="{{ route('manager.bank-transfers.index') }}" style="font-size:0.75rem;color:#92400e;text-decoration:underline;">incl. {{ $pendingTransferOrders }} awaiting payment approval</a>
        @endif
    </div>
    <div class="stat-card">
        <div class="stat-label">Orders Revenue</div>
        <div class="stat-value">₦{{ number_format($stats['total_orders_amount'], 0) }}</div>
    </div>
</section>

@php
    $uniqueBrowsers = count($qrAnalytics['scans_by_browser'] ?? []);
    $uniqueDevices = count($qrAnalytics['scans_by_device'] ?? []);
    $uniqueLocations = count($qrAnalytics['scans_by_location'] ?? []);
    $analyticsChartData = [
        ['label' => 'Total Scans', 'value' => (int) ($qrAnalytics['total_scans'] ?? 0), 'color' => '#5EB344'],
        ['label' => 'Browsers', 'value' => $uniqueBrowsers, 'color' => '#FCB72A'],
        ['label' => 'Device Types', 'value' => $uniqueDevices, 'color' => '#F8821A'],
        ['label' => 'Locations', 'value' => $uniqueLocations, 'color' => '#963D97'],
        ['label' => 'Total Orders', 'value' => (int) $stats['total_orders'], 'color' => '#4f46e5'],
    ];
    $analyticsMax = max(1, ...array_column($analyticsChartData, 'value'));
    foreach ($analyticsChartData as &$chartItem) {
        $pct = ($chartItem['value'] / $analyticsMax) * 100;
        $chartItem['percentage'] = $chartItem['value'] > 0 ? max($pct, 6) : 0;
    }
    unset($chartItem);
@endphp

<section class="chart-card">
    <h2 class="chart-title">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        Analytics Overview
    </h2>
    <div class="simple-bar-chart gradient-bars">
        @foreach($analyticsChartData as $item)
            <div class="item{{ $item['value'] > 0 ? ' item-has-value' : '' }}" style="--clr: {{ $item['color'] }}; --val: {{ round($item['percentage'], 1) }}">
                <div class="label">{{ $item['label'] }}</div>
                <div class="value">{{ number_format($item['value']) }}</div>
            </div>
        @endforeach
    </div>
</section>

<section class="quick-actions">
    <h2 class="section-title">Quick Actions</h2>
    <div class="actions-grid">
        @if($showOrdersQuickAction)
            <a href="{{ route('manager.orders.index') }}" class="action-card">
                <div class="action-header">
                    <div class="action-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                    </div>
                    <div class="action-title">View Orders</div>
                </div>
                <p class="action-desc">Manage and track customer orders, update status, and view order details</p>
                @include('partials.manager.action-arrow')
            </a>
        @endif

        <a href="{{ route('manager.menu-items.index') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-3h6m-3-3h6" />
                    </svg>
                </div>
                <div class="action-title">Manage Menu Items</div>
            </div>
            <p class="action-desc">Create and update menu items with descriptions, prices, and images</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.categories.index') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
                    </svg>
                </div>
                <div class="action-title">Manage Categories</div>
            </div>
            <p class="action-desc">Add, edit, or delete menu categories to organize your menu items</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.sections.index') }}" class="action-card" onclick="openMenuImportModal(); return false;">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                </div>
                <div class="action-title">Import Menu</div>
            </div>
            <p class="action-desc">Upload a CSV of sections, categories and items, review it, then import in one go</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.customization') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42" />
                    </svg>
                </div>
                <div class="action-title">Customize Menu</div>
            </div>
            <p class="action-desc">Change colors, fonts, and styling to match your restaurant brand</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.qr.code') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.5a.75.75 0 01.75-.75h4.5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0V6.31l-3.72 3.72a.75.75 0 01-1.06-1.06l3.72-3.72H4.5a.75.75 0 01-.75-.75zm9.75 0a.75.75 0 01.75-.75h4.5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0V6.31l-3.72 3.72a.75.75 0 11-1.06-1.06l3.72-3.72H14.25a.75.75 0 01-.75-.75zM3.75 15a.75.75 0 01.75.75H5.69l3.72-3.72a.75.75 0 111.06 1.06l-3.72 3.72v1.19a.75.75 0 01-1.5 0v-4.5zm9.75 0a.75.75 0 01.75.75h1.19l-3.72-3.72a.75.75 0 111.06-1.06l3.72 3.72V10.5a.75.75 0 011.5 0v4.5a.75.75 0 01-.75.75z" />
                    </svg>
                </div>
                <div class="action-title">View QR Codes</div>
            </div>
            <p class="action-desc">Generate, customize, and download QR codes for your restaurant menu</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.customization') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.216.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="action-title">Menu Design</div>
            </div>
            <p class="action-desc">Select and customize menu designs to match your restaurant's style</p>
            @include('partials.manager.action-arrow')
        </a>

        <a href="{{ route('manager.settings.edit') }}" class="action-card">
            <div class="action-header">
                <div class="action-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:22px !important;height:22px !important;max-width:22px;max-height:22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="action-title">Settings</div>
            </div>
            <p class="action-desc">Update your account, restaurant details, and password</p>
            @include('partials.manager.action-arrow')
        </a>
    </div>
</section>

@include('manager.menu-import.partials.modal')
@endsection
