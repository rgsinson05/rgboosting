<?php

declare(strict_types=1);

/**
 * RG Boosting — Read-only Order Details Modal for Admin User Details -> Orders tab.
 * Reuses the existing .an-modal layout and styling conventions.
 */
?>
<div class="an-modal-backdrop" id="auo-details-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel auo-modal"
    id="auo-details-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="auo-dm-title"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <span class="dash-modal-eyebrow">Order Details</span>
        <div class="auo-modal-title-row">
          <h2 class="an-modal-title auo-mono" id="auo-dm-title">&mdash;</h2>
          <span id="auo-dm-head-status"></span>
        </div>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        data-auo-close-modal
        aria-label="Close order details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <section class="an-detail-section auo-modal-section-first" aria-labelledby="auo-dm-info-heading">
        <h3 class="an-detail-section-title" id="auo-dm-info-heading">
          <i data-lucide="shopping-bag" aria-hidden="true"></i>
          <span>Order Information</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item">
            <dt class="an-kv-label">Order ID</dt>
            <dd class="an-kv-value auo-mono" id="auo-dm-order-id">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Service ID</dt>
            <dd class="an-kv-value auo-mono" id="auo-dm-service-id">&mdash;</dd>
          </div>
          <div class="an-kv-item auo-kv-full">
            <dt class="an-kv-label">Service Name</dt>
            <dd class="an-kv-value" id="auo-dm-service-name">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Order Status</dt>
            <dd class="an-kv-value" id="auo-dm-status">&mdash;</dd>
          </div>
        </dl>
      </section>

      <section class="an-detail-section" aria-labelledby="auo-dm-details-heading">
        <h3 class="an-detail-section-title" id="auo-dm-details-heading">
          <i data-lucide="list-checks" aria-hidden="true"></i>
          <span>Order Details</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item auo-kv-full">
            <dt class="an-kv-label">Link / Target</dt>
            <dd class="an-kv-value auo-target-row">
              <span class="auo-target-text" id="auo-dm-target">&mdash;</span>
              <button
                type="button"
                class="btn btn-glass an-btn-sm auo-copy-btn"
                id="auo-dm-copy-target"
                aria-label="Copy Link / Target"
              >
                <i data-lucide="copy" aria-hidden="true"></i>
                <span>Copy</span>
              </button>
            </dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Quantity</dt>
            <dd class="an-kv-value auo-mono" id="auo-dm-quantity">&mdash;</dd>
          </div>
        </dl>
      </section>

      <section class="an-detail-section" aria-labelledby="auo-dm-dates-heading">
        <h3 class="an-detail-section-title" id="auo-dm-dates-heading">
          <i data-lucide="calendar-clock" aria-hidden="true"></i>
          <span>Dates</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item">
            <dt class="an-kv-label">Order Date</dt>
            <dd class="an-kv-value" id="auo-dm-order-date">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Last Updated</dt>
            <dd class="an-kv-value" id="auo-dm-last-updated">&mdash;</dd>
          </div>
        </dl>
      </section>
    </div>

    <div class="an-modal-foot auo-modal-foot">
      <button type="button" class="btn btn-primary an-btn-sm" data-auo-close-modal>
        Close
      </button>
    </div>
  </div>
</div>
