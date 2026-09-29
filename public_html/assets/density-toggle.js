// Wires up the Compact/Comfortable density switch on the analyst
// portal. Source of truth is now server-side (app/views/header.php
// reads it and sets data-density on <html> before first paint) --
// localStorage is kept only as an instant-apply / offline fallback
// so a slow or failed network request never delays the visual
// change the person just asked for.
(function () {
    var group = document.getElementById('density-toggle');
    if (!group) return;

    var root = document.documentElement;
    var STORAGE_KEY = 'dpsnet_density';
    var buttons = group.querySelectorAll('button[data-density]');
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function apply(value) {
        if (value === 'compact') {
            root.setAttribute('data-density', 'compact');
        } else {
            root.removeAttribute('data-density');
            value = 'comfortable';
        }
        buttons.forEach(function (btn) {
            var isActive = btn.getAttribute('data-density') === value;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', String(isActive));
        });
    }

    // Server-rendered <html data-density="..."> (or its absence) is
    // already correct on load -- read that instead of localStorage,
    // so a preference set on another device shows up here too.
    apply(root.getAttribute('data-density') === 'compact' ? 'compact' : 'comfortable');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.getAttribute('data-density');
            apply(value);
            try { localStorage.setItem(STORAGE_KEY, value); } catch (e) {}

            fetch('set_preference.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'key=density&value=' + encodeURIComponent(value) + '&csrf_token=' + encodeURIComponent(csrfToken),
            }).catch(function () {
                // Offline or request failed -- the visual change already
                // applied above and localStorage has it for next load on
                // this device; it just won't follow to another device
                // until a save succeeds.
            });
        });
    });
})();
