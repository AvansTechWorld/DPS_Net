// Restores the person's explicitly-chosen theme (Day/Night) as early as
// possible, before the rest of the page paints. Loaded as a normal
// blocking <script> in <head> (not deferred/async) specifically so it
// runs before the body renders — otherwise every page load would flash
// the default theme for a moment before snapping to the saved one.
//
// If the person has never toggled the theme, this script does nothing:
// the CSS's own `@media (prefers-color-scheme: dark)` rule already
// matches the system preference on first paint, with no JS required and
// no flash to prevent.
//
// External file, not an inline <script>, because the CSP served by
// app/security.php is script-src 'self' with no 'unsafe-inline'.
(function () {
    try {
        var saved = localStorage.getItem('dpsnet_theme');
        if (saved === 'light' || saved === 'dark') {
            document.documentElement.setAttribute('data-theme', saved);
        }
    } catch (e) {
        // Storage may be unavailable (private browsing, disabled cookies).
        // The page just falls back to the system light/dark preference.
    }
})();
