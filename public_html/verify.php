<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$role = $_GET['role'] ?? '';
if (!in_array($role, ['citizen', 'analyst', 'partner'], true)) redirect('index.php');

$demo_identities = db_all('SELECT * FROM sevis_directory WHERE role = ? AND active = 1 ORDER BY national_id ASC', [$role]);
$label = role_label($role);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>SevisPass Verification — DPS Net</title>
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/tokens.css?v=11">
<link rel="stylesheet" href="assets/theme-light.css?v=11">
<link rel="stylesheet" href="assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="assets/style.css?v=11">
<script src="assets/theme-init.js"></script>
</head>
<body>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<div class="login-screen">
    <div class="login-card">
        <a class="back-link" href="index.php">&larr; Choose a different portal</a>
        <div class="wordmark">
            <span class="brand-mark">
                <img src="assets/logo.svg" width="28" height="28" alt="" aria-hidden="true">
            </span>
            <h1>SevisPass Verification</h1>
        </div>
        <div class="tagline">Papua New Guinea National Digital Identity &middot; Signing in as <strong><?= h($label) ?></strong></div>

        <div id="form-state" class="verify-panel is-active">
            <div id="error-holder" role="alert">
                <?php $flash = flash_get(); if ($flash): ?>
                    <div class="error-box"><?= h($flash['msg']) ?></div>
                <?php endif; ?>
            </div>
            <form id="verify-form" method="post" action="verify_action.php">
                <input type="hidden" name="role" value="<?= h($role) ?>">
                <?php csrf_field(); ?>
                <div class="field">
                    <label for="national_id">National ID Number</label>
                    <input type="text" name="national_id" id="national_id" class="mono" placeholder="PNG-ID-XXXX-XXX" autocomplete="off" maxlength="32" required>
                    <div class="helper">Tap a demo identity below to fill this in, then press Verify Identity.</div>
                </div>
                <?php if ($demo_identities): ?>
                <div class="demo-id-list">
                    <?php foreach ($demo_identities as $d): ?>
                        <button type="button" class="demo-id-chip" data-id="<?= h($d['national_id']) ?>">
                            <span class="chip-name"><?= h($d['full_name']) ?><?= $d['org'] ? ' — ' . h($d['org']) : '' ?></span>
                            <span class="chip-id"><?= h($d['national_id']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="verify-actions">
                    <button type="submit" class="btn btn-primary btn-lg btn-block" id="verify-btn">Verify Identity</button>
                </div>
            </form>
        </div>

        <div id="loading-state" class="verify-panel verify-state">
            <div class="spinner"></div><div>Verifying with SevisPass&hellip;</div>
        </div>

        <div id="success-state" class="verify-panel verify-state verify-success">
            <div class="check">&#10003;</div>
            <div><strong>Identity Verified</strong></div>
            <div class="verify-detail">
                <div class="row"><span>Name</span><span id="success-name" class="mono"></span></div>
                <div class="row"><span>National ID</span><span id="success-id" class="mono"></span></div>
                <div class="row"><span>Role</span><span id="success-role" class="mono"></span></div>
            </div>
            <div class="verify-redirect">Redirecting to your dashboard&hellip;</div>
        </div>
    </div>

    <div class="login-footer">
        <strong>DPS Net</strong> aggregates citizen reports for review. It does not make legal findings.<br>
        For emergencies, contact RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>.
    </div>
</div>
<script src="assets/verify.js"></script>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
