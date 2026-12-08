<?php if (!defined('DPS_NET')) { http_response_code(404); exit; }
$page_title = $page_title ?? (APP_NAME . ' — Data Protection Service Network');
$page_desc  = $page_desc  ?? 'DPS Net is Papua New Guinea’s shared platform for reporting scams, verifying them, and acting on them.';
$active_page = $active_page ?? '';
$nav_items = [
    'home'    => ['label' => 'Home',            'href' => 'index.php'],
    'about'   => ['label' => 'About',           'href' => 'about.php'],
    'how'     => ['label' => 'How it works',    'href' => 'how-it-works.php'],
    'scams'   => ['label' => 'Scam register',  'href' => 'scams.php'],
    'trends'  => ['label' => 'Trends',         'href' => 'trends.php'],
    'faq'     => ['label' => 'FAQ',            'href' => 'faq.php'],
    'contact' => ['label' => 'Contact',        'href' => 'contact.php'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($page_title) ?></title>
<meta name="description" content="<?= h($page_desc) ?>">
<link rel="icon" type="image/svg+xml" href="<?= h(base_path()) ?>assets/favicon.svg">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/tokens.css?v=12">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-light.css?v=12">
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/theme-dark.css?v=12">
<?= client_theme_style() ?>
<link rel="stylesheet" href="<?= h(base_path()) ?>assets/style.css?v=12">
<script src="<?= h(base_path()) ?>assets/theme-init.js"></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-nav">
  <div class="site-nav-inner">
    <a class="site-wordmark" href="<?= h(base_path()) ?>index.php">
      <span class="brand-mark"><img src="<?= h(base_path()) ?>assets/logo.svg" width="28" height="28" alt="" aria-hidden="true"></span>
      <span class="site-wordmark-text"><?= h(APP_NAME) ?></span>
    </a>
    <nav class="site-nav-links" aria-label="Primary">
      <?php foreach ($nav_items as $key => $item): ?>
        <a href="<?= h(base_path()) . h($item['href']) ?>"<?= $active_page === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= h($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="site-nav-actions">
      <button type="button" class="theme-toggle theme-toggle-nav" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
        <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
        <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
        <span class="tt-label">Day mode</span>
      </button>
      <a class="btn btn-default btn-sm site-nav-check" href="<?= h(base_path()) ?>lookup.php">Check a number</a>
      <a class="btn btn-primary btn-sm" href="<?= h(base_path()) ?>verify.php?role=citizen">Report a scam</a>
    </div>
  </div>
</header>
<main class="site-main" id="main">
  <div class="site-container">