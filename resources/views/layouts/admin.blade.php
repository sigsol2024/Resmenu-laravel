<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Admin') - Restaurant Menu Platform</title>
@include('partials.favicon')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ resmenu_public_asset('css/admin.css') }}">
<link rel="stylesheet" href="{{ resmenu_public_asset('css/admin-shell.css') }}?v={{ is_file(public_path('assets/css/admin-shell.css')) ? filemtime(public_path('assets/css/admin-shell.css')) : '1' }}">
<style>
:root{--sidebar-rail-width:72px;--sidebar-open-width:256px;--shell-topbar-height:5.25rem;}
@media(min-width:769px){.sidebar-modern{transform:translateX(0)!important}.content{margin-left:var(--sidebar-rail-width)!important}.app.is-sidebar-open .content{margin-left:var(--sidebar-open-width)!important}}
</style>
@stack('head')
</head>
<body>
<div class="app">
  @include('partials.admin-sidebar')
  <div class="content">
    <div class="header">
      <div class="header-left">
        @if($showBackToDashboard ?? false)
          <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-small" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 16px; height: 16px;">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Dashboard
          </a>
        @else
          <div class="header-user">
            <div class="header-user-avatar">{{ $layoutUserInitials }}</div>
            <div class="header-user-copy">
              <p class="header-user-name">{{ $layoutUsername }}</p>
              <p class="header-user-role">{{ $layoutRoleLabel ?? 'Administrator' }}</p>
            </div>
          </div>
        @endif
      </div>
      <div class="header-title">@yield('title', 'Admin')</div>
      <div class="header-actions">
        <a href="{{ $layoutProfileUrl ?? route('admin.profile.show') }}" class="header-icon-btn header-desktop-only" title="Profile" aria-label="Profile">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
          </svg>
        </a>
        <form action="{{ route('admin.logout') }}" method="post" class="header-logout-form header-desktop-only">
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
      @if(isset($errors) && $errors->any())
        <div class="message message-error">
          @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
@include('partials.legacy.admin-footer')
@include('partials.session-idle-redirect')
@stack('scripts')
</body>
</html>
