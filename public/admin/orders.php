<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Orders Management (Frontend UI/UX Only).
 *
 * Complete interactive interface for managing customer orders, inspecting
 * order timelines and synchronization details, simulating individual and
 * multi-provider bulk status checks, and reviewing permanent sync history.
 *
 * No database queries, backend endpoints, provider API calls, or auth logic.
 * Ready to connect to PHP/MySQL and provider integrations in a later phase.
 */

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/orders-mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'orders';
$adminPageTitle = 'Orders Management';
$adminProfile = rg_admin_profile_mock();
$mockData = rg_admin_orders_mock_data();

// Map URL query parameters cleanly (supports Overview links like ?status=in_progress / ?status=cancelled)
$statusAliases = [
    'all' => 'all',
    'pending' => 'pending',
    'processing' => 'processing',
    'in_progress' => 'processing',
    'completed' => 'completed',
    'partial' => 'partial',
    'canceled' => 'canceled',
    'cancelled' => 'canceled',
];
$requestedStatus = strtolower(trim((string) ($_GET['status'] ?? 'all')));
$initialStatus = $statusAliases[$requestedStatus] ?? 'all';

$requestedView = strtolower(trim((string) ($_GET['view'] ?? 'orders')));
$initialView = in_array($requestedView, ['orders', 'sync-history'], true) ? $requestedView : 'orders';

$uniqueServices = [];
foreach ($mockData['orders'] as $order) {
    $svc = (string) ($order['service'] ?? '');
    if ($svc !== '' && !in_array($svc, $uniqueServices, true)) {
        $uniqueServices[] = $svc;
    }
}
sort($uniqueServices);

$clientPayload = [
    'initialView' => $initialView,
    'initialStatus' => $initialStatus,
    'providers' => $mockData['providers'],
    'services' => $uniqueServices,
    'orders' => $mockData['orders'],
    'syncHistory' => $mockData['syncHistory'],
];

