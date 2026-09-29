// ---------------------------------------------------------
// Mobile navigation drawer (hamburger <-> sidebar)
// ---------------------------------------------------------
(function () {
    var sidebar = document.getElementById('app-sidebar');
    var hamburger = document.getElementById('hamburger-btn');
    var closeBtn = document.getElementById('sidebar-close');
    var scrim = document.getElementById('nav-scrim');
    var tabBarMore = document.getElementById('tab-bar-more');
    if (!sidebar || !hamburger) return;

    function openNav() {
        sidebar.classList.add('mobile-open');
        if (scrim) scrim.classList.add('visible');
        hamburger.setAttribute('aria-expanded', 'true');
        if (tabBarMore) tabBarMore.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }
    function closeNav() {
        sidebar.classList.remove('mobile-open');
        if (scrim) scrim.classList.remove('visible');
        hamburger.setAttribute('aria-expanded', 'false');
        if (tabBarMore) tabBarMore.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    hamburger.addEventListener('click', function () {
        if (sidebar.classList.contains('mobile-open')) closeNav(); else openNav();
    });
    if (closeBtn) closeBtn.addEventListener('click', closeNav);
    if (scrim) scrim.addEventListener('click', closeNav);
    // Same drawer, second trigger -- the bottom tab bar's "Menu" tab
    // is just another door into the sidebar that already exists, not
    // a second nav system to keep in sync.
    if (tabBarMore) tabBarMore.addEventListener('click', function () {
        if (sidebar.classList.contains('mobile-open')) closeNav(); else openNav();
    });

    // Tapping a nav link should close the drawer on the way to the next page
    sidebar.querySelectorAll('.nav a').forEach(function (a) {
        a.addEventListener('click', closeNav);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeNav();
    });

    // If the viewport is resized (or rotated) past the mobile breakpoint,
    // make sure the drawer state doesn't linger in a broken layout.
    window.addEventListener('resize', function () {
        if (window.innerWidth > 900) closeNav();
    });
})();

// ---------------------------------------------------------
// Generic UI helpers used across the dashboards
// ---------------------------------------------------------

function closeAllMenus() {
    document.querySelectorAll('.action-menu-list.open').forEach(function (el) {
        el.classList.remove('open');
    });
}

// Action menus render as position:fixed so they can never be clipped by
// a horizontally-scrolling table ancestor. Position is computed here,
// relative to the trigger button, and clamped to stay inside the
// viewport on narrow screens.
//
// `btn` is passed in directly by the delegated click handler below
// (the element the person actually clicked). We no longer look it up
// with a `[onclick*="..."]` selector, both because that was fragile
// (id substring matches) and because the page's CSP (script-src 'self',
// no 'unsafe-inline') doesn't allow inline onclick="" attributes at
// all — the browser silently drops them, which is what was making the
// Actions menu inert. Everything below is wired up via addEventListener
// instead, using data-* attributes on the markup.
function toggleMenu(id, btn) {
    var el = document.getElementById(id);
    if (!el) return;
    var isOpen = el.classList.contains('open');
    closeAllMenus();
    if (isOpen) return;

    btn = btn || document.querySelector('[data-menu-toggle="' + id + '"]');
    if (btn) {
        var rect = btn.getBoundingClientRect();
        var menuWidth = Math.max(el.offsetWidth, 168);
        var left = Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 12);
        left = Math.max(left, 12);
        var top = rect.bottom + 6;
        // If opening the menu below the button would overflow the bottom
        // of the viewport, flip it to open upward instead.
        var estHeight = el.scrollHeight || 140;
        if (top + estHeight > window.innerHeight - 12) {
            top = Math.max(rect.top - estHeight - 6, 12);
        }
        el.style.left = left + 'px';
        el.style.top = top + 'px';
    }
    el.classList.add('open');
}
window.addEventListener('scroll', closeAllMenus, true);
window.addEventListener('resize', closeAllMenus);

function toggleExpand(id) {
    var el = document.getElementById(id);
    if (el) el.classList.toggle('open');
}

function toggleEscalateForm(id) {
    document.querySelectorAll('.escalate-form').forEach(function (el) {
        if (el.id !== id) el.classList.remove('open');
    });
    var el = document.getElementById(id);
    if (el) el.classList.toggle('open');
}

