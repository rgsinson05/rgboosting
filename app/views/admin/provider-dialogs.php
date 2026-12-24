<?php

declare(strict_types=1);
?>
<dialog class="ap-dialog an-modal an-modal-sm" id="ap-add-dialog" aria-labelledby="ap-add-title">
  <div class="an-modal-head">
    <h2 class="an-modal-title" id="ap-add-title">Add Provider</h2>
    <button type="button" class="dash-modal-close" data-ap-dismiss aria-label="Close Add Provider">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>
  <form id="ap-form" method="dialog" autocomplete="off" novalidate>
    <div class="an-modal-body">
      <p class="ap-preview" data-ap-preview>
        <i data-lucide="flask-conical" aria-hidden="true"></i>
        Preview only. Use sample values. No credentials will be sent or saved.
      </p>
      <div class="ap-field">
        <label for="ap-provider-name">Provider Name</label>
        <input class="an-input" id="ap-provider-name" type="text" aria-describedby="ap-provider-name-error" required autofocus />
        <span class="ap-field-error" id="ap-provider-name-error" aria-live="polite"></span>
      </div>
      <div class="ap-field">
        <label for="ap-url">API URL</label>
        <input class="an-input" id="ap-url" type="url" inputmode="url" autocapitalize="off" spellcheck="false"
               placeholder="https://example.com" aria-describedby="ap-url-error" required />
        <span class="ap-field-error" id="ap-url-error" aria-live="polite"></span>
      </div>
      <div class="ap-field">
        <label for="ap-key">API Key</label>
        <div class="ap-secret">
          <input class="an-input" id="ap-key" type="password" autocomplete="off" autocapitalize="off" spellcheck="false"
                 aria-describedby="ap-key-error" required />
          <button type="button" id="ap-reveal" aria-label="Show API key" aria-controls="ap-key">
            <span><i data-lucide="eye" aria-hidden="true"></i></span>
            <span hidden><i data-lucide="eye-off" aria-hidden="true"></i></span>
          </button>
        </div>
        <span class="ap-field-error" id="ap-key-error" aria-live="polite"></span>
      </div>
      <p class="ap-message ap-error" role="alert" id="ap-add-error" hidden></p>
    </div>
    <div class="an-modal-foot">
      <button type="button" class="btn btn-glass an-btn-sm" data-ap-dismiss>Cancel</button>
      <button type="submit" class="btn btn-primary an-btn-sm" id="ap-submit" disabled>Save &amp; Test Connection</button>
    </div>
  </form>
  <div id="ap-add-result" hidden>
    <div class="an-state-box" role="status">
      <span class="an-state-icon" aria-hidden="true">
        <i data-lucide="circle-check"></i>
      </span>
      <h3 class="an-state-title" id="ap-result-title"></h3>
      <p class="an-state-desc" id="ap-result-message"></p>
    </div>
    <div class="an-modal-foot">
      <button type="button" class="btn btn-primary an-btn-sm" id="ap-done" data-ap-dismiss>Done</button>
    </div>
  </div>
</dialog>

<dialog class="ap-dialog an-modal an-modal-sm" id="ap-discard-dialog" aria-labelledby="ap-discard-title" aria-describedby="ap-discard-copy">
  <div class="an-modal-head">
    <h2 class="an-modal-title" id="ap-discard-title">Discard unsaved changes?</h2>
  </div>
  <div class="an-modal-body">
    <p class="an-confirm-text" id="ap-discard-copy">The provider details you entered will be cleared.</p>
  </div>
  <div class="an-modal-foot">
    <button type="button" class="btn btn-glass an-btn-sm" data-ap-dismiss autofocus>Keep Editing</button>
    <button type="button" class="btn ap-danger an-btn-sm" id="ap-discard">Discard</button>
  </div>
</dialog>

<dialog class="ap-dialog an-modal an-modal-sm" id="ap-control-dialog" aria-labelledby="ap-control-title" aria-describedby="ap-control-copy">
  <div class="an-modal-head">
    <h2 class="an-modal-title" id="ap-control-title"></h2>
    <button type="button" class="dash-modal-close" data-ap-dismiss aria-label="Close confirmation">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>
  <div class="an-modal-body" id="ap-control-copy">
    <div class="an-confirm-count-row">
      <span class="ap-name" id="ap-control-name"></span>
      <span class="an-confirm-count-value" id="ap-linked-count"></span>
    </div>
    <div class="adm-section" id="ap-deactivate-copy">
      <p class="an-confirm-text">All linked imported services will become inactive and be hidden from New Order. New assignments and service imports will stop.</p>
      <p class="an-confirm-text">The provider and its activity history will be retained. Reactivation will not automatically enable linked services.</p>
    </div>
    <div class="adm-section" id="ap-reactivate-copy">
      <p class="an-confirm-text">The server will test the provider API connection first. The provider will only become active after successful verification.</p>
      <p class="an-confirm-text">All linked services will remain inactive. Activate them individually in Services Management.</p>
    </div>
    <p class="an-confirm-text">Existing customer orders will remain untouched.</p>
    <p class="ap-preview" data-ap-preview>
      <i data-lucide="flask-conical" aria-hidden="true"></i>
      Preview only. No live services will change or be tested.
    </p>
    <p class="ap-caption" role="status" id="ap-control-wait" hidden></p>
    <p class="ap-message ap-error" role="alert" id="ap-control-error" hidden></p>
  </div>
  <div class="an-modal-foot">
    <button type="button" class="btn btn-glass an-btn-sm" data-ap-dismiss autofocus>Cancel</button>
    <button type="button" class="btn an-btn-sm" id="ap-confirm"></button>
  </div>
</dialog>
