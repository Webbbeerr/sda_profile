/**
 * User Dashboard — Dynamic Behaviors
 */
document.addEventListener('turbo:load', function () {

    // ===== Auto-dismiss Flash Alerts =====
    document.querySelectorAll('.user-alert').forEach(function (el) {
        setTimeout(function () {
            el.classList.add('fade-out');
            el.addEventListener('transitionend', function () {
                el.remove();
            });
        }, 4000);
    });

    // ===== Completeness Ring — animate stroke-dasharray =====
    document.querySelectorAll('.completeness-ring').forEach(function (ring) {
        var pct = parseInt(ring.style.getPropertyValue('--ring-pct'), 10) || 0;
        var fill = ring.querySelector('.ring-fill');
        if (fill) {
            // Reset to 0 and let CSS animation kick in
            fill.style.strokeDasharray = '0, 100';
            // Use CSS keyframe with --ring-pct variable
            // Force reflow to restart animation
            void fill.offsetWidth;
            fill.style.animation = 'none';
            void fill.offsetWidth;
            fill.style.animation = '';
        }
    });

    // ===== Reduce Motion — respect OS preference =====
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.animate-in, .user-ann-card').forEach(function (el) {
            el.style.animation = 'none';
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
        document.querySelectorAll('.ring-fill').forEach(function (el) {
            var ring = el.closest('.completeness-ring');
            if (ring) {
                var pct = parseInt(ring.style.getPropertyValue('--ring-pct'), 10) || 0;
                el.style.animation = 'none';
                el.style.strokeDasharray = pct + ', 100';
            }
        });
    }

});

// ===== User Nav Dropdown (event delegation – Turbo-safe) =====
document.addEventListener('click', function (e) {
    var trigger = e.target.closest('#userNavTrigger');
    var dropdown = document.getElementById('userNavDropdown');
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
        var btn = document.getElementById('userNavTrigger');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        var dropdown = document.getElementById('userNavDropdown');
        if (dropdown && dropdown.classList.contains('open')) {
            dropdown.classList.remove('open');
            var btn = document.getElementById('userNavTrigger');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    }
});