// ---------------------------------------------------------
// Delegated event handling for the markup above.
//
// The CSP served by app/security.php is `script-src 'self'` with no
// `'unsafe-inline'`, so inline onclick="" / onsubmit="" attributes in
// the PHP views never run (browsers drop them without a visible error
// to the user — it just looks like the buttons do nothing). Rather
// than loosen the CSP, the views mark interactive elements with
// data-* attributes and everything is bound here instead:
//
//   data-menu-toggle="menu-ID"    -> toggleMenu('menu-ID', this)
//   data-expand-toggle="panel-ID" -> toggleExpand('panel-ID')
//   data-escalate-toggle="ID"     -> toggleEscalateForm('ID')
//   data-confirm="message"        -> confirm() gate before submit
//
// A single element can carry more than one of these (e.g. the triage
// "View & add note" link both closes its menu and opens its panel).
// ---------------------------------------------------------
document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-menu-toggle], [data-expand-toggle], [data-escalate-toggle]');

    if (trigger) {
        // Elements that are <a href="#"> only exist for no-JS
        // fallback/semantics; stop them from jumping the page.
        if (trigger.tagName === 'A') e.preventDefault();

        var menuId      = trigger.getAttribute('data-menu-toggle');
        var expandId     = trigger.getAttribute('data-expand-toggle');
        var escalateId   = trigger.getAttribute('data-escalate-toggle');

        if (menuId) toggleMenu(menuId, trigger);
        if (expandId) toggleExpand(expandId);
        if (escalateId) toggleEscalateForm(escalateId);
    }

    // Click-away-to-close for the action menus.
    if (!e.target.closest('.action-menu') && !e.target.closest('.action-menu-list')) {
        closeAllMenus();
    }
});

document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
    }
});

// ---------------------------------------------------------
// Draft autosave for the citizen "Submit Report" form.
// Purely client-side (localStorage) — simulates a local draft
// that survives reloads until the report is actually submitted.
// ---------------------------------------------------------
(function () {
    var form = document.getElementById('submit-report-form');
    if (!form) return;

    var DRAFT_KEY = 'scam_reporter_draft_v1';
    var fields = ['target', 'scam_type', 'description'];
    var banner = document.getElementById('draft-banner');
    var submitBtn = document.getElementById('submit-report-btn');

    function getDraft() {
        try { return JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); }
        catch (e) { return null; }
    }
    function saveDraft() {
        var data = {};
        fields.forEach(function (name) {
            var el = form.elements[name];
            if (el) data[name] = el.value;
        });
        var hasContent = fields.some(function (name) { return data[name]; });
        if (hasContent) {
            localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
        } else {
            localStorage.removeItem(DRAFT_KEY);
        }
    }
    function clearDraft() {
        localStorage.removeItem(DRAFT_KEY);
        if (banner) banner.style.display = 'none';
    }
    function checkSubmitEnabled() {
        if (!submitBtn) return;
        var allFilled = fields.every(function (name) {
            var el = form.elements[name];
            return el && el.value.trim().length > 0;
        });
        submitBtn.disabled = !allFilled;
    }

    // Restore an existing draft on load
    var existing = getDraft();
    if (existing && banner) {
        fields.forEach(function (name) {
            if (form.elements[name] && existing[name]) {
                form.elements[name].value = existing[name];
            }
        });
        banner.style.display = 'flex';
    }
    checkSubmitEnabled();

    fields.forEach(function (name) {
        var el = form.elements[name];
        if (!el) return;
        el.addEventListener('input', function () {
            saveDraft();
            checkSubmitEnabled();
            if (banner) banner.style.display = 'none';
        });
    });

    var discardLink = document.getElementById('discard-draft');
    if (discardLink) {
        discardLink.addEventListener('click', function (e) {
            e.preventDefault();
            fields.forEach(function (name) {
                if (form.elements[name]) form.elements[name].value = '';
            });
            clearDraft();
            checkSubmitEnabled();
        });
    }

    form.addEventListener('submit', function () {
        // Clear the local draft; the server now owns this report.
        localStorage.removeItem(DRAFT_KEY);
    });
})();

// ---------------------------------------------------------
// Live character counter on the report description.
// ---------------------------------------------------------
(function () {
    var desc = document.getElementById('f-desc');
    var out  = document.getElementById('desc-count');
    if (!desc || !out) return;
    function update() { out.textContent = desc.value.length; }
    desc.addEventListener('input', update);
    update();
})();

// ---------------------------------------------------------
// Double-submit guard, applied to every form on the page.
// On a slow connection a second tap on "Submit", "Save", or
// "Escalate" before the first request completes can create a
// duplicate report or race a status change. The form itself
// still submits normally the first time -- this only blocks a
// second submit of the *same* form instance, and never touches
// server-side validation or CSRF, which stay the real defence.
// ---------------------------------------------------------
(function () {
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            if (form.checkValidity && !form.checkValidity()) return; // let native validation surface first
            form.dataset.submitting = '1';
            var btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.dataset.dsgLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Submitting\u2026';
            }
        });
    });
})();
