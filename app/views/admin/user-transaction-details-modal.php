<?php

declare(strict_types=1);

/**
 * RG Boosting — Read-only Transaction Details Modal for Admin User Details -> Transactions tab.
 * Reuses the existing .an-modal layout and Orders Details modal structure.
 */
?>
<div class="an-modal-backdrop" id="aut-details-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel aut-modal"
    id="aut-details-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="aut-dm-title"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <span class="dash-modal-eyebrow">Transaction Details</span>
        <div class="aut-modal-title-row">
          <h2 class="an-modal-title aut-mono" id="aut-dm-title">&mdash;</h2>
          <span id="aut-dm-head-type"></span>
        </div>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        data-aut-close-modal
        aria-label="Close transaction details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <section class="an-detail-section aut-modal-section-first" aria-labelledby="aut-dm-info-heading">
        <h3 class="an-detail-section-title" id="aut-dm-info-heading">
          <i data-lucide="receipt" aria-hidden="true"></i>
          <span>Transaction Information</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item">
            <dt class="an-kv-label">Transaction ID</dt>
            <dd class="an-kv-value aut-mono" id="aut-dm-txn-id">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Type</dt>
            <dd class="an-kv-value" id="aut-dm-type">&mdash;</dd>
          </div>
        </dl>
      </section>

      <section class="an-detail-section" aria-labelledby="aut-dm-details-heading">
        <h3 class="an-detail-section-title" id="aut-dm-details-heading">
          <i data-lucide="file-text" aria-hidden="true"></i>
          <span>Transaction Details</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item aut-kv-full">
            <dt class="an-kv-label">Description</dt>
            <dd class="an-kv-value" id="aut-dm-description">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Amount</dt>
            <dd class="an-kv-value aut-mono aut-dm-amount" id="aut-dm-amount">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Payment Method</dt>
            <dd class="an-kv-value" id="aut-dm-payment-method">&mdash;</dd>
          </div>
        </dl>
      </section>

      <section class="an-detail-section" aria-labelledby="aut-dm-wallet-heading">
        <h3 class="an-detail-section-title" id="aut-dm-wallet-heading">
          <i data-lucide="wallet" aria-hidden="true"></i>
          <span>Wallet Information</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item">
            <dt class="an-kv-label">Balance Before</dt>
            <dd class="an-kv-value aut-mono" id="aut-dm-balance-before">&mdash;</dd>
          </div>
          <div class="an-kv-item">
            <dt class="an-kv-label">Balance After</dt>
            <dd class="an-kv-value aut-mono" id="aut-dm-balance-after">&mdash;</dd>
          </div>
        </dl>
      </section>

      <section class="an-detail-section" aria-labelledby="aut-dm-date-heading">
        <h3 class="an-detail-section-title" id="aut-dm-date-heading">
          <i data-lucide="calendar-clock" aria-hidden="true"></i>
          <span>Date Information</span>
        </h3>
        <dl class="an-kv-grid">
          <div class="an-kv-item">
            <dt class="an-kv-label">Transaction Date</dt>
            <dd class="an-kv-value" id="aut-dm-date">&mdash;</dd>
          </div>
        </dl>
      </section>
    </div>

    <div class="an-modal-foot aut-modal-foot">
      <button type="button" class="btn btn-primary an-btn-sm" data-aut-close-modal>
        Close
      </button>
    </div>
  </div>
</div>
