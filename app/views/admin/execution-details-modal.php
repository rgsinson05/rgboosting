<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Execution Details & Error Inspection Modal.
 *
 * Reuses existing .an-modal / .an-kv-grid styling conventions from the
 * Notification Details Modal. Controlled by /js/admin-background-jobs.js.
 */
?>
<div class="an-modal-backdrop" id="abj-exec-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel abj-exec-modal"
    id="abj-exec-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="abj-em-heading"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <div class="an-modal-eyebrow-row">
          <span class="dash-modal-eyebrow">Execution Details</span>
        </div>
        <h2 class="an-modal-title abj-mono" id="abj-em-heading">Execution</h2>
        <div class="an-modal-badges" id="abj-em-badges"></div>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        data-abj-close-modal
        aria-label="Close execution details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <dl class="an-kv-grid">
        <div class="an-kv-item">
          <dt class="an-kv-label">Execution ID</dt>
          <dd class="an-kv-value abj-mono" id="abj-em-id">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Job Name</dt>
          <dd class="an-kv-value" id="abj-em-job">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Started At</dt>
          <dd class="an-kv-value abj-mono" id="abj-em-started">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Completed At</dt>
          <dd class="an-kv-value abj-mono" id="abj-em-completed">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Duration</dt>
          <dd class="an-kv-value abj-mono" id="abj-em-duration">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Execution Result</dt>
          <dd class="an-kv-value abj-kv-badge" id="abj-em-result">&mdash;</dd>
        </div>
      </dl>

      <div class="abj-em-metrics" aria-label="Item counts">
        <div class="an-kv-item">
          <span class="an-kv-label">Processed</span>
          <span class="an-kv-value abj-mono abj-em-num" id="abj-em-processed">0</span>
        </div>
        <div class="an-kv-item">
          <span class="an-kv-label">Successful</span>
          <span class="an-kv-value abj-mono abj-em-num abj-num-success" id="abj-em-successful">0</span>
        </div>
        <div class="an-kv-item">
          <span class="an-kv-label">Failed</span>
          <span class="an-kv-value abj-mono abj-em-num abj-num-failed" id="abj-em-failed">0</span>
        </div>
      </div>

      <p class="abj-modal-outcome-note" id="abj-em-outcome-note"></p>

      <!-- Failure / Error Section (shown only when an error exists) -->
      <section class="an-detail-section abj-em-error-section" id="abj-em-error-section" hidden>
        <div class="an-detail-section-head">
          <h3 class="an-detail-section-title abj-error-heading">
            <i data-lucide="alert-triangle" aria-hidden="true"></i>
            <span>Error &amp; Failure Information</span>
          </h3>
          <span class="an-detail-section-pill abj-mono" id="abj-em-error-code" hidden></span>
        </div>

        <div class="abj-error-callout">
          <i data-lucide="circle-alert" aria-hidden="true"></i>
          <div>
            <span class="abj-error-callout-title">Error Message</span>
            <p id="abj-em-error-message">&mdash;</p>
          </div>
        </div>

        <dl class="an-kv-grid" id="abj-em-failure-meta">
          <div class="an-kv-item">
            <dt class="an-kv-label">Trigger Source</dt>
            <dd class="an-kv-value" id="abj-em-trigger">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Affected Orders / Scope</dt>
            <dd class="an-kv-value abj-mono" id="abj-em-affected">&mdash;</dd>
          </div>
          <div class="an-kv-item abj-kv-span-full">
            <dt class="an-kv-label">Context</dt>
            <dd class="an-kv-value abj-kv-normal" id="abj-em-context">&mdash;</dd>
          </div>
        </dl>
      </section>
    </div>

    <div class="an-modal-foot">
      <div class="an-modal-foot-actions">
        <a href="/admin/background-jobs.php" class="btn btn-glass an-btn-sm" id="abj-em-view-job-link">
          <i data-lucide="workflow" aria-hidden="true"></i>
          <span>View Job Details</span>
        </a>
      </div>
      <button type="button" class="btn btn-primary an-btn-sm" data-abj-close-modal>
        Close
      </button>
    </div>
  </div>
</div>
