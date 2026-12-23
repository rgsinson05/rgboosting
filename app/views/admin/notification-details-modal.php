<?php

declare(strict_types=1);

/**
 * RG Boosting — Reusable Admin Notification Details Modal.
 *
 * Shared verbatim by the Notifications Page (/admin/notifications.php) and the
 * global header notification bell across all admin pages. Controlled by
 * /js/admin-notification-details.js.
 */
?>
<!-- ======================================================================
     MODAL: Notification Details Modal (Reusable across Page & Bell)
     ====================================================================== -->
<div class="an-modal-backdrop" id="an-details-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel"
    id="an-details-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="an-dm-modal-title"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <div class="an-modal-eyebrow-row">
          <span class="dash-modal-eyebrow" id="an-dm-modal-title">Notification Details</span>
          <span class="an-marked-read-pill" id="an-dm-read-notice" hidden>
            <i data-lucide="check" aria-hidden="true"></i>
            <span>Marked as read</span>
          </span>
        </div>
        <h2 class="an-modal-title" id="an-dm-heading">Notification</h2>
        <div class="an-modal-badges" id="an-dm-badges"></div>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        data-an-close-details
        aria-label="Close notification details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <section class="an-detail-overview" aria-label="Notification overview">
        <p class="an-detail-desc" id="an-dm-description"></p>
        <dl class="an-kv-grid an-kv-grid-compact">
          <div class="an-kv-item">
            <dt class="an-kv-label">Provider</dt>
            <dd class="an-kv-value" id="an-dm-provider">—</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Received</dt>
            <dd class="an-kv-value" id="an-dm-received">—</dd>
          </div>
        </dl>
      </section>

      <div id="an-dm-category-slot"></div>
    </div>

    <div class="an-modal-foot">
      <div class="an-modal-foot-actions" id="an-dm-footer-actions"></div>
      <button type="button" class="btn btn-primary an-btn-sm" data-an-close-details>
        Close
      </button>
    </div>
  </div>
</div>
