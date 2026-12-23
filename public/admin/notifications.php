<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Notifications Page (Frontend UI/UX Only).
 *
 * Central interface for viewing, searching, filtering, inspecting, and
 * managing provider integration and order synchronization notifications.
 *
 * Uses illustrative frontend mock data structured for future backend
 * replacement. Does not implement backend detection, provider API calls,
 * database migrations, cron jobs, or webhook handlers.
 */

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'notifications';
$adminPageTitle = 'Notifications';
$adminProfile = rg_admin_profile_mock();
$mockPayload = $rgAdminNotificationsPayload;

$initialUnreadCount = 0;
foreach ($mockPayload['notifications'] as $notif) {
    if (($notif['status'] ?? 'unread') === 'unread') {
        $initialUnreadCount++;
    }
}

$categories = $mockPayload['categories'];
$providers = $mockPayload['providers'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Notifications | RG Boosting Admin</title>
  <meta name="description" content="Monitor provider updates, service availability, import activity, and order synchronization events." />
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
    window.RG_ADMIN_NOTIFICATIONS_DATA = <?= json_encode(
        $mockPayload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;
  </script>
  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/admin-dashboard.js" defer></script>
  <script src="/js/admin-notifications-store.js" defer></script>
  <script src="/js/admin-notification-details.js" defer></script>
  <script src="/js/admin-notification-bell.js" defer></script>
  <script src="/js/admin-notifications.js" defer></script>
</head>
<body class="dash-page adm-page an-page">
  <a class="skip-link" href="#admin-notifications-main">Skip to notifications content</a>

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

      <main id="admin-notifications-main" class="adm-main">
        <div class="adm-content an-content">
          <!-- 1. Page Header -->
          <section class="adm-page-header an-page-header" aria-labelledby="an-page-title">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">Admin Notifications</span>
              <h1 class="adm-page-title" id="an-page-title">Notifications</h1>
              <p class="adm-page-subtitle">
                Monitor provider updates, service availability, import activity, and order synchronization events.
              </p>
            </div>

            <div class="an-header-actions">
              <div class="an-unread-pill" id="an-unread-summary" aria-live="polite">
                <span class="an-unread-pill-dot" aria-hidden="true"></span>
                <span class="an-unread-pill-count an-mono" id="an-unread-count"><?= rg_e((string) $initialUnreadCount) ?></span>
                <span class="an-unread-pill-label" id="an-unread-label"><?= $initialUnreadCount === 1 ? 'unread notification' : 'unread notifications' ?></span>
              </div>

              <button
                type="button"
                class="btn btn-glass an-mark-all-btn"
                id="an-mark-all-btn"
                <?= $initialUnreadCount === 0 ? 'disabled' : '' ?>
              >
                <i data-lucide="check-check" aria-hidden="true"></i>
                <span>Mark All as Read</span>
              </button>
            </div>
          </section>

          <!-- 2. Main Notifications Panel -->
          <section class="an-panel glass-panel" aria-label="Notifications feed and filters">
            <!-- Search & Filters Toolbar -->
            <div class="an-toolbar" role="search" aria-label="Search and filter notifications">
              <div class="an-search-box">
                <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="an-search-input">Search notifications</label>
                <input
                  type="search"
                  id="an-search-input"
                  class="an-input an-search-input"
                  placeholder="Search notifications..."
                  autocomplete="off"
                />
                <button
                  type="button"
                  id="an-search-clear"
                  class="an-search-clear"
                  aria-label="Clear search"
                  hidden
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>

              <div class="an-filters-row">
                <div class="an-select-wrap">
                  <label class="sr-only" for="an-filter-status">Filter by read status</label>
                  <select id="an-filter-status" class="an-select" aria-label="Status filter">
                    <option value="all">All Statuses</option>
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="an-select-wrap">
                  <label class="sr-only" for="an-filter-category">Filter by category</label>
                  <select id="an-filter-category" class="an-select" aria-label="Category filter">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                      <option value="<?= rg_e($cat['key']) ?>"><?= rg_e($cat['label']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="an-select-wrap">
                  <label class="sr-only" for="an-filter-provider">Filter by provider</label>
                  <select id="an-filter-provider" class="an-select" aria-label="Provider filter">
                    <option value="all">All Providers</option>
                    <?php foreach ($providers as $provider): ?>
                      <option value="<?= rg_e($provider['id']) ?>"><?= rg_e($provider['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <button
                  type="button"
                  class="an-clear-btn"
                  id="an-clear-filters-btn"
                  disabled
                >
                  <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                  <span>Clear Filters</span>
                </button>
              </div>
            </div>

            <!-- Feed Sub-Header: Results Summary + Sort Indicator -->
            <div class="an-feed-meta">
              <p class="an-results-summary" id="an-results-summary" aria-live="polite">
                Loading notifications...
              </p>
              <span class="an-sort-indicator" title="Notifications are strictly ordered newest first by received timestamp">
                <i data-lucide="arrow-down-wide-narrow" aria-hidden="true"></i>
                <span>Newest First</span>
              </span>
            </div>

            <!-- Loading Skeleton State -->
            <div class="an-skeleton-list" id="an-state-loading" aria-busy="true" aria-label="Loading notifications" hidden>
              <?php for ($s = 0; $s < 5; $s++): ?>
                <div class="an-skeleton-row">
                  <span class="an-skel an-skel-dot"></span>
                  <div class="an-skel-body">
                    <div class="an-skel-top">
                      <span class="an-skel an-skel-pill"></span>
                      <span class="an-skel an-skel-title"></span>
                    </div>
                    <span class="an-skel an-skel-meta"></span>
                    <span class="an-skel an-skel-desc"></span>
                  </div>
                  <span class="an-skel an-skel-time"></span>
                </div>
              <?php endfor; ?>
            </div>

            <!-- Error State -->
            <div class="an-state-box is-error" id="an-state-error" role="alert" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="alert-triangle"></i>
              </span>
              <h2 class="an-state-title">Unable to load notifications</h2>
              <p class="an-state-desc" id="an-error-message">
                Something went wrong while retrieving notification records. Please try again.
              </p>
              <button type="button" class="btn btn-primary an-btn-sm" id="an-retry-btn">
                <i data-lucide="refresh-cw" aria-hidden="true"></i>
                <span>Retry</span>
              </button>
            </div>

            <!-- Empty State: No Notifications at All -->
            <div class="an-state-box" id="an-state-empty-all" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="bell-off"></i>
              </span>
              <h2 class="an-state-title">No notifications yet</h2>
              <p class="an-state-desc">
                There are currently no notifications in your permanent history. Provider updates, availability changes, imports, and order sync events will appear here.
              </p>
            </div>

            <!-- Empty State: No Search / Filter Results -->
            <div class="an-state-box" id="an-state-empty-filtered" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="search-x"></i>
              </span>
              <h2 class="an-state-title">No matching notifications</h2>
              <p class="an-state-desc">
                No notifications match your current search query or selected filters.
              </p>
              <button type="button" class="btn btn-glass an-btn-sm" id="an-empty-clear-btn">
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                <span>Clear Filters</span>
              </button>
            </div>

            <!-- Notification List -->
            <ul class="an-list" id="an-notifications-list" role="list" aria-label="Notification items"></ul>

            <!-- Pagination Footer -->
            <nav class="an-pagination" id="an-pagination" aria-label="Notifications pagination" hidden>
              <div class="an-pagination-left">
                <span class="an-page-info" id="an-page-info">Page 1 of 1</span>
                <div class="an-page-size-wrap">
                  <label class="an-page-size-label" for="an-page-size">Per page</label>
                  <div class="an-select-wrap an-select-wrap-sm">
                    <select id="an-page-size" class="an-select an-select-sm" aria-label="Notifications per page">
                      <option value="20" selected>20</option>
                      <option value="30">30</option>
                      <option value="50">50</option>
                    </select>
                    <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                  </div>
                </div>
              </div>

              <div class="an-pagination-controls" id="an-pagination-controls"></div>
            </nav>
          </section>

          <p class="an-history-footnote">
            <i data-lucide="archive" aria-hidden="true"></i>
            <span>Notification history is permanent. Read notifications remain accessible and are never automatically deleted. Preview entries shown above are illustrative mock data.</span>
          </p>
        </div>
      </main>
    </div>
  </div>

  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>

  <!-- ======================================================================
       MODAL 2: Mark All as Read Confirmation Dialog
       ====================================================================== -->
  <div class="an-modal-backdrop" id="an-mark-all-backdrop" aria-hidden="true">
    <div
      class="an-modal an-modal-sm glass-panel"
      id="an-mark-all-modal"
      role="alertdialog"
      aria-modal="true"
      aria-labelledby="an-ma-title"
      aria-describedby="an-ma-desc"
      tabindex="-1"
    >
      <div class="an-modal-head">
        <div class="an-modal-head-copy">
          <span class="dash-modal-eyebrow">Confirmation</span>
          <h2 class="an-modal-title" id="an-ma-title">Mark All as Read?</h2>
        </div>

        <button
          type="button"
          class="dash-modal-close"
          data-an-close-confirm
          aria-label="Cancel mark all as read"
        >
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>

      <div class="an-modal-body">
        <p class="an-confirm-text" id="an-ma-desc">
          This will mark all unread notifications as read. Your notification history will remain available.
        </p>
        <div class="an-confirm-count-row">
          <span class="an-confirm-count-label">Unread notifications to update</span>
          <span class="an-confirm-count-value an-mono" id="an-ma-count">0</span>
        </div>
      </div>

      <div class="an-modal-foot">
        <button type="button" class="btn btn-glass an-btn-sm" data-an-close-confirm>
          Cancel
        </button>
        <button type="button" class="btn btn-primary an-btn-sm" id="an-confirm-mark-all-btn">
          <i data-lucide="check-check" aria-hidden="true"></i>
          <span>Mark All as Read</span>
        </button>
      </div>
    </div>
  </div>
</body>
</html>
