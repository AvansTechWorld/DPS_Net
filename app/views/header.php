<?php if (!defined('DPS_NET')) { http_response_code(404); exit; }
// §6e: read the density preference server-side, before any HTML is
// emitted, so it can go straight onto <html> below. CSS keyed off
// data-density then applies before first paint -- no flash of
// comfortable-then-compact while JS boots.
$initial_density = null;
if ((($u['role'] ?? null) === 'analyst')) {
    $initial_density = get_preference($u['national_id'], 'density', 'comfortable');
}
?>
<!doctype html>
<html lang="en"<?= $initial_density === 'compact' ? ' data-density="compact"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<title><?= h($page_title ?? APP_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= h(base_path()) ?>assets/favicon.svg">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/tokens.css?v=11">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-light.css?v=11">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/style.css?v=11">
<script src="<?= h(base_path()) ?>assets/theme-init.js"></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="mobile-topbar">
    <div class="wordmark">
        <span class="brand-mark">
            <img src="<?= h(base_path()) ?>assets/logo.svg" width="28" height="28" alt="" aria-hidden="true">
        </span>
        <h1>DPS Net</h1>
    </div>
    <button type="button" class="hamburger-btn" id="hamburger-btn" aria-label="Open menu" aria-expanded="false">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </button>
</div>
<div class="nav-scrim" id="nav-scrim"></div>

<div class="shell">
<nav class="sidebar" id="app-sidebar">
    <button type="button" class="sidebar-close" id="sidebar-close" aria-label="Close menu">&times;</button>
    <div class="wordmark">
        <span class="brand-mark">
            <img src="<?= h(base_path()) ?>assets/logo.svg" width="28" height="28" alt="" aria-hidden="true">
        </span>
        <h1>DPS Net</h1>
    </div>

    <div class="user-block">
        <span class="role-tag"><?= h($role_label ?? role_label($u['role'] ?? '')) ?></span>
        <div class="u-name"><?= h($u['name'] ?? '') ?></div>
        <div class="u-id"><?= h($u['national_id'] ?? '') ?></div>
        <div class="verified-dot"><span class="dot"></span> SevisPass Verified</div>
    </div>

    <div class="nav">
        <?php foreach ($nav_items as $item): ?>
            <a href="<?= h($item['url']) ?>"
               class="<?= $active_tab === $item['key'] ? 'active acc-' . h($accent ?? '') : '' ?>">
                <?= nav_icon($item['icon'] ?? null) ?><span><?= h($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-bottom">
        <?php if (($accent ?? '') === 'analyst'): ?>
        <div class="density-toggle" id="density-toggle" role="group" aria-label="Table density">
            <button type="button" data-density="comfortable" aria-pressed="true">Comfortable</button>
            <button type="button" data-density="compact" aria-pressed="false">Compact</button>
        </div>
        <?php endif; ?>
        <button type="button" class="theme-toggle" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
            <svg class="tt-icon-light" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <svg class="tt-icon-dark" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
            <span class="tt-label">Day mode</span>
        </button>
        <form action="<?= h(base_path()) ?>logout.php" method="post" class="signout-form">
            <?= csrf_field() ?>
            <button type="submit" class="signout">Sign out</button>
        </form>
    </div>
</nav>

<main class="main" id="main-content">
    <div class="main-inner">
        <?php $flash = flash_get(); if ($flash): $ftype = $flash['type'] ?? ''; ?>
            <div class="error-box <?= h($ftype) ?>" role="<?= $ftype === 'error' ? 'alert' : 'status' ?>" aria-live="<?= $ftype === 'error' ? 'assertive' : 'polite' ?>"><?= h($flash['msg']) ?></div>
        <?php endif; ?>
