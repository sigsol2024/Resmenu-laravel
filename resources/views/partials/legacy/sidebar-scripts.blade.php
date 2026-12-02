<script>
(function () {
  var app = document.querySelector('.app');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.querySelector('.sidebar-overlay');
  var hamburger = document.querySelector('.mobile-hamburger');
  var toggleBtn = document.querySelector('.collapse-btn-modern');
  var lastDesktop = null;
  var tooltip = document.createElement('div');

  tooltip.className = 'sidebar-tooltip';
  tooltip.setAttribute('role', 'tooltip');
  document.body.appendChild(tooltip);

  function isDesktop() {
    return window.matchMedia('(min-width: 769px)').matches;
  }

  function isOpen() {
    return !!(app && app.classList.contains('is-sidebar-open'));
  }

  function hideTooltip() {
    tooltip.classList.remove('is-visible');
    tooltip.textContent = '';
  }

  function showTooltip(target) {
    if (isOpen() || !isDesktop()) return;
    var label = target.getAttribute('data-tooltip');
    if (!label) return;
    var rect = target.getBoundingClientRect();
    tooltip.textContent = label;
    tooltip.classList.add('is-visible');
    tooltip.style.left = (rect.right + 12) + 'px';
    tooltip.style.top = (rect.top + (rect.height / 2) - (tooltip.offsetHeight / 2)) + 'px';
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
    if (open) hideTooltip();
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

  if (sidebar) {
    sidebar.addEventListener('mouseover', function (event) {
      var target = event.target.closest('[data-tooltip]');
      if (!target || !sidebar.contains(target)) return;
      showTooltip(target);
    });
    sidebar.addEventListener('mouseout', function (event) {
      var target = event.target.closest('[data-tooltip]');
      if (!target) return;
      if (event.relatedTarget && target.contains(event.relatedTarget)) return;
      hideTooltip();
    });
    sidebar.addEventListener('scroll', hideTooltip, true);
  }

  window.addEventListener('resize', function () {
    hideTooltip();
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

  lastDesktop = isDesktop();
  setSidebarOpen(false);
})();
</script>