$orderStatusTabs = [
    ['key' => 'all', 'label' => 'All Orders'],
    ['key' => 'pending', 'label' => 'Pending'],
    ['key' => 'processing', 'label' => 'Processing'],
    ['key' => 'completed', 'label' => 'Completed'],
    ['key' => 'partial', 'label' => 'Partial'],
    ['key' => 'canceled', 'label' => 'Canceled'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Orders Management | RG Boosting Admin</title>
  <meta name="description" content="RGBoosting Admin Orders Management — monitor orders, sync provider statuses, and review permanent synchronization history." />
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
  <link rel="stylesheet" href="/css/admin-orders.css" />
  <link rel="stylesheet" href="/css/admin-notifications.css" />

  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
    window.RG_ADMIN_ORDERS_DATA = <?= json_encode(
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
  <script src="/js/admin-orders-sync.js" defer></script>
  <script src="/js/admin-orders.js" defer></script>
</head>
<body class="dash-page adm-page ao-page">
  <a class="skip-link" href="#admin-orders-main">Skip to orders management content</a>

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

      <main id="admin-orders-main" class="adm-main">
        <div class="adm-content ao-content">
          <!-- 1. Page Header + Primary Section Switcher -->
          <section class="adm-page-header ao-page-header" aria-labelledby="ao-page-title">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">Admin Orders</span>
              <h1 class="adm-page-title" id="ao-page-title">Orders Management</h1>
              <p class="adm-page-subtitle">
                Monitor customer orders, verify provider synchronization status, and audit permanent bulk sync sessions.
              </p>
            </div>

            <!-- Orders / Sync History Switcher -->
            <div class="ao-view-switcher" role="tablist" aria-label="Orders Management sections">
              <button
                type="button"
                class="ao-view-tab<?= $initialView === 'orders' ? ' is-active' : '' ?>"
                id="ao-view-tab-orders"
                role="tab"
                aria-selected="<?= $initialView === 'orders' ? 'true' : 'false' ?>"
                aria-controls="ao-section-orders"
                data-ao-view="orders"
              >
                <i data-lucide="shopping-bag" aria-hidden="true"></i>
                <span>Orders</span>
                <span class="ao-view-count" id="ao-view-orders-count"><?= rg_e((string) count($mockData['orders'])) ?></span>
              </button>

              <button
                type="button"
                class="ao-view-tab<?= $initialView === 'sync-history' ? ' is-active' : '' ?>"
                id="ao-view-tab-history"
                role="tab"
                aria-selected="<?= $initialView === 'sync-history' ? 'true' : 'false' ?>"
                aria-controls="ao-section-history"
                data-ao-view="sync-history"
              >
                <i data-lucide="history" aria-hidden="true"></i>
                <span>Sync History</span>
                <span class="ao-view-count" id="ao-view-history-count"><?= rg_e((string) count($mockData['syncHistory'])) ?></span>
              </button>
            </div>
          </section>

          <!-- ============================================================
               SECTION A: ORDERS MANAGEMENT
               ============================================================ -->
          <section
            class="ao-panel glass-panel"
            id="ao-section-orders"
            role="tabpanel"
            aria-labelledby="ao-view-tab-orders"
            <?= $initialView !== 'orders' ? 'hidden' : '' ?>
          >
            <!-- Compact Legend Distinguishing Order Status vs Sync Status -->
            <div class="ao-panel-top">
              <div class="ao-panel-heading">
                <h2 class="adm-section-title">Customer Orders</h2>
                <p class="adm-section-subtitle">
                  Order Status reflects customer progress; Sync Status reflects provider communication independently.
                </p>
              </div>
              <span class="ao-simulation-pill" title="Synchronization actions are simulated with mock data">
                <i data-lucide="flask-conical" aria-hidden="true"></i>
                <span>Simulated Sync Mode</span>
              </span>
            </div>

            <!-- Order Status Tabs -->
            <div class="ao-tabs-scroll">
              <div class="ao-status-tabs" role="tablist" aria-label="Filter orders by order status">
                <?php foreach ($orderStatusTabs as $tab): ?>
                  <?php $isActiveTab = $tab['key'] === $initialStatus; ?>
                  <button
                    type="button"
                    class="ao-status-tab<?= $isActiveTab ? ' is-active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $isActiveTab ? 'true' : 'false' ?>"
                    data-ao-status-tab="<?= rg_e($tab['key']) ?>"
                  >
                    <span><?= rg_e($tab['label']) ?></span>
                    <span class="ao-tab-count" data-ao-status-count="<?= rg_e($tab['key']) ?>">0</span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Search & Filters Toolbar -->
            <div class="ao-toolbar">
              <div class="ao-search-box">
                <i data-lucide="search" class="ao-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="ao-order-search">Search by Order ID, username, or Provider Order ID</label>
                <input
                  type="search"
                  id="ao-order-search"
                  class="ao-input ao-search-input"
                  placeholder="Search Order ID, username, or provider order ID..."
                  autocomplete="off"
                />
                <button
                  type="button"
                  id="ao-order-search-clear"
                  class="ao-search-clear"
                  aria-label="Clear search"
                  hidden
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>

              <div class="ao-toolbar-actions">
                <button
                  type="button"
                  class="btn btn-glass ao-filter-toggle-btn"
                  id="ao-filter-toggle-btn"
                  aria-expanded="false"
                  aria-controls="ao-filters-panel"
                >
                  <i data-lucide="sliders-horizontal" aria-hidden="true"></i>
                  <span>Filters</span>
                  <span class="ao-active-filter-badge" id="ao-active-filter-badge" hidden>0</span>
                </button>

                <button
                  type="button"
                  class="btn btn-glass ao-clear-filters-btn"
                  id="ao-orders-clear-filters"
                  hidden
                >
                  <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                  <span>Clear Filters</span>
                </button>
              </div>
            </div>

            <!-- Collapsible Advanced Filters Panel -->
            <div class="ao-filters-panel" id="ao-filters-panel" hidden>
              <div class="ao-filters-grid">
                <label class="ao-field" for="ao-filter-provider">
                  <span>Provider</span>
                  <select id="ao-filter-provider" class="ao-input ao-select">
                    <option value="">All Providers</option>
                    <?php foreach ($mockData['providers'] as $prov): ?>
                      <option value="<?= rg_e($prov['key']) ?>"><?= rg_e($prov['label']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>

                <label class="ao-field" for="ao-filter-service">
                  <span>Service</span>
                  <select id="ao-filter-service" class="ao-input ao-select">
                    <option value="">All Services</option>
                    <?php foreach ($uniqueServices as $svc): ?>
                      <option value="<?= rg_e($svc) ?>"><?= rg_e($svc) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>

                <label class="ao-field" for="ao-filter-date-from">
                  <span>Date From</span>
                  <input type="date" id="ao-filter-date-from" class="ao-input ao-date-input" />
                </label>

                <label class="ao-field" for="ao-filter-date-to">
                  <span>Date To</span>
                  <input type="date" id="ao-filter-date-to" class="ao-input ao-date-input" />
                </label>

                <div class="ao-field">
                  <span id="ao-amount-range-label">Amount Range (₱)</span>
                  <div class="ao-range-pair" role="group" aria-labelledby="ao-amount-range-label">
                    <input
                      type="number"
                      id="ao-filter-amount-min"
                      class="ao-input"
                      placeholder="Min"
                      min="0"
                      step="1"
                      aria-label="Minimum amount"
                    />
                    <span class="ao-range-sep" aria-hidden="true">–</span>
                    <input
                      type="number"
                      id="ao-filter-amount-max"
                      class="ao-input"
                      placeholder="Max"
                      min="0"
                      step="1"
                      aria-label="Maximum amount"
                    />
                  </div>
                </div>

                <div class="ao-field">
                  <span id="ao-qty-range-label">Quantity Range</span>
                  <div class="ao-range-pair" role="group" aria-labelledby="ao-qty-range-label">
                    <input
                      type="number"
                      id="ao-filter-qty-min"
                      class="ao-input"
                      placeholder="Min"
                      min="0"
                      step="1"
                      aria-label="Minimum quantity"
                    />
                    <span class="ao-range-sep" aria-hidden="true">–</span>
                    <input
                      type="number"
                      id="ao-filter-qty-max"
                      class="ao-input"
                      placeholder="Max"
                      min="0"
                      step="1"
                      aria-label="Maximum quantity"
                    />
                  </div>
                </div>
              </div>
            </div>

            <!-- Active Filter Chips Strip -->
            <div class="ao-active-chips" id="ao-orders-active-chips" hidden aria-label="Active filters"></div>

            <!-- Bulk Selection Toolbar (Appears only when 1+ orders selected) -->
            <div class="ao-bulk-bar" id="ao-bulk-bar" hidden role="region" aria-label="Bulk synchronization actions">
              <div class="ao-bulk-info">
                <span class="ao-bulk-count-pill">
                  <span id="ao-bulk-selected-count">0</span> selected
                </span>
                <span class="ao-bulk-hint" id="ao-bulk-provider-hint">
                  Selection persists across pages.
                </span>
              </div>

              <div class="ao-bulk-actions">
                <button
                  type="button"
                  class="btn btn-glass ao-bulk-clear-btn"
                  id="ao-bulk-clear-btn"
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                  <span>Clear Selection</span>
                </button>

                <button
                  type="button"
                  class="btn btn-primary ao-bulk-sync-btn"
                  id="ao-bulk-sync-btn"
                >
                  <i data-lucide="refresh-cw" aria-hidden="true"></i>
                  <span>Sync Selected Orders</span>
                </button>
              </div>
            </div>

            <!-- Orders Summary Row (for Mobile Select All + Current Sort Indicator) -->
            <div class="ao-mobile-select-row" id="ao-mobile-select-row">
              <label class="ao-checkbox-wrap" for="ao-select-all-mobile">
                <input type="checkbox" id="ao-select-all-mobile" class="ao-checkbox" />
                <span class="ao-checkbox-ui" aria-hidden="true"></span>
                <span class="ao-mobile-select-label">Select all on page</span>
              </label>

              <label class="ao-mobile-sort" for="ao-mobile-sort-select">
                <span class="sr-only">Sort orders</span>
                <select id="ao-mobile-sort-select" class="ao-input ao-select ao-select-sm">
                  <option value="date:desc">Date: Newest First</option>
                  <option value="date:asc">Date: Oldest First</option>
                  <option value="id:desc">Order ID: High–Low</option>
                  <option value="id:asc">Order ID: Low–High</option>
                  <option value="username:asc">Username: A–Z</option>
                  <option value="service:asc">Service: A–Z</option>
                  <option value="provider:asc">Provider: A–Z</option>
                  <option value="quantity:desc">Quantity: High–Low</option>
                  <option value="amount:desc">Amount: High–Low</option>
                  <option value="status:asc">Status: A–Z</option>
                </select>
              </label>
            </div>

            <!-- Desktop & Tablet Table (>= 768px, horizontal scroll when needed) -->
            <div class="ao-table-wrap" id="ao-orders-table-wrap">
              <table class="ao-table" id="ao-orders-table">
                <thead>
                  <tr>
                    <th scope="col" class="ao-col-check">
                      <label class="ao-checkbox-wrap" for="ao-select-all-page">
                        <input
                          type="checkbox"
                          id="ao-select-all-page"
                          class="ao-checkbox"
                          aria-label="Select all orders on current page"
                        />
                        <span class="ao-checkbox-ui" aria-hidden="true"></span>
                      </label>
                    </th>
                    <th scope="col" data-ao-sort="id" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>Order ID</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" data-ao-sort="username" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>User</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" data-ao-sort="service" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>Service</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" data-ao-sort="provider" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>Provider</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" class="ao-col-num" data-ao-sort="quantity" aria-sort="none">
                      <button type="button" class="ao-sort-btn ao-sort-btn-num">
                        <span>Quantity</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" class="ao-col-num" data-ao-sort="amount" aria-sort="none">
                      <button type="button" class="ao-sort-btn ao-sort-btn-num">
                        <span>Amount</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" data-ao-sort="status" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>Status</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col">Sync Status</th>
                    <th scope="col" data-ao-sort="date" aria-sort="descending">
                      <button type="button" class="ao-sort-btn is-active is-desc">
                        <span>Date</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" class="ao-col-actions">Actions</th>
                  </tr>
                </thead>
                <tbody id="ao-orders-tbody">
                  <!-- Populated dynamically by /js/admin-orders.js -->
                </tbody>
              </table>
            </div>

            <!-- Mobile Stacked Cards (< 768px) -->
            <div class="ao-mobile-cards" id="ao-orders-cards" aria-label="Orders list">
              <!-- Populated dynamically by /js/admin-orders.js -->
            </div>

            <!-- Empty State -->
            <div class="ao-empty-state" id="ao-orders-empty" hidden aria-live="polite">
              <div class="ao-empty-icon" aria-hidden="true">
                <i data-lucide="search-x"></i>
              </div>
              <h3 class="ao-empty-title">No matching orders found</h3>
              <p class="ao-empty-desc">
                Adjust your search keywords, status tab, or active filters to see matching orders.
              </p>
              <button type="button" class="btn btn-glass" id="ao-orders-empty-reset">
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                <span>Reset Filters</span>
              </button>
            </div>

            <!-- Pagination Controls -->
            <nav class="ao-pagination" id="ao-orders-pagination" aria-label="Orders pagination">
              <div class="ao-page-meta">
                <span class="ao-range-text" id="ao-orders-range-text">Showing 0–0 of 0 orders</span>
                <label class="ao-per-page" for="ao-orders-per-page">
                  <span>Rows per page</span>
                  <select id="ao-orders-per-page" class="ao-input ao-select ao-select-sm">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                  </select>
                </label>
              </div>

              <div class="ao-page-controls">
                <span class="ao-page-indicator" id="ao-orders-page-indicator">Page 1 of 1</span>
                <button type="button" class="ao-page-btn" id="ao-orders-prev-btn" aria-label="Previous page">
                  <i data-lucide="chevron-left" aria-hidden="true"></i>
                  <span>Previous</span>
                </button>
                <div class="ao-page-numbers" id="ao-orders-page-numbers" role="group" aria-label="Page numbers"></div>
                <button type="button" class="ao-page-btn" id="ao-orders-next-btn" aria-label="Next page">
                  <span>Next</span>
                  <i data-lucide="chevron-right" aria-hidden="true"></i>
                </button>
              </div>
            </nav>
          </section>

          <!-- ============================================================
               SECTION B: DEDICATED SYNC HISTORY (PERMANENT RECORDS)
               ============================================================ -->
          <section
            class="ao-panel glass-panel"
            id="ao-section-history"
            role="tabpanel"
            aria-labelledby="ao-view-tab-history"
            <?= $initialView !== 'sync-history' ? 'hidden' : '' ?>
          >
            <div class="ao-panel-top">
              <div class="ao-panel-heading">
                <h2 class="adm-section-title">Sync History</h2>
                <p class="adm-section-subtitle">
                  Permanent audit log of previous bulk synchronization sessions across providers.
                </p>
              </div>
              <span class="ao-permanent-pill" title="Sync History records are retained permanently and cannot be deleted">
                <i data-lucide="lock" aria-hidden="true"></i>
                <span>Permanent Archive</span>
              </span>
            </div>

            <!-- Sync History Search & Filters -->
            <div class="ao-history-filters">
              <div class="ao-search-box ao-history-search">
                <i data-lucide="search" class="ao-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="ao-history-search">Search by Session ID</label>
                <input
                  type="search"
                  id="ao-history-search"
                  class="ao-input ao-search-input"
                  placeholder="Search Session ID (e.g. SYNC-20261222)..."
                  autocomplete="off"
                />
                <button
                  type="button"
                  id="ao-history-search-clear"
                  class="ao-search-clear"
                  aria-label="Clear session search"
                  hidden
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>

              <label class="ao-field ao-inline-field" for="ao-history-provider">
                <span class="sr-only">Filter by provider</span>
                <select id="ao-history-provider" class="ao-input ao-select">
                  <option value="">All Providers</option>
                  <?php foreach ($mockData['providers'] as $prov): ?>
                    <option value="<?= rg_e($prov['key']) ?>"><?= rg_e($prov['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>

              <label class="ao-field ao-inline-field" for="ao-history-result">
                <span class="sr-only">Filter by result</span>
                <select id="ao-history-result" class="ao-input ao-select">
                  <option value="">All Results</option>
                  <option value="completed">Completed</option>
                  <option value="partially_failed">Partially Failed</option>
                  <option value="failed">Failed</option>
                </select>
              </label>

              <label class="ao-field ao-inline-field" for="ao-history-date-from">
                <span class="sr-only">Date from</span>
                <input type="date" id="ao-history-date-from" class="ao-input ao-date-input" aria-label="Session date from" />
              </label>

              <label class="ao-field ao-inline-field" for="ao-history-date-to">
                <span class="sr-only">Date to</span>
                <input type="date" id="ao-history-date-to" class="ao-input ao-date-input" aria-label="Session date to" />
              </label>

              <button
                type="button"
                class="btn btn-glass ao-clear-filters-btn"
                id="ao-history-clear-filters"
                hidden
              >
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                <span>Clear</span>
              </button>
            </div>

            <!-- Mobile Sort Control for Sync History -->
            <div class="ao-mobile-select-row ao-history-mobile-sort">
              <span class="ao-mobile-sort-label">Sort sessions</span>
              <label for="ao-history-mobile-sort-select">
                <span class="sr-only">Sort sync history sessions</span>
                <select id="ao-history-mobile-sort-select" class="ao-input ao-select ao-select-sm">
                  <option value="date:desc">Date: Newest First</option>
                  <option value="date:asc">Date: Oldest First</option>
                  <option value="sessionId:desc">Session ID: High–Low</option>
                  <option value="sessionId:asc">Session ID: Low–High</option>
                  <option value="totalOrders:desc">Total Orders: High–Low</option>
                  <option value="failedCount:desc">Failed Count: High–Low</option>
                </select>
              </label>
            </div>

            <!-- Sync History Desktop / Tablet Table -->
            <div class="ao-table-wrap" id="ao-history-table-wrap">
              <table class="ao-table ao-history-table" id="ao-history-table">
                <thead>
                  <tr>
                    <th scope="col" data-ao-hsort="sessionId" aria-sort="none">
                      <button type="button" class="ao-sort-btn">
                        <span>Session ID</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" data-ao-hsort="date" aria-sort="descending">
                      <button type="button" class="ao-sort-btn is-active is-desc">
                        <span>Date &amp; Time</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col">Result</th>
                    <th scope="col" class="ao-col-num">Successful</th>
                    <th scope="col" class="ao-col-num">Unchanged</th>
                    <th scope="col" class="ao-col-num" data-ao-hsort="failedCount" aria-sort="none">
                      <button type="button" class="ao-sort-btn ao-sort-btn-num">
                        <span>Failed</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col" class="ao-col-num" data-ao-hsort="totalOrders" aria-sort="none">
                      <button type="button" class="ao-sort-btn ao-sort-btn-num">
                        <span>Total Orders</span>
                        <span class="ao-sort-icon" aria-hidden="true"></span>
                      </button>
                    </th>
                    <th scope="col">Providers Involved</th>
                    <th scope="col" class="ao-col-actions">Actions</th>
                  </tr>
                </thead>
                <tbody id="ao-history-tbody">
                  <!-- Populated dynamically by /js/admin-orders.js -->
                </tbody>
              </table>
            </div>

            <!-- Sync History Mobile Cards -->
            <div class="ao-mobile-cards" id="ao-history-cards" aria-label="Sync history sessions">
              <!-- Populated dynamically by /js/admin-orders.js -->
            </div>

            <!-- Sync History Empty State -->
            <div class="ao-empty-state" id="ao-history-empty" hidden aria-live="polite">
              <div class="ao-empty-icon" aria-hidden="true">
                <i data-lucide="history"></i>
              </div>
              <h3 class="ao-empty-title">No matching sync sessions found</h3>
              <p class="ao-empty-desc">
                Try clearing your Session ID search, provider filter, result filter, or date range.
              </p>
              <button type="button" class="btn btn-glass" id="ao-history-empty-reset">
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                <span>Reset Filters</span>
              </button>
            </div>

            <!-- Sync History Pagination -->
            <nav class="ao-pagination" id="ao-history-pagination" aria-label="Sync history pagination">
              <div class="ao-page-meta">
                <span class="ao-range-text" id="ao-history-range-text">Showing 0–0 of 0 sessions</span>
                <label class="ao-per-page" for="ao-history-per-page">
                  <span>Rows per page</span>
                  <select id="ao-history-per-page" class="ao-input ao-select ao-select-sm">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                  </select>
                </label>
              </div>

              <div class="ao-page-controls">
                <span class="ao-page-indicator" id="ao-history-page-indicator">Page 1 of 1</span>
                <button type="button" class="ao-page-btn" id="ao-history-prev-btn" aria-label="Previous page">
                  <i data-lucide="chevron-left" aria-hidden="true"></i>
                  <span>Previous</span>
                </button>
                <div class="ao-page-numbers" id="ao-history-page-numbers" role="group" aria-label="Page numbers"></div>
                <button type="button" class="ao-page-btn" id="ao-history-next-btn" aria-label="Next page">
                  <span>Next</span>
                  <i data-lucide="chevron-right" aria-hidden="true"></i>
                </button>
              </div>
            </nav>
          </section>
        </div>
      </main>
    </div>
  </div>

  <!-- Floating Three-Dot Row Action Menu (Portal to prevent clipping) -->
  <div
    class="ao-row-menu"
    id="ao-row-menu"
    role="menu"
    aria-label="Order actions"
    hidden
  >
    <button type="button" class="ao-row-menu-item" role="menuitem" data-ao-menu-action="details">
      <i data-lucide="eye" aria-hidden="true"></i>
      <span>View Details</span>
    </button>
    <button type="button" class="ao-row-menu-item" role="menuitem" data-ao-menu-action="sync">
      <i data-lucide="refresh-cw" aria-hidden="true"></i>
      <span>Sync Status</span>
    </button>
  </div>

  <!-- ================================================================
       MODAL 1: ORDER DETAILS MODAL
       ================================================================ -->
  <div class="ao-modal-backdrop" id="ao-order-modal-backdrop" aria-hidden="true">
    <div
      class="ao-modal glass-panel"
      id="ao-order-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ao-om-title"
      tabindex="-1"
    >
      <div class="ao-modal-head">
        <div class="ao-modal-head-copy">
          <span class="dash-modal-eyebrow">Order Details</span>
          <div class="ao-modal-title-row">
            <h2 class="ao-modal-title ao-mono" id="ao-om-title">#RG-20485</h2>
            <span class="ao-order-badge" id="ao-om-order-badge">Processing</span>
          </div>
        </div>
        <button type="button" class="dash-modal-close" data-ao-close-modal="order" aria-label="Close order details">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="ao-modal-body">
        <!-- Section: Order Status & Sync Status side-by-side -->
        <section class="ao-modal-section" aria-labelledby="ao-om-status-sec">
          <h3 class="ao-modal-section-title" id="ao-om-status-sec">
            <i data-lucide="activity" aria-hidden="true"></i>
            <span>Order Status</span>
          </h3>
          <div class="ao-dual-status-grid">
            <div class="ao-status-box">
              <span class="ao-status-box-label">Customer Order Status</span>
              <div id="ao-om-status-slot"></div>
              <span class="ao-status-box-note">Actual progress of the customer's order</span>
            </div>
            <div class="ao-status-box">
              <span class="ao-status-box-label">Provider Sync Status</span>
              <div id="ao-om-sync-slot"></div>
              <span class="ao-status-box-note">Independent communication state with provider</span>
            </div>
          </div>
        </section>

        <!-- Section: Order Information -->
        <section class="ao-modal-section" aria-labelledby="ao-om-info-sec">
          <h3 class="ao-modal-section-title" id="ao-om-info-sec">
            <i data-lucide="file-text" aria-hidden="true"></i>
            <span>Order Information</span>
          </h3>
          <dl class="ao-info-grid" id="ao-om-info-grid"></dl>
        </section>

        <!-- Section: Synchronization Information (Separate from customer timeline) -->
        <section class="ao-modal-section" aria-labelledby="ao-om-sync-sec">
          <div class="ao-modal-section-head">
            <h3 class="ao-modal-section-title" id="ao-om-sync-sec">
              <i data-lucide="refresh-cw" aria-hidden="true"></i>
              <span>Synchronization Information</span>
            </h3>
            <button type="button" class="btn btn-primary ao-btn-sm" id="ao-om-sync-btn">
              <i data-lucide="refresh-cw" aria-hidden="true"></i>
              <span>Sync Status</span>
            </button>
          </div>

          <div class="ao-sync-panel">
            <dl class="ao-sync-grid" id="ao-om-sync-grid"></dl>

            <div class="ao-sync-error-box" id="ao-om-sync-error-box" hidden>
              <i data-lucide="alert-triangle" aria-hidden="true"></i>
              <div>
                <strong>Last Synchronization Error</strong>
                <p id="ao-om-sync-error-text"></p>
              </div>
            </div>

            <div class="ao-sync-feedback" id="ao-om-sync-feedback" hidden role="status" aria-live="polite"></div>
          </div>
        </section>

        <!-- Section: Order Status Timeline -->
        <section class="ao-modal-section" aria-labelledby="ao-om-tl-sec">
          <h3 class="ao-modal-section-title" id="ao-om-tl-sec">
            <i data-lucide="git-commit-vertical" aria-hidden="true"></i>
            <span>Order Status Timeline</span>
          </h3>
          <ol class="ao-timeline" id="ao-om-timeline"></ol>
        </section>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 2: BULK SYNC CONFIRMATION MODAL
       ================================================================ -->
  <div class="ao-modal-backdrop" id="ao-confirm-modal-backdrop" aria-hidden="true">
    <div
      class="ao-modal ao-modal-sm glass-panel"
      id="ao-confirm-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ao-cm-title"
      tabindex="-1"
    >
      <div class="ao-modal-head">
        <div class="ao-modal-head-copy">
          <span class="dash-modal-eyebrow">Bulk Status Check</span>
          <h2 class="ao-modal-title" id="ao-cm-title">Confirm Bulk Status Sync</h2>
        </div>
        <button type="button" class="dash-modal-close" data-ao-close-modal="confirm" aria-label="Close confirmation dialog">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="ao-modal-body">
        <div class="ao-confirm-summary">
          <span class="ao-confirm-count" id="ao-cm-count">0</span>
          <span class="ao-confirm-copy">selected orders will be checked against their assigned providers.</span>
        </div>

        <div class="ao-info-callout">
          <i data-lucide="info" aria-hidden="true"></i>
          <p>
            This action checks the latest status of <strong>existing submitted orders only</strong>.
            It does not submit new orders, resubmit existing orders, or sync unselected orders.
            Sync errors will never mark a customer's order as Failed or Canceled.
          </p>
        </div>

        <div class="ao-modal-section">
          <h3 class="ao-modal-section-title">
            <i data-lucide="server" aria-hidden="true"></i>
            <span>Selected Orders by Provider</span>
          </h3>
          <div class="ao-provider-breakdown-list" id="ao-cm-provider-list"></div>
        </div>
      </div>

      <div class="ao-modal-foot">
        <button type="button" class="btn btn-glass" data-ao-close-modal="confirm">
          <span>Go Back</span>
        </button>
        <button type="button" class="btn btn-primary" id="ao-cm-confirm-btn">
          <i data-lucide="refresh-cw" aria-hidden="true"></i>
          <span>Confirm Sync</span>
        </button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 3: BULK SYNC PROGRESS MODAL (NO CANCEL BUTTON)
       ================================================================ -->
  <div class="ao-modal-backdrop" id="ao-progress-modal-backdrop" aria-hidden="true">
    <div
      class="ao-modal ao-modal-sm glass-panel"
      id="ao-progress-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ao-pm-title"
      tabindex="-1"
    >
      <div class="ao-modal-head">
        <div class="ao-modal-head-copy">
          <span class="dash-modal-eyebrow">Synchronization Running</span>
          <h2 class="ao-modal-title" id="ao-pm-title">Checking Order Statuses…</h2>
        </div>
        <span class="ao-spinner-badge" aria-hidden="true">
          <i data-lucide="loader-2" class="ao-spin"></i>
        </span>
      </div>

      <div class="ao-modal-body">
        <p class="ao-progress-note">
          Please keep this window open while each provider is queried. Synchronization cannot be canceled once started.
        </p>

        <div class="ao-overall-progress">
          <div class="ao-progress-labels">
            <span id="ao-pm-processed-label">0 of 0 orders processed</span>
            <strong class="ao-mono" id="ao-pm-percent">0%</strong>
          </div>
          <div class="ao-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="ao-pm-progressbar">
            <div class="ao-progress-fill" id="ao-pm-progress-fill"></div>
          </div>
        </div>

        <div class="ao-result-stats-grid">
          <div class="ao-stat-mini is-success">
            <span class="ao-stat-mini-label">Updated</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-pm-updated">0</strong>
          </div>
          <div class="ao-stat-mini is-neutral">
            <span class="ao-stat-mini-label">Unchanged</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-pm-unchanged">0</strong>
          </div>
          <div class="ao-stat-mini is-danger">
            <span class="ao-stat-mini-label">Failed</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-pm-failed">0</strong>
          </div>
        </div>

        <div class="ao-modal-section">
          <h3 class="ao-modal-section-title">
            <i data-lucide="layers" aria-hidden="true"></i>
            <span>Provider Progress Breakdown</span>
          </h3>
          <div class="ao-provider-progress-list" id="ao-pm-provider-list"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 4: BULK SYNC RESULTS MODAL
       ================================================================ -->
  <div class="ao-modal-backdrop" id="ao-results-modal-backdrop" aria-hidden="true">
    <div
      class="ao-modal ao-modal-lg glass-panel"
      id="ao-results-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ao-rm-title"
      tabindex="-1"
    >
      <div class="ao-modal-head">
        <div class="ao-modal-head-copy">
          <span class="dash-modal-eyebrow" id="ao-rm-session-id">Session Complete</span>
          <div class="ao-modal-title-row">
            <h2 class="ao-modal-title" id="ao-rm-title">Bulk Sync Results</h2>
            <span class="ao-result-badge" id="ao-rm-result-badge">Completed</span>
          </div>
        </div>
        <button type="button" class="dash-modal-close" data-ao-close-modal="results" aria-label="Close sync results">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="ao-modal-body">
        <div class="ao-result-stats-grid is-4">
          <div class="ao-stat-mini is-info">
            <span class="ao-stat-mini-label">Total Checked</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-rm-total">0</strong>
          </div>
          <div class="ao-stat-mini is-success">
            <span class="ao-stat-mini-label">Updated</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-rm-updated">0</strong>
          </div>
          <div class="ao-stat-mini is-neutral">
            <span class="ao-stat-mini-label">Unchanged</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-rm-unchanged">0</strong>
          </div>
          <div class="ao-stat-mini is-danger">
            <span class="ao-stat-mini-label">Failed</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-rm-failed">0</strong>
          </div>
        </div>

        <div class="ao-modal-section">
          <h3 class="ao-modal-section-title">
            <i data-lucide="server" aria-hidden="true"></i>
            <span>Provider Breakdown</span>
          </h3>
          <div class="ao-provider-breakdown-list" id="ao-rm-provider-list"></div>
        </div>

        <div class="ao-modal-section" id="ao-rm-failed-section" hidden>
          <h3 class="ao-modal-section-title is-danger-text">
            <i data-lucide="alert-octagon" aria-hidden="true"></i>
            <span>Failed Order Details</span>
          </h3>
          <div class="ao-session-items-list" id="ao-rm-failed-list"></div>
        </div>

        <div class="ao-modal-section">
          <h3 class="ao-modal-section-title">
            <i data-lucide="list-checks" aria-hidden="true"></i>
            <span>All Order Results</span>
          </h3>
          <div class="ao-session-items-list" id="ao-rm-all-list"></div>
        </div>
      </div>

      <div class="ao-modal-foot">
        <button type="button" class="btn btn-glass" data-ao-close-modal="results">
          <span>Close</span>
        </button>
        <button type="button" class="btn btn-warning" id="ao-rm-retry-failed-btn" hidden>
          <i data-lucide="rotate-cw" aria-hidden="true"></i>
          <span>Retry Failed Orders Only</span>
        </button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 5: SYNC SESSION DETAILS MODAL
       ================================================================ -->
  <div class="ao-modal-backdrop" id="ao-session-modal-backdrop" aria-hidden="true">
    <div
      class="ao-modal ao-modal-lg glass-panel"
      id="ao-session-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ao-sm-title"
      tabindex="-1"
    >
      <div class="ao-modal-head">
        <div class="ao-modal-head-copy">
          <span class="dash-modal-eyebrow">Permanent Sync Session</span>
          <div class="ao-modal-title-row">
            <h2 class="ao-modal-title ao-mono" id="ao-sm-title">SYNC-0000</h2>
            <span class="ao-result-badge" id="ao-sm-result-badge">Completed</span>
          </div>
          <p class="ao-modal-subtitle" id="ao-sm-date"></p>
        </div>
        <button type="button" class="dash-modal-close" data-ao-close-modal="session" aria-label="Close session details">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="ao-modal-body">
        <div class="ao-result-stats-grid is-4">
          <div class="ao-stat-mini is-info">
            <span class="ao-stat-mini-label">Total Orders</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-sm-total">0</strong>
          </div>
          <div class="ao-stat-mini is-success">
            <span class="ao-stat-mini-label">Updated</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-sm-updated">0</strong>
          </div>
          <div class="ao-stat-mini is-neutral">
            <span class="ao-stat-mini-label">Unchanged</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-sm-unchanged">0</strong>
          </div>
          <div class="ao-stat-mini is-danger">
            <span class="ao-stat-mini-label">Failed</span>
            <strong class="ao-stat-mini-val ao-mono" id="ao-sm-failed">0</strong>
          </div>
        </div>

        <div class="ao-modal-section">
          <h3 class="ao-modal-section-title">
            <i data-lucide="server" aria-hidden="true"></i>
            <span>Provider Breakdown</span>
          </h3>
          <div class="ao-provider-breakdown-list" id="ao-sm-provider-list"></div>
        </div>

        <div class="ao-modal-section">
          <div class="ao-modal-section-head">
            <h3 class="ao-modal-section-title">
              <i data-lucide="clipboard-list" aria-hidden="true"></i>
              <span>Individual Order Results</span>
            </h3>
            <div class="ao-outcome-filter" id="ao-sm-outcome-filter" role="group" aria-label="Filter session order results">
              <button type="button" class="ao-mini-tab is-active" data-ao-sm-filter="all">All</button>
              <button type="button" class="ao-mini-tab" data-ao-sm-filter="updated">Updated</button>
              <button type="button" class="ao-mini-tab" data-ao-sm-filter="unchanged">Unchanged</button>
              <button type="button" class="ao-mini-tab" data-ao-sm-filter="failed">Failed</button>
            </div>
          </div>
          <div class="ao-session-items-list" id="ao-sm-items-list"></div>
        </div>
      </div>

      <div class="ao-modal-foot">
        <button type="button" class="btn btn-glass" data-ao-close-modal="session">
          <span>Close</span>
        </button>
      </div>
    </div>
  </div>
  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>
</body>
</html>
