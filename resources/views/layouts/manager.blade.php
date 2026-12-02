<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Manager') - Restaurant Menu Platform</title>
@include('partials.favicon')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ resmenu_public_asset('css/admin.css') }}">
<link rel="stylesheet" href="{{ resmenu_public_asset('css/manager-shell.css') }}?v={{ is_file(public_path('assets/css/manager-shell.css')) ? filemtime(public_path('assets/css/manager-shell.css')) : '1' }}">
<style>
:root{--bg:#f2f4f7;--sidebar:#0f172a;--primary:#1e3a5f;--primary-dark:#0f172a;--danger:#dc2626;--text:#111827;--muted:#6b7280;--card:#ffffff;--radius:14px;--impersonation-banner-height:0px;--shell-topbar-height:5.25rem;--sidebar-rail-width:72px;--sidebar-open-width:256px;}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,sans-serif;background:var(--bg);color:var(--text)}
.app{display:flex;min-height:100vh}
@media(min-width:769px){.sidebar-modern{transform:translateX(0)!important}.content{margin-left:var(--sidebar-rail-width,72px)!important}.app.is-sidebar-open .content{margin-left:var(--sidebar-open-width,256px)!important}}
</style>
@stack('head')
</head>
<body @class(['is-impersonating' => session('impersonating')])>
@include('partials.impersonation-banner')
<div class="app">
  @include('partials.manager-sidebar')
  <div class="content">
    <div class="header">
      <div class="header-left">
        <div class="header-user">
          <div class="header-user-avatar">{{ $layoutUserInitials }}</div>
          <div class="header-user-copy">
            <p class="header-user-name">{{ $layoutUsername }}</p>
            <p class="header-user-role">{{ $layoutRestaurant->name ?? 'Manager' }}</p>
          </div>
        </div>
      </div>
      <div class="header-title">@yield('title', $layoutPageTitle ?? 'Manager')</div>
      <div class="header-actions">
        @if($layoutRestaurant?->slug ?? false)
          <a href="{{ route('public.menu', $layoutRestaurant->slug) }}" target="_blank" rel="noopener" class="btn-view-menu">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:18px !important;height:18px !important;max-width:18px;max-height:18px;">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>View Menu</span>
          </a>
        @endif
        <a href="https://resmenu.net/contact" class="header-icon-btn header-desktop-only" target="_blank" rel="noopener noreferrer" title="Help Center" aria-label="Help Center">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
          </svg>
        </a>
        <form action="{{ route('logout') }}" method="post" class="header-logout-form header-desktop-only">
          @csrf
          <button type="submit" class="header-icon-btn header-icon-btn--danger" title="Logout" aria-label="Logout">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
            </svg>
          </button>
        </form>
      </div>
    </div>
    <main>
      @if(session('success'))
        <div class="message message-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="message message-error">{{ session('error') }}</div>
      @endif
      @include('partials.manager.email-verification-banner')
      @if($errors->any())
        <div class="message message-error">
          @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script src="{{ resmenu_public_asset('js/actions-dropdown.js') }}"></script>
@include('partials.legacy.sidebar-scripts')
<script src="{{ resmenu_public_asset('js/admin.js') }}"></script>
@include('partials.legacy.password-toggle')
@include('partials.session-idle-redirect')
@stack('scripts')
</body>
</html>
