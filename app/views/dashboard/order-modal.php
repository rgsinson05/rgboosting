<?php

declare(strict_types=1);

/**
 * Order Details Modal
 */
?>
<div class="dash-modal-backdrop" id="order-modal-backdrop" hidden>
  <div
    class="dash-modal glass-panel"
    id="order-details-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-order-title"
    tabindex="-1"
  >
    <div class="dash-modal-header">
      <div class="dash-modal-heading">
        <span class="dash-modal-eyebrow">Order Overview</span>
        <div class="dash-modal-id-row">
          <h2 class="dash-modal-title" id="modal-order-title">#RG10281</h2>
          <span class="status-badge status-processing" id="modal-order-status">
            <span class="status-dot" aria-hidden="true"></span>
            <span id="modal-order-status-text">Processing</span>
          </span>
        </div>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        id="order-modal-close"
        aria-label="Close order details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="dash-modal-body">
      <div class="modal-service-banner">
        <div>
          <p class="modal-service-name" id="modal-order-service">Instagram Followers</p>
          <p class="modal-service-cat" id="modal-order-category">Followers · High Retention</p>
        </div>
        <span class="modal-amount-chip" id="modal-order-amount">₱20.00</span>
      </div>

      <dl class="modal-detail-grid">
        <div class="modal-detail-item">
          <dt>Quantity</dt>
          <dd id="modal-order-quantity">1,000</dd>
        </div>
        <div class="modal-detail-item">
          <dt>Date Placed</dt>
          <dd id="modal-order-date">Dec 22, 2026 · 06:30 AM</dd>
        </div>
        <div class="modal-detail-item">
          <dt>Start Count</dt>
          <dd id="modal-order-start">4,820</dd>
        </div>
        <div class="modal-detail-item">
          <dt>Remains</dt>
          <dd id="modal-order-remains">340</dd>
        </div>
        <div class="modal-detail-item modal-detail-full">
          <dt>Target Link</dt>
          <dd class="modal-link-value" id="modal-order-link">https://instagram.com/rg.creator.ph</dd>
        </div>
      </dl>
    </div>

    <div class="dash-modal-footer">
      <button type="button" class="btn btn-glass" id="modal-copy-id-btn">
        <i data-lucide="copy" aria-hidden="true"></i>
        <span>Copy Order ID</span>
      </button>
      <button type="button" class="btn btn-primary" id="order-modal-done">
        <span>Close</span>
      </button>
    </div>
  </div>
</div>
