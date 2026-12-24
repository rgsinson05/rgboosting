<?php

declare(strict_types=1);

// Both the list and the ?id= detail view use the same in-memory frontend store.
define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'providers';
$showDetails = isset($_GET['id']);
$adminPageTitle = $showDetails ? 'Provider Details' : 'Providers Management';
$adminProfile = rg_admin_profile_mock();
$providerCards = [
    'all' => ['Total Providers', 'server', 'adm-icon-blue'],
    'active' => ['Active', 'circle-check', 'adm-icon-success'],
    'inactive' => ['Inactive', 'circle-pause', 'adm-status-icon-pending'],
    'issue' => ['Connection Issues', 'triangle-alert', 'stat-icon-danger'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= rg_e($adminPageTitle) ?> | RG Boosting Admin</title>
  <meta name="description" content="Manage and monitor your connected service providers." />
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
  <link rel="stylesheet" href="/css/admin-providers.css" />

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
  <script src="/js/admin-providers-mock.js" defer></script>
  <script src="/js/admin-providers-store.js" defer></script>
  <script src="/js/admin-provider-dialogs.js" defer></script>
  <script src="/js/admin-providers.js" defer></script>
</head>
<body class="dash-page adm-page ap-page">
  <a class="skip-link" href="#admin-providers-main">Skip to providers content</a>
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
      <main id="admin-providers-main" class="adm-main" tabindex="-1">
        <div class="adm-content" id="ap-list" <?= $showDetails ? 'hidden' : '' ?>>
          <header class="adm-page-header">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">Admin Providers</span>
              <h1 class="adm-page-title">Providers Management</h1>
              <p class="adm-page-subtitle">Manage and monitor your connected service providers.</p>
            </div>
            <button type="button" class="btn btn-primary" id="ap-add" data-ap-add aria-haspopup="dialog" disabled>
              <i data-lucide="plus" aria-hidden="true"></i> Add Provider
            </button>
          </header>

          <section class="adm-kpi-grid ap-summary" aria-label="Provider totals">
            <?php foreach ($providerCards as $key => [$label, $icon, $tone]): ?>
              <article class="adm-kpi-card glass-panel">
                <h2 class="adm-kpi-title"><?= rg_e($label) ?></h2>
                <span class="stat-icon <?= rg_e($tone) ?>" aria-hidden="true"><i data-lucide="<?= rg_e($icon) ?>"></i></span>
                <span class="adm-kpi-value" data-ap-count="<?= rg_e($key) ?>">&ndash;</span>
              </article>
            <?php endforeach; ?>
          </section>

          <section class="an-panel glass-panel" id="ap-results" aria-label="Providers">
            <div class="an-toolbar ap-toolbar">
              <div class="ap-filters" role="group" aria-label="Filter providers">
                <?php foreach ($providerCards as $key => [$label]): ?>
                  <button type="button" class="adm-filter-chip<?= $key === 'all' ? ' is-active' : '' ?>"
                          data-ap-filter="<?= rg_e($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>">
                    <?= $key === 'all' ? 'All Providers' : rg_e($label) ?>
                  </button>
                <?php endforeach; ?>
              </div>
              <div class="an-search-box" role="search">
                <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="ap-search">Search by provider name</label>
                <input type="search" id="ap-search" class="an-input an-search-input" placeholder="Search by name..." autocomplete="off" />
                <button type="button" class="an-search-clear" id="ap-clear" aria-label="Clear search" hidden>
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>
            </div>
            <div class="an-feed-meta">
              <div class="ap-meta">
                <p class="an-results-summary" id="ap-count" role="status">Loading providers...</p>
                <span class="ap-preview" data-ap-preview><i data-lucide="flask-conical" aria-hidden="true"></i> Sample statuses and balances</span>
              </div>
              <span class="an-sort-indicator"><i data-lucide="arrow-down-wide-narrow" aria-hidden="true"></i> Recently Added First</span>
            </div>

            <div id="ap-list-loading" aria-busy="true" aria-label="Loading providers">
              <?php for ($row = 0; $row < 5; $row++): ?>
                <div class="an-skeleton-row" aria-hidden="true">
                  <span class="an-skel an-skel-pill"></span>
                  <span class="an-skel an-skel-desc"></span>
                  <span class="an-skel an-skel-time"></span>
                </div>
              <?php endfor; ?>
            </div>
            <div class="an-state-box is-error" id="ap-list-error" role="alert" hidden>
              <span class="an-state-icon" aria-hidden="true"><i data-lucide="triangle-alert"></i></span>
              <h2 class="an-state-title">Unable to load providers</h2>
              <p class="an-state-desc">We couldn't retrieve the providers list. Please try again.</p>
              <button type="button" class="btn btn-glass an-btn-sm" data-ap-retry>Retry</button>
            </div>
            <div class="an-state-box" id="ap-empty" hidden>
              <span class="an-state-icon" aria-hidden="true"><i data-lucide="plug"></i></span>
              <h2 class="an-state-title">No Providers Connected</h2>
              <p class="an-state-desc">Connect an external service provider to monitor its connection and manage its availability.</p>
              <button type="button" class="btn btn-primary an-btn-sm" data-ap-add aria-haspopup="dialog">
                <i data-lucide="plus" aria-hidden="true"></i> Add Provider
              </button>
            </div>
            <div class="an-state-box" id="ap-no-match" hidden>
              <span class="an-state-icon" aria-hidden="true"><i data-lucide="search-x"></i></span>
              <h2 class="an-state-title">No Matching Providers</h2>
              <p class="an-state-desc">No providers match this name and filter. Try a different name or clear the filters.</p>
              <button type="button" class="btn btn-glass an-btn-sm" id="ap-reset">Clear Filters</button>
            </div>

            <div class="adm-table-wrap ap-table-wrap" id="ap-table" tabindex="0" role="region" aria-label="Provider results" hidden>
              <table class="adm-table ap-table" aria-label="Providers, recently added first">
                <thead>
                  <tr>
                    <th scope="col">Provider</th>
                    <th scope="col">Provider Status</th>
                    <th scope="col">Connection Status</th>
                    <th scope="col">Balance</th>
                    <th scope="col">Last Connection Test</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody id="ap-rows"></tbody>
              </table>
            </div>
            <nav class="an-pagination ap-pagination" id="ap-pagination" aria-label="Providers pagination" hidden>
              <span class="an-page-info" id="ap-page-info"></span>
              <div class="an-pagination-controls">
                <button class="an-page-btn" type="button" id="ap-prev">
                  <i data-lucide="chevron-left" aria-hidden="true"></i> Previous
                </button>
                <button class="an-page-btn" type="button" id="ap-next">
                  Next <i data-lucide="chevron-right" aria-hidden="true"></i>
                </button>
              </div>
            </nav>
          </section>
        </div>
        <?php require RG_APP . '/views/admin/provider-details.php'; ?>
      </main>
    </div>
  </div>
  <?php require RG_APP . '/views/admin/provider-dialogs.php'; ?>
  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>
</body>
</html>
