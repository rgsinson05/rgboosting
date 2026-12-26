<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Dedicated Job Details View Partial.
 *
 * Included inside public/admin/background-jobs.php and toggled when ?job=<id>
 * is present. All values are hydrated from the frontend mock store.
 */
?>
<div class="adm-content abj-details" id="abj-details" <?= $showDetails ? '' : 'hidden' ?>>
  <div class="adm-section-head abj-details-nav">
    <a class="abj-back" id="abj-back" href="/admin/background-jobs.php">
      <i data-lucide="arrow-left" aria-hidden="true"></i>
      <span>Back to Background Jobs</span>
    </a>
    <span class="abj-preview-note">
      <i data-lucide="flask-conical" aria-hidden="true"></i>
      <span>Mock data preview — read-only monitoring</span>
    </span>
  </div>

  <!-- Loading Skeleton for Job Details -->
  <div class="adm-content" id="abj-details-loading" aria-busy="true" aria-label="Loading job details">
    <div class="an-skel-body" aria-hidden="true">
      <span class="an-skel an-skel-pill"></span>
      <span class="an-skel an-skel-title"></span>
      <span class="an-skel an-skel-meta"></span>
    </div>
    <div class="abj-kpi-grid" aria-hidden="true">
      <?php for ($i = 0; $i < 4; $i++): ?>
        <div class="adm-kpi-card glass-panel">
          <span class="an-skel an-skel-pill"></span>
          <span class="an-skel an-skel-title"></span>
          <span class="an-skel an-skel-meta"></span>
        </div>
      <?php endfor; ?>
    </div>
    <div class="glass-panel abj-panel-pad" aria-hidden="true">
      <span class="an-skel an-skel-title"></span>
      <span class="an-skel an-skel-desc"></span>
      <span class="an-skel an-skel-meta"></span>
    </div>
  </div>

  <!-- Error / Not Found State -->
  <div class="an-state-box is-error glass-panel" id="abj-details-error" role="alert" hidden>
    <span class="an-state-icon" aria-hidden="true">
      <i data-lucide="triangle-alert"></i>
    </span>
    <h1 class="an-state-title" id="abj-details-error-title">Job Details Unavailable</h1>
    <p class="an-state-desc" id="abj-details-error-desc">
      We couldn't load monitoring information for this background job. Job health is unavailable until data is restored.
    </p>
    <div class="abj-state-actions">
      <button type="button" class="btn btn-primary an-btn-sm" data-abj-retry>
        <i data-lucide="refresh-cw" aria-hidden="true"></i>
        <span>Retry</span>
      </button>
      <a href="/admin/background-jobs.php" class="btn btn-glass an-btn-sm" data-abj-return>
        <i data-lucide="arrow-left" aria-hidden="true"></i>
        <span>Back to Background Jobs</span>
      </a>
    </div>
  </div>

  <!-- Hydrated 5-Section Job Details Content -->
  <div class="adm-content" id="abj-details-content" hidden>
    <!-- Job Header -->
    <header class="abj-details-header">
      <div class="abj-details-title-row">
        <div class="adm-heading-copy">
          <span class="dash-welcome-eyebrow">Job Details</span>
          <h1 class="adm-page-title" id="abj-d-name" tabindex="-1">Background Job</h1>
        </div>
        <div id="abj-d-health-badge"></div>
      </div>
      <p class="adm-page-subtitle" id="abj-d-description"></p>
    </header>

    <!-- Section 1: Job Information -->
    <section class="glass-panel abj-section-card" aria-labelledby="abj-sec-info-title">
      <div class="abj-section-card-head">
        <div>
          <h2 class="adm-section-title" id="abj-sec-info-title">Job Information</h2>
          <p class="adm-section-subtitle">Configuration, trigger behavior, and current health assessment.</p>
        </div>
      </div>

      <dl class="abj-info-grid">
        <div class="an-kv-item">
          <dt class="an-kv-label">Job Name</dt>
          <dd class="an-kv-value" id="abj-d-info-name">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Job Type</dt>
          <dd class="an-kv-value" id="abj-d-info-type">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Current Health</dt>
          <dd class="an-kv-value abj-kv-badge" id="abj-d-info-health">&mdash;</dd>
        </div>
        <div class="an-kv-item" id="abj-d-schedule-wrap">
          <dt class="an-kv-label">Schedule</dt>
          <dd class="an-kv-value" id="abj-d-info-schedule">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Last Execution</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-info-last">&mdash;</dd>
        </div>
        <div class="an-kv-item" id="abj-d-next-wrap">
          <dt class="an-kv-label">Next Execution</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-info-next">&mdash;</dd>
        </div>
        <div class="an-kv-item abj-kv-span-full">
          <dt class="an-kv-label">Description</dt>
          <dd class="an-kv-value abj-kv-normal" id="abj-d-info-desc">&mdash;</dd>
        </div>
      </dl>

      <div class="abj-context-note" id="abj-d-health-explanation">
        <i data-lucide="info" aria-hidden="true"></i>
        <p id="abj-d-health-note-text">
          Job health summarizes recent execution behavior and stays separate from individual execution outcomes.
        </p>
      </div>
    </section>

    <!-- Section 2: Execution Statistics -->
    <section class="adm-section" aria-labelledby="abj-sec-stats-title">
      <div class="adm-section-head">
        <div>
          <h2 class="adm-section-title" id="abj-sec-stats-title">Execution Statistics</h2>
          <p class="adm-section-subtitle">
            Derived from all recorded executions belonging to this job. Success rate counts fully completed runs.
          </p>
        </div>
      </div>

      <div class="abj-kpi-grid">
        <article class="adm-kpi-card glass-panel abj-kpi-card">
          <div class="adm-kpi-top">
            <h3 class="adm-kpi-title">Total Executions</h3>
            <span class="stat-icon adm-icon-blue" aria-hidden="true"><i data-lucide="layers"></i></span>
          </div>
          <p class="adm-kpi-value" id="abj-d-stat-total">&mdash;</p>
          <p class="adm-kpi-note">Recorded runs for this job</p>
        </article>

        <article class="adm-kpi-card glass-panel abj-kpi-card">
          <div class="adm-kpi-top">
            <h3 class="adm-kpi-title">Successful Executions</h3>
            <span class="stat-icon adm-icon-success" aria-hidden="true"><i data-lucide="circle-check"></i></span>
          </div>
          <p class="adm-kpi-value" id="abj-d-stat-success">&mdash;</p>
          <p class="adm-kpi-note">Completed without errors</p>
        </article>

        <article class="adm-kpi-card glass-panel abj-kpi-card">
          <div class="adm-kpi-top">
            <h3 class="adm-kpi-title">Failed Executions</h3>
            <span class="stat-icon stat-icon-danger" aria-hidden="true"><i data-lucide="circle-x"></i></span>
          </div>
          <p class="adm-kpi-value" id="abj-d-stat-failed">&mdash;</p>
          <p class="adm-kpi-note" id="abj-d-stat-failed-note">Runs marked Failed</p>
        </article>

        <article class="adm-kpi-card glass-panel abj-kpi-card">
          <div class="adm-kpi-top">
            <h3 class="adm-kpi-title">Success Rate</h3>
            <span class="stat-icon adm-icon-cyan" aria-hidden="true"><i data-lucide="percent"></i></span>
          </div>
          <p class="adm-kpi-value" id="abj-d-stat-rate">&mdash;</p>
          <p class="adm-kpi-note" id="abj-d-stat-rate-note">Share of fully completed runs</p>
        </article>
      </div>
    </section>

    <!-- Section 3: Last Execution Details -->
    <section class="glass-panel abj-section-card" aria-labelledby="abj-sec-last-title">
      <div class="abj-section-card-head">
        <div>
          <h2 class="adm-section-title" id="abj-sec-last-title">Last Execution Details</h2>
          <p class="adm-section-subtitle">
            Snapshot of the most recent recorded execution. A single failed run does not automatically make a job Failing.
          </p>
        </div>
        <button type="button" class="btn btn-glass an-btn-sm" id="abj-d-last-inspect-btn" hidden>
          <i data-lucide="eye" aria-hidden="true"></i>
          <span>Inspect Execution</span>
        </button>
      </div>

      <div class="an-state-box abj-compact-empty" id="abj-d-last-empty" hidden>
        <span class="an-state-icon" aria-hidden="true"><i data-lucide="clock"></i></span>
        <h3 class="an-state-title">No executions recorded yet</h3>
        <p class="an-state-desc">This job has not executed yet, so no last execution details are available.</p>
      </div>

      <dl class="abj-last-grid" id="abj-d-last-grid" hidden>
        <div class="an-kv-item">
          <dt class="an-kv-label">Execution ID</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-last-id">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Result</dt>
          <dd class="an-kv-value abj-kv-badge" id="abj-d-last-result">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Started At</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-last-started">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Completed At</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-last-completed">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Duration</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-last-duration">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Processed</dt>
          <dd class="an-kv-value abj-mono" id="abj-d-last-processed">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Successful</dt>
          <dd class="an-kv-value abj-mono abj-num-success" id="abj-d-last-successful">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Failed</dt>
          <dd class="an-kv-value abj-mono abj-num-failed" id="abj-d-last-failed">&mdash;</dd>
        </div>
      </dl>

      <div class="abj-error-callout" id="abj-d-last-error-box" hidden>
        <i data-lucide="alert-circle" aria-hidden="true"></i>
        <div>
          <span class="abj-error-callout-title">Error reported in latest execution</span>
          <p id="abj-d-last-error-text"></p>
        </div>
      </div>
    </section>

    <!-- Section 4: Recent Execution History (Selected Job) -->
    <section class="an-panel glass-panel" aria-labelledby="abj-sec-history-title">
      <div class="abj-panel-head">
        <div>
          <h2 class="adm-section-title" id="abj-sec-history-title">Recent Execution History</h2>
          <p class="adm-section-subtitle">Click any execution record to inspect full timing and failure details.</p>
        </div>
        <span class="adm-period-pill" id="abj-d-history-count">0 executions</span>
      </div>

      <div class="an-state-box abj-compact-empty" id="abj-d-history-empty" hidden>
        <span class="an-state-icon" aria-hidden="true"><i data-lucide="history"></i></span>
        <h3 class="an-state-title">No execution history</h3>
        <p class="an-state-desc">Recorded executions for this job will appear here once triggered.</p>
      </div>

      <div class="abj-table-wrap" id="abj-d-history-table-wrap" hidden>
        <table class="adm-table abj-table" aria-label="Recent execution history for selected job">
          <thead>
            <tr>
              <th scope="col">Execution ID</th>
              <th scope="col">Started At</th>
              <th scope="col">Duration</th>
              <th scope="col" class="abj-col-num">Processed</th>
              <th scope="col" class="abj-col-num">Successful</th>
              <th scope="col" class="abj-col-num">Failed</th>
              <th scope="col">Result</th>
              <th scope="col" class="abj-col-action">Details</th>
            </tr>
          </thead>
          <tbody id="abj-d-history-tbody"></tbody>
        </table>
      </div>

      <div class="abj-mobile-cards" id="abj-d-history-cards" hidden></div>
    </section>

    <!-- Section 5: Recent Errors -->
    <section class="an-panel glass-panel" aria-labelledby="abj-sec-errors-title">
      <div class="abj-panel-head">
        <div>
          <h2 class="adm-section-title" id="abj-sec-errors-title">Recent Errors</h2>
          <p class="adm-section-subtitle">Errors reported by failed or partially failed executions for this job.</p>
        </div>
        <span class="adm-period-pill abj-pill-danger" id="abj-d-errors-count">0 errors</span>
      </div>

      <div class="an-state-box abj-compact-empty" id="abj-d-errors-empty" hidden>
        <span class="an-state-icon abj-icon-calm" aria-hidden="true"><i data-lucide="shield-check"></i></span>
        <h3 class="an-state-title">No recent errors</h3>
        <p class="an-state-desc">There are no recorded errors across this job's execution history.</p>
      </div>

      <ul class="abj-errors-list" id="abj-d-errors-list" role="list" hidden></ul>
    </section>
  </div>
</div>
