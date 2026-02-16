// ===== Topbar User Dropdown (event delegation – Turbo-safe) =====
document.addEventListener('click', function (e) {
    var trigger = e.target.closest('#topbarUserTrigger');
    var dropdown = document.getElementById('topbarUserDropdown');
    if (!dropdown) return;

    if (trigger) {
        e.stopPropagation();
        var isOpen = dropdown.classList.toggle('open');
        trigger.setAttribute('aria-expanded', isOpen);
        return;
    }

    // Click outside – close
    if (!dropdown.contains(e.target)) {
        dropdown.classList.remove('open');
        var btn = document.getElementById('topbarUserTrigger');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        var dropdown = document.getElementById('topbarUserDropdown');
        if (dropdown && dropdown.classList.contains('open')) {
            dropdown.classList.remove('open');
            var btn = document.getElementById('topbarUserTrigger');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    }
});

document.addEventListener('turbo:load', function () {

    // ===== Sidebar Toggle =====
    var sidebar = document.getElementById('sidebar');
    var toggle = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('sidebarOverlay');

    if (toggle && sidebar && overlay) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        });
    }

    // ===== Animated Number Counter =====
    document.querySelectorAll('[data-count-to]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count-to'), 10) || 0;
        if (target === 0) { el.textContent = '0'; return; }
        var duration = 800;
        var start = null;
        function step(ts) {
            if (!start) start = ts;
            var progress = Math.min((ts - start) / duration, 1);
            var ease = 1 - Math.pow(1 - progress, 3);          // easeOutCubic
            el.textContent = Math.round(ease * target).toLocaleString();
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });

    // ===== Animated Progress Bars =====
    document.querySelectorAll('[data-bar-width]').forEach(function (el) {
        var pct = el.getAttribute('data-bar-width');
        // Delay slightly so transition fires
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                el.style.width = pct + '%';
            });
        });
    });

    // ===== Auto-dismiss Flash Alerts (admin) =====
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.classList.add('fade-out');
            el.addEventListener('transitionend', function () {
                el.remove();
            });
        }, 4000);
    });

    // ===== Respect prefers-reduced-motion =====
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.animate-in').forEach(function (el) {
            el.style.animation = 'none';
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
        document.querySelectorAll('[data-bar-width]').forEach(function (el) {
            el.style.transition = 'none';
        });
    }

});
