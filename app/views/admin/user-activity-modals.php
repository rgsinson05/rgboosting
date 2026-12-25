<?php

declare(strict_types=1);

/**
 * RG Boosting — Modals for Admin User Details -> Account Activity tab:
 *   1. Minimal Activity Details Modal
 *   2. Suspend Customer Account Confirmation Modal
 *   3. Reactivate Customer Account Confirmation Modal
 *
 * Reuses existing .an-modal layout and styling.
 */
?>
<!-- 1. Activity Details Modal (intentionally minimal) -->
<div class="an-modal-backdrop" id="aua-details-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel aua-modal"
    id="aua-details-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="aua-dm-title"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <h2 class="an-modal-title" id="aua-dm-title">Activity Details</h2>
      </div>

      <button
        type="button"
        class="dash-modal-close"
        data-aua-close-modal="details"
        aria-label="Close activity details"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <dl class="an-kv-grid aua-details-grid">
        <div class="an-kv-item">
          <dt class="an-kv-label">Activity</dt>
          <dd class="an-kv-value" id="aua-dm-activity">&mdash;</dd>
        </div>
        <div class="an-kv-item">
          <dt class="an-kv-label">Date</dt>
          <dd class="an-kv-value" id="aua-dm-date">&mdash;</dd>
        </div>
        <div class="an-kv-item aua-kv-full">
          <dt class="an-kv-label">Description</dt>
          <dd class="an-kv-value" id="aua-dm-description">&mdash;</dd>
        </div>
        <div class="an-kv-item aua-kv-full aua-reason-item" id="aua-dm-reason-wrap" hidden>
          <dt class="an-kv-label">Suspension Reason</dt>
          <dd class="an-kv-value aua-reason-text" id="aua-dm-reason"></dd>
        </div>
      </dl>
    </div>

    <div class="an-modal-foot aua-modal-foot">
      <button type="button" class="btn btn-primary an-btn-sm" data-aua-close-modal="details">
        Close
      </button>
    </div>
  </div>
</div>

<!-- 2. Suspend Customer Account Confirmation Modal -->
<div class="an-modal-backdrop" id="aua-suspend-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel an-modal-sm aua-confirm-modal"
    id="aua-suspend-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="aua-suspend-title"
    aria-describedby="aua-suspend-desc"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <h2 class="an-modal-title" id="aua-suspend-title">Suspend Customer Account</h2>
      </div>
      <button
        type="button"
        class="dash-modal-close"
        data-aua-close-modal="suspend"
        aria-label="Close suspend account dialog"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <form id="aua-suspend-form" novalidate>
      <div class="an-modal-body">
        <p class="aua-confirm-desc" id="aua-suspend-desc">
          The customer will lose access to their account while it is suspended.
        </p>

        <div class="aua-field">
          <label class="aua-field-label" for="aua-suspension-reason">Suspension Reason</label>
          <textarea
            id="aua-suspension-reason"
            class="an-input aua-textarea"
            rows="4"
            placeholder="Enter suspension reason..."
            aria-describedby="aua-suspension-error"
            aria-invalid="false"
            required
          ></textarea>
          <p class="aua-field-error" id="aua-suspension-error" role="alert" hidden></p>
        </div>
      </div>

      <div class="an-modal-foot aua-modal-foot-actions">
        <button type="button" class="btn btn-glass an-btn-sm" data-aua-close-modal="suspend">
          Cancel
        </button>
        <button type="submit" class="btn aua-btn-danger an-btn-sm" id="aua-suspend-confirm">
          Suspend Account
        </button>
      </div>
    </form>
  </div>
</div>

<!-- 3. Reactivate Customer Account Confirmation Modal -->
<div class="an-modal-backdrop" id="aua-reactivate-backdrop" aria-hidden="true">
  <div
    class="an-modal glass-panel an-modal-sm aua-confirm-modal"
    id="aua-reactivate-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="aua-reactivate-title"
    aria-describedby="aua-reactivate-desc"
    tabindex="-1"
  >
    <div class="an-modal-head">
      <div class="an-modal-head-copy">
        <h2 class="an-modal-title" id="aua-reactivate-title">Reactivate Customer Account?</h2>
      </div>
      <button
        type="button"
        class="dash-modal-close"
        data-aua-close-modal="reactivate"
        aria-label="Close reactivate account dialog"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="an-modal-body">
      <p class="aua-confirm-desc" id="aua-reactivate-desc">
        Are you sure you want to restore this customer's account access?
      </p>
    </div>

    <div class="an-modal-foot aua-modal-foot-actions">
      <button type="button" class="btn btn-glass an-btn-sm" data-aua-close-modal="reactivate">
        Cancel
      </button>
      <button type="button" class="btn aua-btn-success an-btn-sm" id="aua-reactivate-confirm">
        Reactivate Account
      </button>
    </div>
  </div>
</div>
