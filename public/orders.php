<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';
require_once RG_APP . '/views/orders/mock-data.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];
$csrfToken = $ctx['csrfToken'];

// Reuse shared shell context (customer, balance & notifications)
$dashboard = rg_dashboard_mock_data($user);
$customer = $dashboard['customer'];
$balance = $dashboard['balance'];

// Frontend-only mock dataset for My Orders (single source of truth)
$ordersData = rg_orders_mock_data();
$orders = $ordersData['orders'];
$counts = $ordersData['counts'];

// Active navigation metadata consumed by shared sidebar, navbar & mobile nav
$activeNavKey = 'orders';
$navbarPageTitle = 'My Orders';

// Check if the New Order route exists on this branch; fall back gracefully if not
$hasNewOrderRoute = is_file(__DIR__ . '/new-order.php');

$statCards = [
    [
        'key' => 'all',
        'label' => 'Total Orders',
        'value' => $counts['all'],
        'hint' => 'All placed orders',
        'icon' => 'layers',
        'tone' => 'blue',
    ],
    [
        'key' => 'pending',
        'label' => 'Pending',
        'value' => $counts['pending'],
        'hint' => 'Queued to start',
        'icon' => 'clock',
        'tone' => 'gray',
    ],
    [
        'key' => 'in_progress',
        'label' => 'In Progress',
        'value' => $counts['in_progress'],
        'hint' => 'Active deliveries',
        'icon' => 'loader',
        'tone' => 'purple',
    ],
    [
        'key' => 'completed',
        'label' => 'Completed',
        'value' => $counts['completed'],
        'hint' => 'Successfully delivered',
        'icon' => 'check-circle-2',
        'tone' => 'green',
    ],
];

$statusTabs = [
    ['key' => 'all', 'label' => 'All', 'count' => $counts['all']],
    ['key' => 'pending', 'label' => 'Pending', 'count' => $counts['pending']],
    ['key' => 'in_progress', 'label' => 'In Progress', 'count' => $counts['in_progress']],
    ['key' => 'completed', 'label' => 'Completed', 'count' => $counts['completed']],
    ['key' => 'partial', 'label' => 'Partial', 'count' => $counts['partial']],
    ['key' => 'cancelled', 'label' => 'Cancelled', 'count' => $counts['cancelled']],
];

