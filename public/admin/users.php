<?php

declare(strict_types=1);

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'users';
$showDetails = isset($_GET['id']);
$adminPageTitle = $showDetails ? 'User Details' : 'Users Management';
$adminProfile = rg_admin_profile_mock();
$userCards = [
    'all' => ['Total Users', 'users', 'adm-icon-purple'],
    'active' => ['Active Users', 'user-check', 'adm-icon-success'],
    'suspended' => ['Suspended Users', 'user-x', 'stat-icon-danger'],
    'today' => ['New Users Today', 'user-plus', 'adm-icon-cyan'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= rg_e($adminPageTitle) ?> | RG Boosting Admin</title>
  <meta name="description" content="Manage and monitor registered customer accounts." />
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
  <link rel="stylesheet" href="/css/admin-users.css" />

  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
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
  <script src="/js/admin-users-orders-mock.js" defer></script>
  <script src="/js/admin-users-mock.js" defer></script>
  <script src="/js/admin-users.js" defer></script>
  <?php if ($showDetails): ?>
    <script src="/js/admin-users-transactions-mock.js" defer></script>
    <script src="/js/admin-users-activity-mock.js" defer></script>
    <script src="/js/admin-user-orders.js" defer></script>
    <script src="/js/admin-user-transactions.js" defer></script>
    <script src="/js/admin-user-activity.js" defer></script>
  <?php endif; ?>
</head>
<body class="dash-page adm-page au-page">
  <a class="skip-link" href="#admin-users-main">Skip to users content</a>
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
      <main id="admin-users-main" class="adm-main" tabindex="-1">
        <?php if ($showDetails): ?>
          <?php require RG_APP . '/views/admin/user-details.php'; ?>
        <?php else: ?>
          <div class="adm-content" id="au-list">
            <header class="adm-page-header">
              <div class="adm-heading-copy">
                <span class="dash-welcome-eyebrow">Admin Users</span>
                <h1 class="adm-page-title">Users Management</h1>
                <p class="adm-page-subtitle">Manage and monitor registered customer accounts.</p>
              </div>
            </header>

            <section class="adm-status-grid" aria-label="Quick filters">
              <?php foreach ($userCards as $key => [$label, $icon, $tone]): ?>
                <button type="button" class="adm-kpi-card glass-panel au-filter" data-au-filter="<?= rg_e($key) ?>" aria-pressed="false">
                  <span class="adm-kpi-title"><?= rg_e($label) ?></span>
                  <span class="adm-kpi-value">&ndash;</span>
                  <span class="stat-icon <?= rg_e($tone) ?>" aria-hidden="true"><i data-lucide="<?= rg_e($icon) ?>"></i></span>
                </button>
              <?php endforeach; ?>
            </section>

            <section class="an-panel glass-panel" id="au-results" aria-label="Registered users" tabindex="-1">
              <div class="an-toolbar au-toolbar">
                <div class="an-search-box" role="search">
                  <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
                  <label class="sr-only" for="au-search">Search by user ID, username, or email</label>
                  <input type="search" id="au-search" class="an-input an-search-input" placeholder="ID, username or email" autocomplete="off" />
                  <button type="button" class="an-search-clear" id="au-clear" aria-label="Clear search" hidden>
                    <i data-lucide="x" aria-hidden="true"></i>
                  </button>
                </div>
                <div class="au-status-filter">
                  <label class="adm-kpi-title" for="au-status">Account Status</label>
                  <div class="an-select-wrap">
                    <select class="an-select" id="au-status">
                      <option value="all">All Statuses</option>
                      <option value="active">Active</option>
                      <option value="suspended">Suspended</option>
                    </select>
                    <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                  </div>
                </div>
              </div>

              <div id="au-loading" class="an-skeleton-list" aria-label="Loading users" aria-busy="true">
                <?php for ($row = 0; $row < 5; $row++): ?>
                  <div class="an-skeleton-row" aria-hidden="true">
                    <span class="an-skel an-skel-pill"></span>
                    <span class="an-skel an-skel-desc"></span>
                    <span class="an-skel an-skel-time"></span>
                  </div>
                <?php endfor; ?>
              </div>
              <div class="an-state-box" id="au-empty" hidden>
                <span class="an-state-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                <h2 class="an-state-title" id="au-empty-title" aria-live="polite"></h2>
                <p class="an-state-desc" id="au-empty-desc"></p>
                <button type="button" class="btn btn-glass an-btn-sm" id="au-reset">Clear Filters</button>
              </div>

              <div id="au-users" hidden>
                <div class="adm-table-wrap au-table-wrap">
                  <table class="adm-table au-table" aria-label="Users, newest registrations first">
                    <thead>
                      <tr>
                        <th scope="col">User ID</th>
                        <th scope="col">Username</th>
                        <th scope="col">Email</th>
                        <th scope="col" class="adm-col-amount">Wallet Balance</th>
                        <th scope="col" class="au-orders">Total Orders</th>
                        <th scope="col">Account Status</th>
                        <th scope="col">Registration Date</th>
                        <th scope="col">Actions</th>
                      </tr>
                    </thead>
                    <tbody id="au-rows"></tbody>
                  </table>
                </div>
                <div class="adm-mobile-orders au-cards" id="au-cards"></div>
                <nav class="an-pagination au-pagination" aria-label="Users pagination">
                  <span class="an-page-info" id="au-range" role="status"></span>
                  <div class="an-pagination-controls" id="au-pages">
                    <button type="button" class="an-page-btn" id="au-prev" aria-label="Previous page">
                      <i data-lucide="chevron-left" aria-hidden="true"></i><span class="an-page-btn-label">Previous</span>
                    </button>
                    <div class="an-pagination-controls" id="au-numbers"></div>
                    <button type="button" class="an-page-btn" id="au-next" aria-label="Next page">
                      <span class="an-page-btn-label">Next</span><i data-lucide="chevron-right" aria-hidden="true"></i>
                    </button>
                  </div>
                </nav>
              </div>
            </section>

            <template id="au-row">
              <tr>
                <td class="adm-cell-id"><span class="order-id-badge" data-au-field="userId"></span></td>
                <td class="au-name" data-au-field="username"></td>
                <td class="au-email" data-au-field="email"></td>
                <td class="adm-cell-amount" data-au-field="walletBalance"></td>
                <td class="au-orders" data-au-field="totalOrders"></td>
                <td data-au-field="accountStatus"></td>
                <td class="adm-cell-date" data-au-field="registrationDate"></td>
                <td><a class="btn-row-details">View</a></td>
              </tr>
            </template>
            <template id="au-card">
              <article class="adm-mobile-order-card">
                <div class="adm-moc-top">
                  <span class="order-id-badge" data-au-field="userId"></span>
                  <span data-au-field="accountStatus"></span>
                </div>
                <div>
                  <h2 class="adm-moc-service" data-au-field="username"></h2>
                  <p class="au-email" data-au-field="email"></p>
                </div>
                <dl class="au-card-facts">
                  <div><dt>Wallet Balance</dt><dd class="adm-moc-amount" data-au-field="walletBalance"></dd></div>
                  <div><dt>Total Orders</dt><dd data-au-field="totalOrders"></dd></div>
                  <div><dt>Registration Date</dt><dd data-au-field="registrationDate"></dd></div>
                </dl>
                <a class="btn btn-glass an-btn-sm">View User Details</a>
              </article>
            </template>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </div>
  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>
  <?php if ($showDetails): ?>
    <?php require RG_APP . '/views/admin/user-order-details-modal.php'; ?>
    <?php require RG_APP . '/views/admin/user-transaction-details-modal.php'; ?>
    <?php require RG_APP . '/views/admin/user-activity-modals.php'; ?>
  <?php endif; ?>
</body>
</html>
