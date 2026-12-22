<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Orders Placeholder Route.
 *
 * Lightweight frontend placeholder so status cards and "View All Orders"
 * links from the Admin Overview page navigate cleanly with the active
 * filter reflected in the URL (?status=pending|in_progress|completed|cancelled).
 * No database calls, backend logic, or modifications to client /orders.php.
 */

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';

rg_send_security_headers(false);

$activeAdminNav = 'orders';
$adminPageTitle = 'Orders';
$adminProfile = rg_admin_profile_mock();

$allowedStatuses = [
    'all' => ['label' => 'All Orders', 'badge' => 'All'],
    'pending' => ['label' => 'Pending Orders', 'badge' => 'Pending'],
    'in_progress' => ['label' => 'In Progress Orders', 'badge' => 'In Progress'],
    'completed' => ['label' => 'Completed Orders', 'badge' => 'Completed'],
    'cancelled' => ['label' => 'Cancelled Orders', 'badge' => 'Cancelled'],
];

$requestedStatus = strtolower(trim((string) ($_GET['status'] ?? 'all')));
$activeStatus = array_key_exists($requestedStatus, $allowedStatuses) ? $requestedStatus : 'all';
$activeStatusMeta = $allowedStatuses[$activeStatus];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Orders | RG Boosting Admin</title>
  <meta name="description" content="RGBoosting Admin Orders placeholder page." />
  <meta name="theme-color" content="#070B14" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
  <link rel="stylesheet" href="/css/admin-dashboard.css" />

  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/admin-dashboard.js" defer></script>
</head>
<body class="dash-page adm-page">
  <a class="skip-link" href="#admin-orders-main">Skip to orders placeholder content</a>

  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <div class="adm-app" id="adm-app">
    <?php require RG_APP . '/views/admin/sidebar.php'; ?>

    <div class="adm-workspace">
      <?php require RG_APP . '/views/admin/topbar.php'; ?>

      <main id="admin-orders-main" class="adm-main">
        <div class="adm-content">
          <section class="adm-page-header" aria-labelledby="adm-orders-title">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">Admin Orders</span>
              <h1 class="adm-page-title" id="adm-orders-title"><?= rg_e($activeStatusMeta['label']) ?></h1>
              <p class="adm-page-subtitle">
                Placeholder navigation route ready for the full Admin Orders page implementation.
              </p>
            </div>

            <a href="/admin/index.php" class="btn btn-glass">
              <i data-lucide="arrow-left" aria-hidden="true"></i>
              <span>Back to Overview</span>
            </a>
          </section>

          <section class="adm-placeholder-card glass-panel" aria-label="Orders page status">
            <div class="adm-placeholder-icon" aria-hidden="true">
              <i data-lucide="shopping-bag"></i>
            </div>
            <h2 class="adm-placeholder-title">Admin Orders Management Coming Next</h2>
            <p class="adm-placeholder-desc">
              This route received the requested status filter from the Overview page without modifying any backend endpoints or the client Orders page.
            </p>

            <div class="adm-placeholder-filters" role="group" aria-label="Active status filter preview">
              <?php foreach ($allowedStatuses as $key => $meta): ?>
                <?php $href = $key === 'all' ? '/admin/orders.php' : '/admin/orders.php?status=' . $key; ?>
                <a
                  href="<?= rg_e($href) ?>"
                  class="adm-filter-chip<?= $key === $activeStatus ? ' is-active' : '' ?>"
                  <?= $key === $activeStatus ? 'aria-current="true"' : '' ?>
                >
                  <?= rg_e($meta['badge']) ?>
                </a>
              <?php endforeach; ?>
            </div>

            <p class="adm-placeholder-meta">
              Active filter parameter: <code><?= rg_e($activeStatus) ?></code>
            </p>
          </section>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
