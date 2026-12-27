<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];
$csrfToken = $ctx['csrfToken'];

// Reuse shared dashboard shell context (customer, balance & notifications)
$dashboard = rg_dashboard_mock_data($user);
$customer = $dashboard['customer'];
$balance = $dashboard['balance'];

// Active navigation metadata consumed by shared sidebar, navbar & mobile nav
$activeNavKey = 'settings';
$navbarPageTitle = 'Settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Settings | RG Boosting</title>
  <meta name="description" content="Manage your RG Boosting account password and security settings." />
  <meta name="theme-color" content="#070B14" />
  <?php require RG_APP . '/views/theme/head-init.php'; ?>
  <meta name="csrf-token" content="<?= rg_e($csrfToken) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
  <link rel="stylesheet" href="/css/account-settings.css" />
  <link rel="stylesheet" href="/css/theme.css" />

  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/theme.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/dashboard.js" defer></script>
  <script src="/js/account-settings.js" defer></script>
</head>
<body class="dash-page acct-page">
  <a class="skip-link" href="#settings-main">Skip to settings content</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Application Frame: Shared Floating Glass Sidebar + Main Workspace -->
  <div class="dash-app" id="dash-app">
    <?php require RG_APP . '/views/dashboard/sidebar.php'; ?>

    <div class="dash-workspace">
      <?php require RG_APP . '/views/dashboard/navbar.php'; ?>

      <main id="settings-main" class="dash-main">
        <div class="dash-content acct-content">
          <div class="acct-page-heading">
            <span class="dash-welcome-eyebrow">Preferences</span>
            <h1 class="acct-page-title">Settings</h1>
            <p class="acct-page-subtitle">Manage your account password and security options.</p>
          </div>

          <div class="acct-center-wrap">
            <section class="acct-settings-card glass-panel" aria-labelledby="acct-security-title">
              <div class="acct-security-row">
                <div class="acct-security-info">
                  <span class="acct-security-icon" aria-hidden="true">
                    <i data-lucide="shield-check"></i>
                  </span>
                  <div class="acct-security-copy">
                    <h2 class="acct-security-title" id="acct-security-title">Security &amp; Password</h2>
                    <p class="acct-security-desc">Manage your account password and security.</p>
                  </div>
                </div>

                <button
                  type="button"
                  class="btn btn-primary acct-security-btn"
                  id="acct-change-password-btn"
                  aria-haspopup="dialog"
                  aria-controls="acct-password-modal"
                  aria-expanded="false"
                >
                  <i data-lucide="key-round" aria-hidden="true"></i>
                  <span>Change Password</span>
                </button>
              </div>

              <div class="acct-settings-divider" role="separator"></div>

              <p class="acct-demo-note">
                <i data-lucide="info" aria-hidden="true"></i>
                <span>Frontend preview only. Submitting the password form simulates validation and does not actually change your account password.</span>
              </p>
            </section>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Centered Change Password Modal -->
  <div class="acct-modal-backdrop" id="acct-password-backdrop" aria-hidden="true">
    <div
      class="acct-modal glass-panel"
      id="acct-password-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="acct-password-modal-title"
      aria-describedby="acct-password-modal-desc"
      tabindex="-1"
    >
      <button
        type="button"
        class="dash-modal-close acct-modal-close"
        id="acct-password-close"
        aria-label="Close change password modal"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>

      <div class="acct-modal-header">
        <span class="dash-modal-eyebrow">Security</span>
        <h2 class="acct-modal-title" id="acct-password-modal-title">Change Password</h2>
        <p class="acct-modal-subtitle" id="acct-password-modal-desc">Choose a strong password that meets every requirement below.</p>
      </div>

      <form class="acct-form" id="acct-password-form" method="post" autocomplete="off" novalidate>
        <div class="acct-field">
          <label class="acct-label" for="pw-current">Current Password</label>
          <div class="acct-input-wrap">
            <input
              type="password"
              id="pw-current"
              name="current_password"
              class="acct-input has-toggle"
              placeholder="Enter current password"
              autocomplete="current-password"
              required
              aria-describedby="pw-current-error"
            />
            <button
              type="button"
              class="acct-pw-toggle"
              data-toggle-password="pw-current"
              aria-label="Show password"
              aria-pressed="false"
            >
              <i data-lucide="eye" class="icon-show" aria-hidden="true"></i>
              <i data-lucide="eye-off" class="icon-hide" aria-hidden="true"></i>
            </button>
          </div>
          <p class="acct-field-error" id="pw-current-error" role="alert" hidden></p>
        </div>

        <div class="acct-field">
          <label class="acct-label" for="pw-new">New Password</label>
          <div class="acct-input-wrap">
            <input
              type="password"
              id="pw-new"
              name="new_password"
              class="acct-input has-toggle"
              placeholder="Enter new password"
              autocomplete="new-password"
              required
              aria-describedby="pw-new-error pw-checklist"
            />
            <button
              type="button"
              class="acct-pw-toggle"
              data-toggle-password="pw-new"
              aria-label="Show password"
              aria-pressed="false"
            >
              <i data-lucide="eye" class="icon-show" aria-hidden="true"></i>
              <i data-lucide="eye-off" class="icon-hide" aria-hidden="true"></i>
            </button>
          </div>
          <p class="acct-field-error" id="pw-new-error" role="alert" hidden></p>
        </div>

        <!-- Live Password Strength Indicator -->
        <div class="acct-strength-box" id="pw-strength-box" aria-live="polite">
          <div class="acct-strength-head">
            <span class="acct-strength-title">Password Strength</span>
            <span class="acct-strength-label" id="pw-strength-label">—</span>
          </div>
          <div class="acct-strength-track" aria-hidden="true">
            <div class="acct-strength-bar" id="pw-strength-bar"></div>
          </div>
        </div>

        <!-- Live Password Requirements Checklist -->
        <ul class="acct-checklist" id="pw-checklist" aria-label="Password requirements">
          <li class="acct-req-item" data-pw-req="length">
            <span class="acct-req-icon" aria-hidden="true"><i data-lucide="check"></i></span>
            <span>Minimum 8 characters</span>
          </li>
          <li class="acct-req-item" data-pw-req="upper">
            <span class="acct-req-icon" aria-hidden="true"><i data-lucide="check"></i></span>
            <span>At least 1 uppercase letter</span>
          </li>
          <li class="acct-req-item" data-pw-req="lower">
            <span class="acct-req-icon" aria-hidden="true"><i data-lucide="check"></i></span>
            <span>At least 1 lowercase letter</span>
          </li>
          <li class="acct-req-item" data-pw-req="number">
            <span class="acct-req-icon" aria-hidden="true"><i data-lucide="check"></i></span>
            <span>At least 1 number</span>
          </li>
          <li class="acct-req-item" data-pw-req="special">
            <span class="acct-req-icon" aria-hidden="true"><i data-lucide="check"></i></span>
            <span>At least 1 special character</span>
          </li>
        </ul>

        <div class="acct-field">
          <label class="acct-label" for="pw-confirm">Confirm New Password</label>
          <div class="acct-input-wrap">
            <input
              type="password"
              id="pw-confirm"
              name="confirm_password"
              class="acct-input has-toggle"
              placeholder="Re-enter new password"
              autocomplete="new-password"
              required
              aria-describedby="pw-confirm-error"
            />
            <button
              type="button"
              class="acct-pw-toggle"
              data-toggle-password="pw-confirm"
              aria-label="Show password"
              aria-pressed="false"
            >
              <i data-lucide="eye" class="icon-show" aria-hidden="true"></i>
              <i data-lucide="eye-off" class="icon-hide" aria-hidden="true"></i>
            </button>
          </div>
          <p class="acct-field-error" id="pw-confirm-error" role="alert" hidden></p>
        </div>

        <p class="acct-modal-note">
          <i data-lucide="shield-alert" aria-hidden="true"></i>
          <span>Demo simulation only: passwords are never stored, logged, or sent to the server, and your real password is not changed.</span>
        </p>

        <div class="acct-modal-actions">
          <button type="button" class="btn btn-glass" id="acct-password-cancel">Cancel</button>
          <button type="submit" class="btn btn-primary" id="acct-password-submit" disabled aria-disabled="true">
            <i data-lucide="lock" aria-hidden="true"></i>
            <span>Update Password</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
