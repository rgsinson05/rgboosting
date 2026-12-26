<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Background Jobs Monitor (Frontend UI/UX Only).
 *
 * Monitors automated order submission and status synchronization jobs using
 * realistic mockup data. Supports both the main overview/list page and the
 * full-page Job Details view (?job=<id>).
 *
 * No actual cron integration, background workers, DB queries, or provider APIs.
 */

define('RG_ROOT', dirname(__DIR__, 2));
define('RG_APP', RG_ROOT . '/app');

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');
require_once RG_APP . '/helpers.php';
require_once RG_APP . '/views/admin/mock-data.php';
require_once RG_APP . '/views/admin/notifications-bootstrap.php';

rg_send_security_headers(false);

$activeAdminNav = 'background-jobs';
$showDetails = isset($_GET['job']) && trim((string) $_GET['job']) !== '';
$adminPageTitle = $showDetails ? 'Job Details' : 'Background Jobs';
$adminProfile = rg_admin_profile_mock();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= rg_e($adminPageTitle) ?> | RG Boosting Admin</title>
  <meta name="description" content="Monitor automated background jobs, health statuses, execution history, and processing errors." />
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
  <link rel="stylesheet" href="/css/admin-background-jobs.css" />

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
  <script src="/js/admin-background-jobs-mock.js" defer></script>
  <script src="/js/admin-background-jobs.js" defer></script>
