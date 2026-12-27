<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];
$csrfToken = $ctx['csrfToken'];
$dashboard = rg_dashboard_mock_data($user);
$customer = $dashboard['customer'];
$balance = $dashboard['balance'];

$clientPayload = [
    'orders' => $dashboard['orders'],
    'notifications' => $dashboard['notifications'],
    'customerName' => $customer['displayName'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard | RG Boosting</title>
  <meta name="description" content="Client Dashboard Overview for RG Boosting — manage orders and track your boosting activities." />
  <meta name="theme-color" content="#070B14" />
  <?php require RG_APP . '/views/theme/head-init.php'; ?>
  <meta name="csrf-token" content="<?= rg_e($csrfToken) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
  <link rel="stylesheet" href="/css/theme.css" />

  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
    window.RG_DASHBOARD_DATA = <?= json_encode(
        $clientPayload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;
  </script>
  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/theme.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/dashboard.js" defer></script>
</head>
<body class="dash-page">
  <a class="skip-link" href="#dashboard-main">Skip to dashboard content</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Application Frame: Floating Glass Sidebar + Main Workspace -->
  <div class="dash-app" id="dash-app">
    <?php require RG_APP . '/views/dashboard/sidebar.php'; ?>

    <div class="dash-workspace">
      <?php require RG_APP . '/views/dashboard/navbar.php'; ?>

      <main id="dashboard-main" class="dash-main">
        <div class="dash-content">
          <!-- 1. Welcome Header -->
          <section class="dash-welcome glass-panel" aria-labelledby="dash-welcome-title">
            <div class="dash-welcome-copy">
              <span class="dash-welcome-eyebrow">Overview</span>
              <h1 class="dash-welcome-title" id="dash-welcome-title">
                Welcome back, <span class="text-gradient"><?= rg_e($customer['displayName']) ?></span>!
              </h1>
              <p class="dash-welcome-subtitle">
                Manage your orders and track your boosting activities.
              </p>
            </div>

            <div class="dash-welcome-actions">
              <!-- Compact Mobile Balance Chip (visible < 768px) -->
              <a
                href="/add-funds.php"
                class="dash-balance-chip dash-balance-chip-mobile"
                aria-label="Account balance <?= rg_e($balance['formatted']) ?>. Go to Add Funds."
              >
                <span class="dash-balance-icon" aria-hidden="true">
                  <i data-lucide="wallet"></i>
                </span>
                <span class="dash-balance-meta">
                  <span class="dash-balance-label">Balance</span>
                  <span class="dash-balance-amount"><?= rg_e($balance['formatted']) ?></span>
                </span>
              </a>

              <button
                type="button"
                class="btn btn-primary dash-cta-btn"
                id="create-new-order-btn"
                data-coming-soon="New Order page is coming soon."
              >
                <i data-lucide="plus-circle" aria-hidden="true"></i>
                <span>Create New Order</span>
              </button>
            </div>
          </section>

          <!-- 2. Four Statistics Cards -->
          <?php require RG_APP . '/views/dashboard/stats-cards.php'; ?>

          <!-- 3. Recent Orders -->
          <?php require RG_APP . '/views/dashboard/recent-orders.php'; ?>
        </div>
      </main>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/order-modal.php'; ?>
  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
