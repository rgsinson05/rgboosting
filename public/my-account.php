<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';
require_once RG_APP . '/views/account/mock-data.php';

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

// Frontend-only mock account profile (no SQL or database mutations)
$account = rg_account_mock_data($user);

// Active navigation metadata consumed by shared sidebar, navbar & mobile nav
$activeNavKey = 'account';
$navbarPageTitle = 'My Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Account | RG Boosting</title>
  <meta name="description" content="View and update your RG Boosting account profile information." />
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
  <a class="skip-link" href="#account-main">Skip to account content</a>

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

      <main id="account-main" class="dash-main">
        <div class="dash-content acct-content">
          <div class="acct-page-heading">
            <span class="dash-welcome-eyebrow">Profile</span>
            <h1 class="acct-page-title">My Account</h1>
            <p class="acct-page-subtitle">View your profile details and keep your account information up to date.</p>
          </div>

          <div class="acct-center-wrap">
            <section class="acct-profile-card glass-panel" id="acct-profile-card" aria-labelledby="acct-username">
              <div class="acct-avatar-wrap">
                <div
                  class="acct-avatar"
                  id="acct-avatar"
                  aria-label="Account initials avatar"
                ><?= rg_e($account['initials']) ?></div>
              </div>

              <div class="acct-profile-identity">
                <h2 class="acct-profile-username" id="acct-username"><?= rg_e($account['username']) ?></h2>
                <p class="acct-profile-email" id="acct-email"><?= rg_e($account['email']) ?></p>
              </div>

              <dl class="acct-details-list">
                <div class="acct-detail-row">
                  <span class="acct-detail-icon" aria-hidden="true">
                    <i data-lucide="user"></i>
                  </span>
                  <div class="acct-detail-copy">
                    <dt class="acct-detail-label">Username</dt>
                    <dd class="acct-detail-value" id="acct-detail-username"><?= rg_e($account['username']) ?></dd>
                  </div>
                </div>

                <div class="acct-detail-row">
                  <span class="acct-detail-icon" aria-hidden="true">
                    <i data-lucide="mail"></i>
                  </span>
                  <div class="acct-detail-copy">
                    <dt class="acct-detail-label">Email Address</dt>
                    <dd class="acct-detail-value" id="acct-detail-email"><?= rg_e($account['email']) ?></dd>
                  </div>
                </div>

                <div class="acct-detail-row">
                  <span class="acct-detail-icon" aria-hidden="true">
                    <i data-lucide="calendar"></i>
                  </span>
                  <div class="acct-detail-copy">
                    <dt class="acct-detail-label">Member Since</dt>
                    <dd class="acct-detail-value" id="acct-detail-member-since"><?= rg_e($account['memberSince']) ?></dd>
                  </div>
                </div>
              </dl>

              <div class="acct-profile-actions">
                <button
                  type="button"
                  class="btn btn-primary acct-edit-btn"
                  id="acct-edit-profile-btn"
                  aria-haspopup="dialog"
                  aria-controls="acct-edit-modal"
                  aria-expanded="false"
                >
                  <i data-lucide="pencil" aria-hidden="true"></i>
                  <span>Edit Profile</span>
                </button>

                <p class="acct-demo-note">
                  <i data-lucide="info" aria-hidden="true"></i>
                  <span>Frontend preview only. Profile edits update this page without saving to the database.</span>
                </p>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Centered Edit Profile Modal -->
  <div class="acct-modal-backdrop" id="acct-edit-backdrop" aria-hidden="true">
    <div
      class="acct-modal glass-panel"
      id="acct-edit-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="acct-edit-modal-title"
      aria-describedby="acct-edit-modal-desc"
      tabindex="-1"
    >
      <button
        type="button"
        class="dash-modal-close acct-modal-close"
        id="acct-edit-close"
        aria-label="Close edit profile modal"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>

      <div class="acct-modal-header">
        <span class="dash-modal-eyebrow">Profile Details</span>
        <h2 class="acct-modal-title" id="acct-edit-modal-title">Edit Profile</h2>
        <p class="acct-modal-subtitle" id="acct-edit-modal-desc">Update your username and email address below.</p>
      </div>

      <form class="acct-form" id="acct-edit-form" method="post" novalidate>
        <div class="acct-avatar-preview-row">
          <div class="acct-avatar acct-avatar-sm" id="acct-edit-avatar-preview" aria-hidden="true">
            <?= rg_e($account['initials']) ?>
          </div>
          <div class="acct-avatar-preview-copy">
            <span class="acct-avatar-preview-title">Initials Avatar</span>
            <span class="acct-avatar-preview-hint">Updates automatically from your username.</span>
          </div>
        </div>

        <div class="acct-field">
          <label class="acct-label" for="acct-edit-username">Username</label>
          <input
            type="text"
            id="acct-edit-username"
            name="username"
            class="acct-input"
            value="<?= rg_e($account['username']) ?>"
            autocomplete="username"
            required
            aria-describedby="acct-edit-username-error"
          />
          <p class="acct-field-error" id="acct-edit-username-error" role="alert" hidden></p>
        </div>

        <div class="acct-field">
          <label class="acct-label" for="acct-edit-email">Email Address</label>
          <input
            type="email"
            id="acct-edit-email"
            name="email"
            class="acct-input"
            value="<?= rg_e($account['email']) ?>"
            autocomplete="email"
            required
            aria-describedby="acct-edit-email-error"
          />
          <p class="acct-field-error" id="acct-edit-email-error" role="alert" hidden></p>
        </div>

        <div class="acct-modal-actions">
          <button type="button" class="btn btn-glass" id="acct-edit-cancel">Cancel</button>
          <button type="submit" class="btn btn-primary" id="acct-edit-save">
            <i data-lucide="check" aria-hidden="true"></i>
            <span>Save Changes</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
