// SevisPass verification screen. Kept in an external file so the
// Content-Security-Policy can forbid inline script entirely.
(function () {
    var form = document.getElementById('verify-form');
    if (!form) return;

    // The three screens (form / loading / success) are mutually exclusive.
    // showPanel() is the only thing allowed to touch their visibility, so
    // there's exactly one place that can ever mark more than one active
    // at once — instead of each async branch setting display styles by
    // hand and risking two panels being left visible together.
    var panels = document.querySelectorAll('.verify-panel');
    function showPanel(id) {
        panels.forEach(function (el) {
            el.classList.toggle('is-active', el.id === id);
        });
    }

    document.querySelectorAll('.demo-id-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var input = document.getElementById('national_id');
            input.value = chip.getAttribute('data-id');
            // Fill the credential without focusing the field, so tapping
            // a chip on a phone does not pop the on-screen keyboard.
        });
    });

    var verifyBtn = document.getElementById('verify-btn');
    var submitting = false;

    form.addEventListener('submit', function (e) {
        var idVal = document.getElementById('national_id').value.trim();
        var errorHolder = document.getElementById('error-holder');
        errorHolder.innerHTML = '';

        if (!idVal) {
            e.preventDefault();
            errorHolder.innerHTML = '<div class="error-box">Please enter a National ID number to continue.</div>';
            return;
        }

        // A second Enter/click before the first request resolves would
        // fire this handler again and race two fetches against the same
        // panels; guard against that explicitly rather than relying on
        // the form being visually hidden fast enough.
        if (submitting) { e.preventDefault(); return; }
        submitting = true;
        if (verifyBtn) verifyBtn.disabled = true;

        // Enhance the plain form post into a fetch so the verification
        // animation can run. If anything fails, the form still submits
        // normally on the next attempt.
        e.preventDefault();
        showPanel('loading-state');

        var body = new URLSearchParams(new FormData(form));

        fetch('verify_action.php', {
            method: 'POST',
            body: body,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            setTimeout(function () {
                if (data.ok) {
                    document.getElementById('success-name').textContent = data.name;
                    document.getElementById('success-id').textContent = data.national_id;
                    document.getElementById('success-role').textContent = data.role_label;
                    showPanel('success-state');
                    setTimeout(function () { window.location.href = data.redirect; }, 1000);
                    // Left disabled/submitting: the page is navigating away.
                } else {
                    submitting = false;
                    if (verifyBtn) verifyBtn.disabled = false;
                    showPanel('form-state');
                    errorHolder.textContent = '';
                    var box = document.createElement('div');
                    box.className = 'error-box';
                    box.textContent = data.error || 'Verification failed.';
                    errorHolder.appendChild(box);
                }
            }, 800);
        })
        .catch(function () {
            submitting = false;
            if (verifyBtn) verifyBtn.disabled = false;
            showPanel('form-state');
            var box = document.createElement('div');
            box.className = 'error-box';
            box.textContent = 'Something went wrong verifying your identity. Please try again.';
            errorHolder.appendChild(box);
        });
    });
})();
