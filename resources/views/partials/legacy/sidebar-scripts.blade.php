<script>
(function () {
  var app = document.querySelector('.app');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.querySelector('.sidebar-overlay');
  var hamburger = document.querySelector('.mobile-hamburger');
  var toggleBtn = document.querySelector('.collapse-btn-modern');
  var lastDesktop = null;

  function isDesktop() {
    return window.matchMedia('(min-width: 769px)').matches;
  }

  function isOpen() {
    return !!(app && app.classList.contains('is-sidebar-open'));
  }

  function syncToggle(open) {
    if (toggleBtn) {
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggleBtn.setAttribute('aria-label', open ? 'Close sidebar' : 'Open sidebar');
    }
    if (hamburger) {
      hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
      hamburger.classList.toggle('hidden', !isDesktop() && open);
    }
    if (overlay) {
      overlay.setAttribute('aria-hidden', (!open || isDesktop()) ? 'true' : 'false');
    }
    document.body.classList.toggle('sidebar-drawer-open', open && !isDesktop());
  }

  function closeNavGroups() {
    if (!sidebar) return;
    sidebar.querySelectorAll('.nav-group.is-open').forEach(function (group) {
      group.classList.remove('is-open');
      var button = group.querySelector('.nav-group-toggle');
      if (button) button.setAttribute('aria-expanded', 'false');
    });
  }

  function setSidebarOpen(open) {
    if (!app || !sidebar) return;
    app.classList.toggle('is-sidebar-open', open);
    sidebar.classList.toggle('is-open', open);
    sidebar.classList.toggle('mobile-open', !isDesktop() && open);
    if (overlay) overlay.classList.toggle('show', !isDesktop() && open);
    syncToggle(open);
    if (!open) closeNavGroups();
  }

  function toggleSidebar(event) {
    if (event && typeof event.stopPropagation === 'function') {
      event.preventDefault();
      event.stopPropagation();
    }
    setSidebarOpen(!isOpen());
  }

  window.toggleMobile = toggleSidebar;
  window.toggleCollapse = toggleSidebar;

  window.toggleNavGroup = function (button, event) {
    if (event && typeof event.stopPropagation === 'function') {
      event.stopPropagation();
    }
    var group = button && button.closest('.nav-group');
    if (!group) return;

    // Opening from the closed rail: expand first, then open this group only.
    if (!isOpen()) {
      setSidebarOpen(true);
      closeNavGroups();
      group.classList.add('is-open');
      button.setAttribute('aria-expanded', 'true');
      return;
    }

    var willOpen = !group.classList.contains('is-open');
    closeNavGroups();
    if (willOpen) {
      group.classList.add('is-open');
      button.setAttribute('aria-expanded', 'true');
    }
  };

  if (overlay) {
    overlay.addEventListener('click', function (event) {
      event.stopPropagation();
      setSidebarOpen(false);
    });
  }

  document.addEventListener('click', function (event) {
    if (!isOpen()) return;
    if (sidebar && sidebar.contains(event.target)) return;
    if (toggleBtn && toggleBtn.contains(event.target)) return;
    if (hamburger && hamburger.contains(event.target)) return;
    setSidebarOpen(false);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setSidebarOpen(false);
  });

  window.addEventListener('resize', function () {
    var desktop = isDesktop();
    if (lastDesktop === null) {
      lastDesktop = desktop;
      return;
    }
    if (desktop === lastDesktop) return;
    lastDesktop = desktop;
    setSidebarOpen(false);
    if (sidebar) sidebar.style.transform = '';
  });

  // Every page load starts closed — never restore an expanded preference.
  lastDesktop = isDesktop();
  setSidebarOpen(false);
})();
</script>
