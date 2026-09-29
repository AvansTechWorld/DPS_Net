// Wires up the Day/Night switch — shared by every page. theme-init.js
// (loaded in <head>, before paint) already applied any previously-saved
// choice as html[data-theme], so there's no flash on load; this just
// makes the visible button work.
//
// One button per page is expected. It reflects whichever theme is
// actually in effect right now (the saved choice, or — if the person
// has never toggled it — the system's own light/dark preference, which
// the CSS already follows on its own) and lets the person override it,
// persisting that override so it applies on every future page too.
(function () {
    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    var root = document.documentElement;
    var STORAGE_KEY = 'dpsnet_theme';
    var label = btn.querySelector('.tt-label');
    var media = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');

    function effectiveTheme() {
        var explicit = root.getAttribute('data-theme');
        if (explicit === 'light' || explicit === 'dark') return explicit;
        return (media && media.matches) ? 'dark' : 'light';
    }

    function reflect(theme) {
        var isDark = theme === 'dark';
        btn.classList.toggle('is-dark', isDark);
        btn.setAttribute('aria-pressed', String(isDark));
        btn.setAttribute('aria-label', isDark ? 'Switch to Day mode' : 'Switch to Night mode');
        if (label) label.textContent = isDark ? 'Night mode' : 'Day mode';
    }

    reflect(effectiveTheme());

    btn.addEventListener('click', function () {
        var next = effectiveTheme() === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        try { localStorage.setItem(STORAGE_KEY, next); } catch (e) {
            // Storage may be unavailable — the choice just won't
            // persist across page loads, still applies to this one.
        }
        reflect(next);
    });

    // If the person hasn't made an explicit choice on this device, keep
    // the switch in sync if the OS-level preference changes while the
    // page is open.
    if (media && media.addEventListener) {
        media.addEventListener('change', function () {
            var hasExplicitChoice;
            try { hasExplicitChoice = !!localStorage.getItem(STORAGE_KEY); } catch (e) { hasExplicitChoice = false; }
            if (!hasExplicitChoice) reflect(effectiveTheme());
        });
    }
})();