$clientPayload = [
    'orders' => $orders,
    'counts' => $counts,
    'hasNewOrderRoute' => $hasNewOrderRoute,
    'newOrderUrl' => '/new-order.php',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Orders | RG Boosting</title>
  <meta name="description" content="Track, search, and inspect all your RG Boosting orders in one place." />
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
  <link rel="stylesheet" href="/css/orders.css" />
  <link rel="stylesheet" href="/css/theme.css" />

  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
    window.RG_ORDERS_DATA = <?= json_encode(
        $clientPayload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;
  </script>
  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/theme.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/dashboard.js" defer></script>
  <script src="/js/orders.js" defer></script>
</head>
<body class="dash-page ord-page">
  <a class="skip-link" href="#orders-main">Skip to orders content</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Application Frame: Shared Floating Glass Sidebar + Main Workspace -->
  <div class="dash-app" id="dash-app">
    <?php require RG_APP . '/views/dashboard/sidebar.php'; ?>

    <div class="dash-workspace">
      <?php require RG_APP . '/views/dashboard/navbar.php'; ?>

      <main id="orders-main" class="dash-main">
        <div class="dash-content ord-content">
          <!-- 1. Page Header -->
          <section class="ord-header glass-panel" aria-labelledby="ord-page-title">
            <div class="ord-header-copy">
              <span class="dash-welcome-eyebrow">Order History</span>
              <h1 class="ord-page-title" id="ord-page-title">My Orders</h1>
              <p class="ord-page-subtitle">
                Manage, filter, and track the live progress of all your boosting orders.
              </p>
            </div>

            <div class="ord-header-actions">
              <?php if ($hasNewOrderRoute): ?>
                <a href="/new-order.php" class="btn btn-primary ord-cta-btn" id="ord-create-btn">
                  <i data-lucide="plus-circle" aria-hidden="true"></i>
                  <span>Create New Order</span>
                </a>
              <?php else: ?>
                <button
                  type="button"
                  class="btn btn-primary ord-cta-btn"
                  id="ord-create-btn"
                  data-coming-soon="New Order page is coming soon."
                >
                  <i data-lucide="plus-circle" aria-hidden="true"></i>
                  <span>Create New Order</span>
                </button>
              <?php endif; ?>
            </div>
          </section>

          <!-- 2. Four Clickable Statistics Cards -->
          <section class="dash-stats" aria-label="Order summary statistics">
            <div class="stats-grid">
              <?php foreach ($statCards as $stat): ?>
                <button
                  type="button"
                  class="stat-card glass-panel ord-stat-card<?= $stat['key'] === 'all' ? ' is-selected' : '' ?>"
                  data-ord-stat-filter="<?= rg_e($stat['key']) ?>"
                  data-ord-tone="<?= rg_e($stat['tone']) ?>"
                  aria-pressed="<?= $stat['key'] === 'all' ? 'true' : 'false' ?>"
                >
                  <div class="stat-card-top">
                    <span class="stat-label"><?= rg_e($stat['label']) ?></span>
                    <span class="stat-icon ord-stat-icon-<?= rg_e($stat['tone']) ?>" aria-hidden="true">
                      <i data-lucide="<?= rg_e($stat['icon']) ?>"></i>
                    </span>
                  </div>

                  <div class="stat-value-row">
                    <span class="stat-value"><?= rg_e((string) $stat['value']) ?></span>
                  </div>

                  <div class="stat-card-foot">
                    <span class="stat-hint"><?= rg_e($stat['hint']) ?></span>
                    <span class="stat-filter-cue" aria-hidden="true">
                      <i data-lucide="arrow-up-right"></i>
                    </span>
                  </div>
                </button>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- 3. Orders Workspace Panel (Tabs, Search, Table/Cards, Empty States, Pagination) -->
          <section class="ord-panel glass-panel" id="ord-list-section" aria-labelledby="ord-list-title">
            <div class="ord-panel-head">
              <div class="orders-title-group">
                <div class="orders-heading-row">
                  <h2 class="orders-title" id="ord-list-title">Order List</h2>
                  <span class="orders-count-pill" id="ord-count-pill">
                    <?= rg_e((string) $counts['all']) ?> orders
                  </span>
                </div>
                <p class="orders-subtitle">Sorted newest first by order creation date.</p>
              </div>
            </div>

            <!-- Controls: Status Tabs + Live Search -->
            <div class="ord-controls">
              <div class="ord-tabs-scroll">
                <div class="ord-filter-tabs" role="tablist" aria-label="Filter orders by status">
                  <?php foreach ($statusTabs as $tab): ?>
                    <button
                      type="button"
                      class="ord-tab<?= $tab['key'] === 'all' ? ' is-active' : '' ?>"
                      role="tab"
                      aria-selected="<?= $tab['key'] === 'all' ? 'true' : 'false' ?>"
                      data-ord-status-tab="<?= rg_e($tab['key']) ?>"
                    >
                      <span class="ord-tab-label"><?= rg_e($tab['label']) ?></span>
                      <span class="ord-tab-count" data-ord-tab-count="<?= rg_e($tab['key']) ?>">
                        <?= rg_e((string) $tab['count']) ?>
                      </span>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="ord-search-wrap">
                <i data-lucide="search" class="orders-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="ord-search-input">Search orders by ID, service name, or target link</label>
                <input
                  type="search"
                  id="ord-search-input"
                  class="orders-search-input ord-search-input"
                  placeholder="Search ID, service, or target link..."
                  autocomplete="off"
                />
                <button
                  type="button"
                  id="ord-search-clear"
                  class="orders-search-clear"
                  aria-label="Clear search"
                  hidden
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>
            </div>

            <!-- Desktop Table (>= 1024px) -->
            <div class="ord-table-wrap" id="ord-table-wrap">
              <table class="ord-table">
                <thead>
                  <tr>
                    <th scope="col">Order ID</th>
                    <th scope="col">Service Name</th>
                    <th scope="col">Target Link</th>
                    <th scope="col" class="ord-col-num">Quantity</th>
                    <th scope="col" class="ord-col-num">Charge</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                    <th scope="col" class="ord-col-action">View Details</th>
                  </tr>
                </thead>
                <tbody id="ord-table-body">
                  <!-- Populated dynamically by /js/orders.js -->
                </tbody>
              </table>
            </div>

            <!-- Tablet & Mobile Cards (< 1024px) -->
            <div class="ord-cards-grid" id="ord-cards-grid">
              <!-- Populated dynamically by /js/orders.js -->
            </div>

            <!-- Context-Aware Empty State -->
            <div class="ord-empty-state" id="ord-empty-state" hidden aria-live="polite">
              <div class="ord-empty-icon" id="ord-empty-icon" aria-hidden="true">
                <i data-lucide="search-x"></i>
              </div>
              <h3 class="ord-empty-title" id="ord-empty-title">No matching orders found.</h3>
              <p class="ord-empty-desc" id="ord-empty-desc">
                Try another Order ID, service name, or target link.
              </p>
              <div class="ord-empty-action" id="ord-empty-action"></div>
            </div>

            <!-- Traditional Pagination Bar -->
            <nav class="ord-pagination" id="ord-pagination" aria-label="Orders pagination">
              <div class="ord-page-meta">
                <span class="ord-range-text" id="ord-range-text">Showing 0–0 of 0</span>
                <label class="ord-per-page-wrap" for="ord-per-page-select">
                  <span class="ord-per-page-label">Rows per page</span>
                  <select id="ord-per-page-select" class="ord-per-page-select">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                  </select>
                </label>
              </div>

              <div class="ord-page-controls" id="ord-page-controls">
                <button type="button" class="ord-page-btn ord-page-nav" id="ord-prev-btn" aria-label="Previous page">
                  <i data-lucide="chevron-left" aria-hidden="true"></i>
                  <span>Previous</span>
                </button>
                <div class="ord-page-numbers" id="ord-page-numbers" role="group" aria-label="Page numbers"></div>
                <button type="button" class="ord-page-btn ord-page-nav" id="ord-next-btn" aria-label="Next page">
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

  <!-- Centered Glassmorphism Order Details Modal -->
  <div class="ord-modal-backdrop" id="ord-modal-backdrop" aria-hidden="true">
    <div
      class="ord-modal glass-panel"
      id="ord-details-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ord-modal-order-id"
      tabindex="-1"
    >
      <div class="ord-modal-head">
        <div class="ord-modal-head-copy">
          <span class="dash-modal-eyebrow">Order Details</span>
          <div class="ord-modal-title-row">
            <h2 class="ord-modal-title" id="ord-modal-order-id">#RG20424</h2>
            <span class="ord-status-badge ord-status-pending" id="ord-modal-status-badge">
              <span class="ord-status-dot" aria-hidden="true"></span>
              <span id="ord-modal-status-text">Pending</span>
            </span>
          </div>
        </div>
        <button
          type="button"
          class="dash-modal-close"
          id="ord-modal-close-btn"
          aria-label="Close order details"
        >
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="ord-modal-body">
        <!-- Section A: Order Overview -->
        <section class="ord-modal-section" aria-labelledby="ord-sec-overview">
          <h3 class="ord-modal-section-title" id="ord-sec-overview">
            <i data-lucide="package" aria-hidden="true"></i>
            <span>Order Overview</span>
          </h3>

          <div class="ord-overview-card">
            <div class="ord-overview-top">
              <span class="ord-platform-chip" id="ord-modal-platform">Instagram</span>
              <span class="ord-overview-id" id="ord-modal-overview-id">#RG20424</span>
            </div>
            <p class="ord-overview-service" id="ord-modal-service">Instagram Followers</p>
            <div class="ord-overview-link-row">
              <span class="ord-overview-link-label">Target Link</span>
              <p class="ord-overview-link-value" id="ord-modal-link">https://example.com</p>
            </div>
          </div>

          <!-- Allowed Basic Order Actions -->
          <div class="ord-modal-actions">
            <button type="button" class="btn btn-glass ord-action-btn" id="ord-copy-id-btn">
              <i data-lucide="copy" aria-hidden="true"></i>
              <span>Copy Order ID</span>
            </button>
            <button type="button" class="btn btn-glass ord-action-btn" id="ord-copy-link-btn">
              <i data-lucide="link-2" aria-hidden="true"></i>
              <span>Copy Target Link</span>
            </button>
            <a
              href="#"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-primary ord-action-btn"
              id="ord-open-link-btn"
            >
              <i data-lucide="external-link" aria-hidden="true"></i>
              <span>Open Target Link</span>
            </a>
          </div>
        </section>

        <!-- Section B: Order Information -->
        <section class="ord-modal-section" aria-labelledby="ord-sec-info">
          <h3 class="ord-modal-section-title" id="ord-sec-info">
            <i data-lucide="file-text" aria-hidden="true"></i>
            <span>Order Information</span>
          </h3>

          <dl class="ord-info-grid" id="ord-modal-info-grid">
            <!-- Populated dynamically (Start Count & Remains omitted when unavailable) -->
          </dl>
        </section>

        <!-- Section C: Order Status Timeline -->
        <section class="ord-modal-section" aria-labelledby="ord-sec-timeline">
          <h3 class="ord-modal-section-title" id="ord-sec-timeline">
            <i data-lucide="git-commit-vertical" aria-hidden="true"></i>
            <span>Order Status Timeline</span>
          </h3>

          <ol class="ord-timeline" id="ord-modal-timeline">
            <!-- Populated dynamically from real event data -->
          </ol>
        </section>
      </div>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
