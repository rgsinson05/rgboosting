<?php

declare(strict_types=1);

/**
 * RG Boosting — Shared theme-aware client error & maintenance page renderer.
 * Expects $errorConfig = ['code', 'badge', 'title', 'description', 'showHome', 'showBack'].
 */

require_once dirname(__DIR__, 2) . '/env.php';
require_once dirname(__DIR__, 2) . '/helpers.php';

$cfg = $errorConfig ?? [];
$httpCode = isset($cfg['status']) && is_int($cfg['status']) ? $cfg['status'] : 404;
$badge = isset($cfg['badge']) && is_string($cfg['badge']) ? $cfg['badge'] : 'Error ' . $httpCode;
$title = isset($cfg['title']) && is_string($cfg['title']) ? $cfg['title'] : 'Page Not Found';
$description = isset($cfg['description']) && is_string($cfg['description'])
    ? $cfg['description']
    : 'The page you are looking for could not be found.';
$showHome = !array_key_exists('showHome', $cfg) || (bool) $cfg['showHome'];
$showDashboard = !empty($cfg['showDashboard']);

if (!headers_sent()) {
    http_response_code($httpCode);
    rg_send_security_headers(false);
    header('Content-Type: text/html; charset=utf-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= rg_e($title) ?> | RG Boosting</title>
  <meta name="theme-color" content="#070A12" />
  <?php require __DIR__ . '/../theme/head-init.php'; ?>
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/style.css" />
  <link rel="stylesheet" href="/css/theme.css" />
  <script src="/js/theme.js" defer></script>
</head>
<body class="rg-error-page">
  <header class="site-header">
    <nav class="navbar container" aria-label="Error page header">
      <a href="/index.php" class="brand-logo" aria-label="RG Boosting Home">
        <span class="brand-logo-rg">RG</span>
        <span class="brand-logo-text">BOOSTING</span>
      </a>
      <?php
        $themeToggleId = 'error-theme-toggle';
        $themeToggleClass = 'rg-tooltip-end';
        require __DIR__ . '/../theme/toggle.php';
      ?>
    </nav>
  </header>

  <main class="rg-error-main" id="main-content">
    <section class="glass-card rg-error-card" aria-labelledby="error-title">
      <span class="rg-error-code"><?= rg_e($badge) ?></span>
      <h1 class="rg-error-title" id="error-title"><?= rg_e($title) ?></h1>
      <p class="rg-error-desc"><?= rg_e($description) ?></p>
      <div class="rg-error-actions">
        <?php if ($showHome): ?>
          <a href="/index.php" class="btn btn-primary">Go to Home</a>
        <?php endif; ?>
        <?php if ($showDashboard): ?>
          <a href="/dashboard.php" class="btn btn-glass">Client Dashboard</a>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-bottom">
        <p class="footer-copyright">&copy; 2026 RG Boosting. All rights reserved.</p>
      </div>
    </div>
  </footer>
</body>
</html>
