<?php if (!defined('DPS_NET')) { http_response_code(404); exit; }
$page_title = $page_title ?? (APP_NAME . ' — Data Protection Service Network');
$page_desc  = $page_desc  ?? 'DPS Net is Papua New Guinea’s shared platform for reporting scams, verifying them, and acting on them.';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($page_title) ?></title>
<meta name="description" content="<?= h($page_desc) ?>">
<link rel="icon" type="image/svg+xml" href="<?= h(base_path()) ?>assets/favicon.svg">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/tokens.css?v=11">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-light.css?v=11">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/style.css?v=11">
<script src="<?= h(base_path()) ?>assets/theme-init.js"></script>
</head>
<body>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<header class="site-nav">
  <div class="site-nav-inner">
    <a class="site-wordmark" href="<?= h(base_path()) ?>index.php">
      <span class="brand-mark"><img src="<?= h(base_path()) ?>assets/logo.svg" width="24" height="24" alt="" aria-hidden="true"></span>
      <span class="site-wordmark-text"><?= h(APP_NAME) ?></span>
    </a>
    <nav class="site-nav-links" aria-label="Site">
      <a href="<?= h(base_path()) ?>about.php">About</a>
      <a href="<?= h(base_path()) ?>how-it-works.php">How it works</a>
      <a href="<?= h(base_path()) ?>faq.php">FAQ</a>
      <a href="<?= h(base_path()) ?>contact.php">Contact</a>
    </nav>
    <div class="site-nav-cta">
      <a class="btn btn-default btn-sm" href="<?= h(base_path()) ?>lookup.php">Check a number</a>
      <a class="btn btn-primary btn-sm" href="<?= h(base_path()) ?>verify.php?role=citizen">Report a scam</a>
    </div>
  </div>
</header>
<main class="site-main">
  <div class="site-container">