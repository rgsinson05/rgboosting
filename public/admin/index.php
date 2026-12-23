<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Overview Page (Frontend UI/UX Only).
 *
 * No database connection, API endpoints, provider integrations, or auth logic.
 * All figures and orders are illustrative mock data for visual review.
 */

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'overview';
$adminPageTitle = 'Overview';
$adminProfile = rg_admin_profile_mock();
$overview = rg_admin_overview_mock_data();

$defaultRangeKey = $overview['defaultRange'];
$activeMetrics = $overview['metricsByRange'][$defaultRangeKey];
$dateFilters = $overview['dateFilters'];
$statCardsMeta = $overview['statCardsMeta'];
$orderMonitoringMeta = $overview['orderMonitoringMeta'];
$recentOrders = $overview['recentOrders'];

$clientPayload = [
    'defaultRange' => $defaultRangeKey,
    'dateFilters' => $dateFilters,
    'metricsByRange' => $overview['metricsByRange'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Overview | RG Boosting Admin</title>
  <meta name="description" content="RGBoosting Admin Dashboard Overview — platform metrics, order monitoring, and recent orders." />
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
  <link rel="stylesheet" href="/css/admin-notifications.css" />

  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
    window.RG_ADMIN_OVERVIEW_DATA = <?= json_encode(
        $clientPayload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;
    window.RG_ADMIN_NOTIFICATIONS_DATA = <?= json_encode(
        $rgAdminNotificationsPayload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;
  </script>
  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/admin-dashboard.js" defer></script>
  <script src="/js/admin-notifications-store.js" defer></script>
  <script src="/js/admin-notification-details.js" defer></script>
  <script src="/js/admin-notification-bell.js" defer></script>
</head>
<body class="dash-page adm-page">
  <a class="skip-link" href="#admin-main">Skip to admin overview content</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Admin Application Frame -->
  <div class="adm-app" id="adm-app">
    <?php require RG_APP . '/views/admin/sidebar.php'; ?>

    <div class="adm-workspace">
      <?php require RG_APP . '/views/admin/topbar.php'; ?>

      <main id="admin-main" class="adm-main">
        <div class="adm-content">
          <!-- 1. Overview Page Heading + Date Range Filter -->
          <section class="adm-page-header" aria-labelledby="adm-overview-title">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">Admin Overview</span>
              <h1 class="adm-page-title" id="adm-overview-title">Overview</h1>
              <p class="adm-page-subtitle" id="adm-range-subtitle">
                Showing activity for the past 30 days
              </p>
            </div>

            <!-- Date Range Filter Control -->
            <div class="adm-date-filter" id="adm-date-filter">
              <button
                type="button"
                class="adm-date-trigger"
                id="adm-date-trigger"
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="adm-date-menu"
              >
                <span class="adm-date-trigger-icon" aria-hidden="true">
                  <i data-lucide="calendar-range"></i>
                </span>
                <span class="adm-date-trigger-meta">
                  <span class="adm-date-trigger-label">Date Range</span>
                  <span class="adm-date-trigger-value" id="adm-date-active-label">
                    <?= rg_e($activeMetrics['rangeLabel']) ?>
                  </span>
                </span>
                <i data-lucide="chevron-down" class="adm-date-chevron" aria-hidden="true"></i>
              </button>

              <div
                class="adm-date-menu glass-panel"
                id="adm-date-menu"
                role="dialog"
                aria-label="Select date range"
                hidden
              >
                <div class="adm-date-menu-head">
                  <span class="adm-date-menu-title">Filter by Date</span>
                </div>

                <div class="adm-date-options" role="radiogroup" aria-label="Date range presets">
                  <?php foreach ($dateFilters as $filter): ?>
                    <?php $isSelected = $filter['key'] === $defaultRangeKey; ?>
                    <button
                      type="button"
                      class="adm-date-option<?= $isSelected ? ' is-active' : '' ?>"
                      role="radio"
                      aria-checked="<?= $isSelected ? 'true' : 'false' ?>"
                      data-date-range="<?= rg_e($filter['key']) ?>"
                    >
                      <span class="adm-date-option-label"><?= rg_e($filter['label']) ?></span>
                      <i data-lucide="check" class="adm-date-check" aria-hidden="true"></i>
                    </button>
                  <?php endforeach; ?>
                </div>

                <!-- Custom Range Picker Panel -->
                <div class="adm-custom-range" id="adm-custom-range" hidden>
                  <div class="adm-custom-range-grid">
                    <label class="adm-date-field" for="adm-custom-start">
                      <span>Start Date</span>
                      <input type="date" id="adm-custom-start" class="adm-date-input" value="2026-12-01" />
                    </label>
                    <label class="adm-date-field" for="adm-custom-end">
                      <span>End Date</span>
                      <input type="date" id="adm-custom-end" class="adm-date-input" value="2026-12-22" />
                    </label>
                  </div>
                  <p class="adm-custom-error" id="adm-custom-error" role="alert" hidden></p>
                  <div class="adm-custom-actions">
                    <button type="button" class="btn btn-glass adm-custom-btn" id="adm-custom-cancel">
                      Cancel
                    </button>
                    <button type="button" class="btn btn-primary adm-custom-btn" id="adm-custom-apply">
                      Apply Range
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 2. Four KPI Statistic Cards -->
          <section class="adm-section" aria-label="Key platform metrics">
            <div class="adm-kpi-grid">
              <?php foreach ($statCardsMeta as $card): ?>
                <?php $metric = $activeMetrics['stats'][$card['key']]; ?>
                <article
                  class="adm-kpi-card glass-panel"
                  data-kpi-card="<?= rg_e($card['key']) ?>"
                  data-kpi-tone="<?= rg_e($card['tone']) ?>"
                >
                  <div class="adm-kpi-top">
                    <span class="adm-kpi-title"><?= rg_e($card['label']) ?></span>
                    <span class="stat-icon adm-icon-<?= rg_e($card['tone']) ?>" aria-hidden="true">
                      <i data-lucide="<?= rg_e($card['icon']) ?>"></i>
                    </span>
                  </div>

                  <div class="adm-kpi-value" data-kpi-value="<?= rg_e($card['key']) ?>">
                    <?= rg_e($metric['value']) ?>
                  </div>

                  <div class="adm-kpi-foot">
                    <span
                      class="adm-kpi-delta is-<?= rg_e($metric['trend']) ?>"
                      data-kpi-delta="<?= rg_e($card['key']) ?>"
                    >
                      <?= rg_e($metric['delta']) ?>
                    </span>
                    <span class="adm-kpi-note" data-kpi-note="<?= rg_e($card['key']) ?>">
                      <?= rg_e($metric['note']) ?>
                    </span>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- 3. Dedicated Order Monitoring Section -->
          <section class="adm-section adm-monitoring" aria-labelledby="adm-monitoring-title">
            <div class="adm-section-head">
              <div>
                <h2 class="adm-section-title" id="adm-monitoring-title">Order Monitoring</h2>
                <p class="adm-section-subtitle">
                  Select a status card to view matching orders on the Orders page.
                </p>
              </div>
              <span class="adm-period-pill" id="adm-monitoring-period">
                <?= rg_e($activeMetrics['rangeLabel']) ?>
              </span>
            </div>

            <div class="adm-status-grid">
              <?php foreach ($orderMonitoringMeta as $statusCard): ?>
                <?php $count = (int) $activeMetrics['orderMonitoring'][$statusCard['key']]; ?>
                <a
                  href="<?= rg_e($statusCard['href']) ?>"
                  class="adm-status-card glass-panel"
                  data-status-tone="<?= rg_e($statusCard['tone']) ?>"
                  aria-label="<?= rg_e($statusCard['label']) ?> orders: <?= rg_e(number_format($count)) ?>. View filtered orders."
                >
                  <div class="adm-status-card-top">
                    <span class="adm-status-pill-icon adm-status-icon-<?= rg_e($statusCard['tone']) ?>" aria-hidden="true">
                      <i data-lucide="<?= rg_e($statusCard['icon']) ?>"></i>
                    </span>
                    <span class="adm-status-arrow" aria-hidden="true">
                      <i data-lucide="arrow-up-right"></i>
                    </span>
                  </div>

                  <div class="adm-status-card-body">
                    <span class="adm-status-name"><?= rg_e($statusCard['label']) ?></span>
                    <span
                      class="adm-status-count"
                      data-monitor-count="<?= rg_e($statusCard['key']) ?>"
                    >
                      <?= rg_e(number_format($count)) ?>
                    </span>
                  </div>

                  <span class="adm-status-desc"><?= rg_e($statusCard['description']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- 4. Recent Orders (Strictly Read-Only, Latest 5) -->
          <section class="adm-recent-orders glass-panel" aria-labelledby="adm-recent-orders-title">
            <div class="adm-recent-head">
              <div>
                <div class="adm-recent-title-row">
                  <h2 class="adm-section-title" id="adm-recent-orders-title">Recent Orders</h2>
                  <span class="orders-count-pill">Latest 5</span>
                </div>
                <p class="adm-section-subtitle">
                  Read-only snapshot of the most recent customer orders.
                </p>
              </div>

              <a href="/admin/orders.php" class="btn btn-glass adm-view-all-link">
                <span>View All Orders</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
              </a>
            </div>

            <!-- Desktop & Tablet Table -->
            <div class="adm-table-wrap">
              <table class="adm-table">
                <thead>
                  <tr>
                    <th scope="col">Order ID</th>
                    <th scope="col">Customer Username</th>
                    <th scope="col">Service Name</th>
                    <th scope="col" class="adm-col-amount">Amount</th>
                    <th scope="col">Status</th>
                    <th scope="col">Order Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentOrders as $order): ?>
                    <tr>
                      <td class="adm-cell-id">
                        <span class="order-id-badge"><?= rg_e($order['id']) ?></span>
                      </td>
                      <td class="adm-cell-user">@<?= rg_e($order['username']) ?></td>
                      <td class="adm-cell-service"><?= rg_e($order['service']) ?></td>
                      <td class="adm-cell-amount"><?= rg_e($order['amount']) ?></td>
                      <td class="adm-cell-status">
                        <span class="adm-status-badge adm-status-<?= rg_e($order['status']) ?>">
                          <span class="adm-status-dot" aria-hidden="true"></span>
                          <?= rg_e($order['statusLabel']) ?>
                        </span>
                      </td>
                      <td class="adm-cell-date"><?= rg_e($order['date']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Mobile Stacked Read-Only List (< 768px) -->
            <div class="adm-mobile-orders" aria-label="Recent orders list">
              <?php foreach ($recentOrders as $order): ?>
                <article class="adm-mobile-order-card">
                  <div class="adm-moc-top">
                    <span class="order-id-badge"><?= rg_e($order['id']) ?></span>
                    <span class="adm-status-badge adm-status-<?= rg_e($order['status']) ?>">
                      <span class="adm-status-dot" aria-hidden="true"></span>
                      <?= rg_e($order['statusLabel']) ?>
                    </span>
                  </div>
                  <p class="adm-moc-service"><?= rg_e($order['service']) ?></p>
                  <div class="adm-moc-meta">
                    <span class="adm-moc-user">@<?= rg_e($order['username']) ?></span>
                    <span class="adm-moc-amount"><?= rg_e($order['amount']) ?></span>
                  </div>
                  <span class="adm-moc-date"><?= rg_e($order['date']) ?></span>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>
  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>
</body>
</html>
