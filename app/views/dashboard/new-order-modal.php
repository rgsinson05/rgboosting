<?php

declare(strict_types=1);

/**
 * Confirmation Modal for Frontend New Order Preview
 */
?>
<div class="dash-modal-backdrop" id="confirm-order-modal-backdrop" hidden>
  <div
    class="dash-modal glass-panel no-confirm-modal"
    id="confirm-order-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
    aria-describedby="confirm-modal-subtitle"
    tabindex="-1"
  >
    <div class="dash-modal-header">
      <div class="dash-modal-heading">
        <span class="dash-modal-eyebrow">Order Review</span>
        <h2 class="dash-modal-title no-confirm-title" id="confirm-modal-title">
          Confirm Your Order
        </h2>
        <p class="no-confirm-subtitle" id="confirm-modal-subtitle">
          Review every detail below before confirming your preview order.
        </p>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        id="confirm-modal-close"
        aria-label="Close confirmation dialog"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="dash-modal-body">
      <div class="modal-service-banner">
        <div class="no-modal-banner-copy">
          <p class="modal-service-cat" id="confirm-modal-platform">Instagram</p>
          <p class="modal-service-name" id="confirm-modal-service">Instagram Followers</p>
        </div>
        <span class="modal-amount-chip" id="confirm-modal-total">₱0.00</span>
      </div>

      <dl class="modal-detail-grid">
        <div class="modal-detail-item">
          <dt>Quantity</dt>
          <dd id="confirm-modal-quantity">0</dd>
        </div>
        <div class="modal-detail-item">
          <dt>Rate per 1,000</dt>
          <dd id="confirm-modal-rate">₱0.00</dd>
        </div>
        <div class="modal-detail-item modal-detail-full">
          <dt>Target Link</dt>
          <dd class="modal-link-value" id="confirm-modal-link">—</dd>
        </div>
      </dl>

      <div class="no-modal-notice" role="note">
        <i data-lucide="info" aria-hidden="true"></i>
        <span>
          Frontend preview only — confirming displays a local success confirmation without submitting a real order or deducting funds.
        </span>
      </div>
    </div>

    <div class="dash-modal-footer">
      <button type="button" class="btn btn-glass" id="confirm-modal-cancel">
        <span>Cancel</span>
      </button>
      <button type="button" class="btn btn-primary" id="confirm-modal-submit">
        <i data-lucide="check-circle-2" aria-hidden="true"></i>
        <span>Confirm Order</span>
      </button>
    </div>
  </div>
</div>
