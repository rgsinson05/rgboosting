<?php

declare(strict_types=1);
?>
<div class="adm-content" id="ap-details" <?= $showDetails ? '' : 'hidden' ?>>
  <div class="adm-section-head">
    <a class="ap-back" id="ap-back" href="/admin/providers.php">
      <i data-lucide="arrow-left" aria-hidden="true"></i> Back to Providers
    </a>
    <span class="ap-preview" data-ap-preview>
      <i data-lucide="flask-conical" aria-hidden="true"></i> Sample data only. No live checks or changes.
    </span>
  </div>

  <div id="ap-details-loading" class="adm-content" aria-busy="true" aria-label="Loading provider details">
    <div class="an-skel-body" aria-hidden="true">
      <span class="an-skel an-skel-title"></span>
      <span class="an-skel an-skel-meta"></span>
    </div>
    <div class="ap-overview-grid adm-kpi-grid" aria-hidden="true">
      <?php for ($card = 0; $card < 3; $card++): ?>
        <div class="adm-kpi-card glass-panel">
          <span class="an-skel an-skel-pill"></span>
          <span class="an-skel an-skel-title"></span>
          <span class="an-skel an-skel-desc"></span>
        </div>
      <?php endfor; ?>
    </div>
    <div class="glass-panel ap-section" aria-hidden="true">
      <span class="an-skel an-skel-title"></span>
      <span class="an-skel an-skel-desc"></span>
      <span class="an-skel an-skel-pill"></span>
    </div>
  </div>
  <div class="an-state-box is-error glass-panel" id="ap-details-error" role="alert" hidden>
    <span class="an-state-icon" aria-hidden="true"><i data-lucide="triangle-alert"></i></span>
    <h1 class="an-state-title">Provider Details Unavailable</h1>
    <p class="an-state-desc">We couldn't load this provider. Retry or return to the providers list.</p>
    <button type="button" class="btn btn-glass an-btn-sm" data-ap-retry>Retry</button>
  </div>

  <div class="adm-content" id="ap-details-content" hidden>
    <header class="ap-detail-header">
      <div class="ap-heading-row">
        <h1 class="adm-page-title" id="ap-name" tabindex="-1"></h1>
        <span class="ap-meta" id="ap-statuses"></span>
      </div>
      <p class="adm-page-subtitle">Date Added: <span id="ap-added"></span></p>
    </header>
    <div class="ap-tabs" role="tablist" aria-label="Provider details">
      <button type="button" id="ap-overview-tab" role="tab" aria-controls="ap-overview" aria-selected="true">
        <i data-lucide="layout-dashboard" aria-hidden="true"></i> Overview
      </button>
      <button type="button" id="ap-activity-tab" role="tab" aria-controls="ap-activity" aria-selected="false" tabindex="-1">
        <i data-lucide="history" aria-hidden="true"></i> Activity
      </button>
    </div>

    <div class="adm-content" id="ap-overview" role="tabpanel" aria-labelledby="ap-overview-tab" tabindex="0">
      <div class="adm-kpi-grid ap-overview-grid">
        <section class="glass-panel adm-kpi-card">
          <div class="adm-kpi-top">
            <h2 class="adm-kpi-title">Connection Status</h2>
            <span class="stat-icon adm-icon-cyan" aria-hidden="true"><i data-lucide="radio"></i></span>
          </div>
          <div id="ap-connection"></div>
          <p class="ap-caption" id="ap-connection-note"></p>
        </section>
        <section class="glass-panel adm-kpi-card">
          <div class="adm-kpi-top">
            <h2 class="adm-kpi-title">Provider Balance</h2>
            <span class="stat-icon adm-icon-success" aria-hidden="true"><i data-lucide="wallet"></i></span>
          </div>
          <p class="ap-card-value" id="ap-balance"></p>
          <p class="ap-caption" id="ap-balance-note"></p>
        </section>
        <section class="glass-panel adm-kpi-card">
          <div class="adm-kpi-top">
            <h2 class="adm-kpi-title">Last Connection Test</h2>
            <span class="stat-icon adm-icon-purple" aria-hidden="true"><i data-lucide="history"></i></span>
          </div>
          <div id="ap-last-test"></div>
          <p class="ap-caption" id="ap-test-date"></p>
        </section>
      </div>
      <section class="ap-section glass-panel" aria-labelledby="ap-monitor-title">
        <div class="ap-heading-row">
          <h2 class="adm-section-title" id="ap-monitor-title">Connection Monitoring</h2>
          <span id="ap-monitor-status"></span>
        </div>
        <div class="ap-section-row">
          <div>
            <p class="ap-countdown">
              <i data-lucide="timer" aria-hidden="true"></i>
              <span id="ap-next-label">Next automatic check in</span>
              <span id="ap-countdown" role="timer"></span>
            </p>
            <p class="adm-section-subtitle">Automatic checks run every 5 minutes.</p>
          </div>
          <button type="button" class="btn btn-primary" id="ap-test">Test Connection</button>
        </div>
        <p class="ap-caption" id="ap-test-feedback" role="status" hidden></p>
      </section>
      <section class="ap-section glass-panel" aria-labelledby="ap-controls-title">
        <div class="ap-section-row">
          <div>
            <h2 class="adm-section-title" id="ap-controls-title">Provider Controls</h2>
            <p class="adm-section-subtitle" id="ap-control-description"></p>
          </div>
          <button type="button" class="btn" id="ap-control" aria-haspopup="dialog" aria-controls="ap-control-dialog">
            <i data-lucide="power" aria-hidden="true"></i>
            <span id="ap-control-label"></span>
          </button>
        </div>
        <p class="ap-caption" id="ap-control-feedback" role="status" hidden></p>
      </section>
    </div>

    <div id="ap-activity" class="an-panel glass-panel" role="tabpanel" aria-labelledby="ap-activity-tab" tabindex="0" hidden>
      <div class="an-toolbar ap-activity-head">
        <h2 class="adm-section-title">Provider Activity</h2>
        <div class="an-select-wrap">
          <label for="ap-activity-filter" class="sr-only">Filter activities</label>
          <select id="ap-activity-filter" class="an-select">
            <option value="all">All Activities</option>
            <option value="connection">Connection Events</option>
            <option value="manual">Manual Tests</option>
            <option value="configuration">Configuration Changes</option>
          </select>
          <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
        </div>
      </div>
      <ol id="ap-timeline" class="ap-timeline" aria-label="Activities, newest first"></ol>
      <div id="ap-activity-loading" aria-label="Loading provider activity" aria-busy="true" hidden>
        <?php for ($event = 0; $event < 4; $event++): ?>
          <div class="an-skeleton-row" aria-hidden="true">
            <span class="an-skel an-skel-dot"></span>
            <div class="an-skel-body">
              <span class="an-skel an-skel-title"></span>
              <span class="an-skel an-skel-desc"></span>
              <span class="an-skel an-skel-meta"></span>
            </div>
          </div>
        <?php endfor; ?>
      </div>
      <div class="an-state-box" id="ap-activity-empty" hidden>
        <span class="an-state-icon" aria-hidden="true"><i data-lucide="history"></i></span>
        <h3 class="an-state-title">No Activity Yet</h3>
        <p class="an-state-desc">Meaningful provider events will appear here as they occur.</p>
      </div>
      <div class="an-state-box is-error" id="ap-activity-error" role="alert" hidden>
        <h3 class="an-state-title">Could not load activity</h3>
        <p class="an-state-desc">Provider activity is temporarily unavailable. Please try again.</p>
        <button type="button" class="btn btn-glass an-btn-sm" id="ap-activity-retry">Retry</button>
      </div>
      <p class="sr-only" role="status" id="ap-activity-count"></p>
      <button type="button" class="btn btn-glass an-btn-sm" id="ap-load-more" aria-controls="ap-timeline" hidden>Load More</button>
    </div>
  </div>
</div>