</head>
<body class="dash-page adm-page abj-page">
  <a class="skip-link" href="#admin-background-jobs-main">Skip to background jobs content</a>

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

      <main id="admin-background-jobs-main" class="adm-main" tabindex="-1">
        <!-- ================================================================
             MAIN BACKGROUND JOBS VIEW
             ================================================================ -->
        <div class="adm-content" id="abj-main-view" <?= $showDetails ? 'hidden' : '' ?>>
          <!-- A. Page Header -->
          <section class="adm-page-header" aria-labelledby="abj-page-title">
            <div class="adm-heading-copy">
              <span class="dash-welcome-eyebrow">System Monitoring</span>
              <h1 class="adm-page-title" id="abj-page-title">Background Jobs</h1>
              <p class="adm-page-subtitle">
                Monitor automated order submission, provider status synchronization, execution history, and processing errors in one place.
              </p>
            </div>
          </section>

          <!-- B. How Background Jobs Work (Compact Collapsible Guide) -->
          <section class="abj-guide glass-panel" aria-label="How background jobs work">
            <button
              type="button"
              class="abj-guide-toggle"
              id="abj-guide-toggle"
              aria-expanded="false"
              aria-controls="abj-guide-body"
            >
              <span class="abj-guide-toggle-left">
                <span class="abj-guide-icon" aria-hidden="true">
                  <i data-lucide="info"></i>
                </span>
                <span class="abj-guide-heading-wrap">
                  <span class="abj-guide-title">How Background Jobs Work</span>
                  <span class="abj-guide-subtitle">Quick overview of triggering, recording, and health monitoring</span>
                </span>
              </span>
              <i data-lucide="chevron-down" class="abj-guide-chevron" aria-hidden="true"></i>
            </button>

            <div class="abj-guide-body" id="abj-guide-body" hidden>
              <ol class="abj-guide-steps" role="list">
                <li class="abj-guide-step">
                  <span class="abj-step-num" aria-hidden="true">1</span>
                  <div>
                    <h2 class="abj-step-title">Job Triggered</h2>
                    <p class="abj-step-desc">Started automatically by an event/queue item or on a recurring Cron schedule.</p>
                  </div>
                </li>
                <li class="abj-guide-step">
                  <span class="abj-step-num" aria-hidden="true">2</span>
                  <div>
                    <h2 class="abj-step-title">Task Processing</h2>
                    <p class="abj-step-desc">The job processes eligible orders or checks provider endpoints for updated statuses.</p>
                  </div>
                </li>
                <li class="abj-guide-step">
                  <span class="abj-step-num" aria-hidden="true">3</span>
                  <div>
                    <h2 class="abj-step-title">Execution Recorded</h2>
                    <p class="abj-step-desc">Timing, item counts, final outcome, and any errors are logged for inspection.</p>
                  </div>
                </li>
                <li class="abj-guide-step">
                  <span class="abj-step-num" aria-hidden="true">4</span>
                  <div>
                    <h2 class="abj-step-title">Admin Monitoring</h2>
                    <p class="abj-step-desc">Review job health and execution history to detect partial or recurring issues early.</p>
                  </div>
                </li>
              </ol>

              <p class="abj-guide-warning">
                <i data-lucide="alert-triangle" aria-hidden="true"></i>
                <span>
                  <strong>Important:</strong> A triggered Cron Job does not guarantee successful completion. Always verify the recorded execution result, processed item counts, and any reported errors.
                </span>
              </p>
            </div>
          </section>

          <!-- C. Overview Cards (4 functional cards, derived from records) -->
          <section class="abj-kpi-grid" aria-label="Background jobs overview">
            <article class="adm-kpi-card glass-panel abj-kpi-card">
              <div class="adm-kpi-top">
                <h2 class="adm-kpi-title">Total Jobs</h2>
                <span class="stat-icon adm-icon-blue" aria-hidden="true"><i data-lucide="workflow"></i></span>
              </div>
              <p class="adm-kpi-value" id="abj-kpi-total">&mdash;</p>
              <p class="adm-kpi-note" id="abj-kpi-total-note">Monitored background jobs</p>
            </article>

            <article class="adm-kpi-card glass-panel abj-kpi-card">
              <div class="adm-kpi-top">
                <h2 class="adm-kpi-title">Healthy Jobs</h2>
                <span class="stat-icon adm-icon-success" aria-hidden="true"><i data-lucide="circle-check"></i></span>
              </div>
              <p class="adm-kpi-value" id="abj-kpi-healthy">&mdash;</p>
              <p class="adm-kpi-note" id="abj-kpi-healthy-note">Operating normally</p>
            </article>

            <article class="adm-kpi-card glass-panel abj-kpi-card">
              <div class="adm-kpi-top">
                <h2 class="adm-kpi-title">Needs Attention</h2>
                <span class="stat-icon stat-icon-warning" aria-hidden="true"><i data-lucide="triangle-alert"></i></span>
              </div>
              <p class="adm-kpi-value" id="abj-kpi-attention">&mdash;</p>
              <p class="adm-kpi-note" id="abj-kpi-attention-note">Attention Required or Failing</p>
            </article>

            <article class="adm-kpi-card glass-panel abj-kpi-card">
              <div class="adm-kpi-top">
                <h2 class="adm-kpi-title">Last Successful Execution</h2>
                <span class="stat-icon adm-icon-cyan" aria-hidden="true"><i data-lucide="clock-arrow-up"></i></span>
              </div>
              <p class="adm-kpi-value abj-kpi-value-time" id="abj-kpi-last-success">&mdash;</p>
              <p class="adm-kpi-note" id="abj-kpi-last-success-note">Most recent Completed run</p>
            </article>
          </section>

          <!-- D. Background Jobs List -->
          <section class="an-panel glass-panel" aria-labelledby="abj-jobs-heading">
            <div class="abj-panel-head">
              <div>
                <h2 class="adm-section-title" id="abj-jobs-heading">Background Jobs List</h2>
                <p class="adm-section-subtitle">Current health status is derived independently from individual execution outcomes.</p>
              </div>
              <span class="abj-preview-note">
                <i data-lucide="flask-conical" aria-hidden="true"></i>
                <span>Mock monitoring data</span>
              </span>
            </div>

            <!-- Loading Skeleton -->
            <div id="abj-jobs-loading" aria-busy="true" aria-label="Loading background jobs" hidden>
              <?php for ($s = 0; $s < 2; $s++): ?>
                <div class="an-skeleton-row" aria-hidden="true">
                  <span class="an-skel an-skel-dot"></span>
                  <div class="an-skel-body">
                    <span class="an-skel an-skel-title"></span>
                    <span class="an-skel an-skel-desc"></span>
                  </div>
                  <span class="an-skel an-skel-pill"></span>
                </div>
              <?php endfor; ?>
            </div>

            <!-- Error State -->
            <div class="an-state-box is-error" id="abj-jobs-error" role="alert" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="triangle-alert"></i>
              </span>
              <h3 class="an-state-title">Unable to load background jobs</h3>
              <p class="an-state-desc">
                Monitoring data is temporarily unavailable. Health statuses are hidden until live data can be retrieved.
              </p>
              <button type="button" class="btn btn-primary an-btn-sm" data-abj-retry>
                <i data-lucide="refresh-cw" aria-hidden="true"></i>
                <span>Retry</span>
              </button>
            </div>

            <!-- Empty State -->
            <div class="an-state-box" id="abj-jobs-empty" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="workflow"></i>
              </span>
              <h3 class="an-state-title">No background jobs configured</h3>
              <p class="an-state-desc">
                There are no background jobs available to monitor right now.
              </p>
            </div>

            <!-- Desktop Table -->
            <div class="abj-table-wrap" id="abj-jobs-table-wrap" hidden>
              <table class="adm-table abj-table abj-jobs-table" aria-label="Monitored background jobs">
                <thead>
                  <tr>
                    <th scope="col">Job Name</th>
                    <th scope="col">Description</th>
                    <th scope="col">Status</th>
                    <th scope="col">Last Execution</th>
                    <th scope="col">Next Execution</th>
                    <th scope="col">Duration</th>
                    <th scope="col" class="abj-col-action">Actions</th>
                  </tr>
                </thead>
                <tbody id="abj-jobs-tbody"></tbody>
              </table>
            </div>

            <!-- Mobile Compact Cards -->
            <div class="abj-mobile-cards" id="abj-jobs-cards" hidden></div>
          </section>

          <!-- E. Execution History -->
          <section class="an-panel glass-panel" id="abj-history-section" aria-labelledby="abj-history-heading">
            <div class="abj-panel-head">
              <div>
                <h2 class="adm-section-title" id="abj-history-heading">Execution History</h2>
                <p class="adm-section-subtitle">Centralized log of recent job runs. Select any record to inspect details and errors.</p>
              </div>
              <span class="an-sort-indicator">
                <i data-lucide="arrow-down-wide-narrow" aria-hidden="true"></i>
                <span>Newest First</span>
              </span>
            </div>

            <!-- Search & Filter Toolbar -->
            <div class="abj-toolbar" role="search" aria-label="Search and filter execution history">
              <div class="an-search-box abj-search-box">
                <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
                <label class="sr-only" for="abj-search">Search by Job Name or Execution ID</label>
                <input
                  type="search"
                  id="abj-search"
                  class="an-input an-search-input"
                  placeholder="Search Job Name or Execution ID..."
                  autocomplete="off"
                />
                <button
                  type="button"
                  id="abj-search-clear"
                  class="an-search-clear"
                  aria-label="Clear search"
                  hidden
                >
                  <i data-lucide="x" aria-hidden="true"></i>
                </button>
              </div>

              <div class="abj-filters-row">
                <div class="an-select-wrap">
                  <label class="sr-only" for="abj-filter-job">Filter by job</label>
                  <select id="abj-filter-job" class="an-select" aria-label="Filter by job">
                    <option value="all">All Jobs</option>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="an-select-wrap">
                  <label class="sr-only" for="abj-filter-result">Filter by execution result</label>
                  <select id="abj-filter-result" class="an-select" aria-label="Filter by execution result">
                    <option value="all">All Results</option>
                    <option value="completed">Completed</option>
                    <option value="completed_with_errors">Completed with Errors</option>
                    <option value="failed">Failed</option>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="an-select-wrap">
                  <label class="sr-only" for="abj-filter-date">Filter by date range</label>
                  <select id="abj-filter-date" class="an-select" aria-label="Filter by date range">
                    <option value="all">All Dates</option>
                    <option value="today">Today</option>
                    <option value="last_7_days">Last 7 Days</option>
                    <option value="last_30_days">Last 30 Days</option>
                    <option value="custom">Custom Range</option>
                  </select>
                  <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
                </div>

                <button
                  type="button"
                  class="an-clear-btn"
                  id="abj-clear-filters-btn"
                  disabled
                >
                  <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                  <span>Clear Filters</span>
                </button>
              </div>
            </div>

            <!-- Custom Date Range Row (shown when Custom Range selected) -->
            <div class="abj-custom-dates" id="abj-custom-dates" hidden>
              <label class="abj-date-label">
                <span>From</span>
                <input type="date" id="abj-date-from" class="adm-date-input" />
              </label>
              <label class="abj-date-label">
                <span>To</span>
                <input type="date" id="abj-date-to" class="adm-date-input" />
              </label>
              <p class="abj-date-error" id="abj-date-error" role="alert" hidden></p>
            </div>

            <!-- Results Summary Meta -->
            <div class="an-feed-meta">
              <p class="an-results-summary" id="abj-history-summary" aria-live="polite">
                Loading execution history...
              </p>
            </div>

            <!-- Loading Skeleton -->
            <div id="abj-history-loading" aria-busy="true" aria-label="Loading execution history" hidden>
              <?php for ($s = 0; $s < 5; $s++): ?>
                <div class="an-skeleton-row" aria-hidden="true">
                  <span class="an-skel an-skel-pill"></span>
                  <div class="an-skel-body">
                    <span class="an-skel an-skel-title"></span>
                    <span class="an-skel an-skel-meta"></span>
                  </div>
                  <span class="an-skel an-skel-time"></span>
                </div>
              <?php endfor; ?>
            </div>

            <!-- Error State -->
            <div class="an-state-box is-error" id="abj-history-error" role="alert" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="triangle-alert"></i>
              </span>
              <h3 class="an-state-title">Unable to load execution history</h3>
              <p class="an-state-desc">
                We couldn't retrieve recorded job executions right now. Please try again.
              </p>
              <button type="button" class="btn btn-primary an-btn-sm" data-abj-retry>
                <i data-lucide="refresh-cw" aria-hidden="true"></i>
                <span>Retry</span>
              </button>
            </div>

            <!-- Empty State: No records at all -->
            <div class="an-state-box" id="abj-history-empty-all" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="history"></i>
              </span>
              <h3 class="an-state-title">No executions recorded yet</h3>
              <p class="an-state-desc">
                Once background jobs execute, their timing, counts, and outcomes will be recorded here.
              </p>
            </div>

            <!-- Empty State: No matching filters -->
            <div class="an-state-box" id="abj-history-empty-filtered" hidden>
              <span class="an-state-icon" aria-hidden="true">
                <i data-lucide="search-x"></i>
              </span>
              <h3 class="an-state-title">No matching executions</h3>
              <p class="an-state-desc">
                No execution records match your current search or selected filters.
              </p>
              <button type="button" class="btn btn-glass an-btn-sm" id="abj-empty-clear-btn">
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                <span>Clear Filters</span>
              </button>
            </div>

            <!-- Desktop Table -->
            <div class="abj-table-wrap" id="abj-history-table-wrap" hidden>
              <table class="adm-table abj-table abj-history-table" aria-label="Execution history, newest first">
                <thead>
                  <tr>
                    <th scope="col">Execution ID</th>
                    <th scope="col">Job Name</th>
                    <th scope="col">Started At</th>
                    <th scope="col">Duration</th>
                    <th scope="col" class="abj-col-num">Processed</th>
                    <th scope="col" class="abj-col-num">Successful</th>
                    <th scope="col" class="abj-col-num">Failed</th>
                    <th scope="col">Result</th>
                  </tr>
                </thead>
                <tbody id="abj-history-tbody"></tbody>
              </table>
            </div>

            <!-- Mobile Compact Cards -->
            <div class="abj-mobile-cards" id="abj-history-cards" hidden></div>

            <!-- Pagination Footer -->
            <nav class="an-pagination abj-pagination" id="abj-pagination" aria-label="Execution history pagination" hidden>
              <span class="an-page-info" id="abj-page-info">Page 1 of 1</span>
              <div class="an-pagination-controls" id="abj-pagination-controls"></div>
            </nav>
          </section>
        </div>

        <!-- ================================================================
             DEDICATED FULL-PAGE JOB DETAILS VIEW (?job=<id>)
             ================================================================ -->
        <?php require RG_APP . '/views/admin/background-jobs-details.php'; ?>
      </main>
    </div>
  </div>

  <?php require RG_APP . '/views/admin/execution-details-modal.php'; ?>
  <?php require RG_APP . '/views/admin/notification-details-modal.php'; ?>
</body>
</html>
