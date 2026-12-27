<?php

declare(strict_types=1);

/**
 * Top Navbar (Desktop Minimal Navbar + Dedicated Mobile Header)
 * Expects $customer, $balance, $dashboard['notifications'], $csrfToken in scope.
 * Optional: $navbarPageTitle (defaults to 'Dashboard').
 */

$navbarPageTitle = isset($navbarPageTitle) && is_string($navbarPageTitle) ? $navbarPageTitle : 'Dashboard';
$notifications = $dashboard['notifications'];
$unreadCount = 0;
foreach ($notifications as $notif) {
    if (!empty($notif['unread'])) {
        $unreadCount++;
    }
}
?>
<header class="dash-navbar glass-surface" id="dash-navbar">
  <div class="navbar-left">
    <!-- Dedicated Mobile Logo (< 768px) -->
    <a href="/dashboard.php" class="brand-logo navbar-mobile-logo" aria-label="RG Boosting Home">
      <span class="brand-logo-rg">RG</span>
      <span class="brand-logo-text">BOOSTING</span>
    </a>
    <span class="navbar-mobile-title"><?= rg_e($navbarPageTitle) ?></span>

    <!-- Desktop Page Title (>= 768px) -->
    <div class="navbar-title-wrap">
      <span class="navbar-eyebrow">Client Portal</span>
      <h2 class="navbar-page-title" id="navbar-page-title"><?= rg_e($navbarPageTitle) ?></h2>
    </div>
  </div>

  <div class="navbar-right">
    <!-- Account Balance Display (Desktop) -->
    <a
      href="/add-funds.php"
      class="balance-pill"
      id="navbar-balance-btn"
      aria-label="Account balance <?= rg_e($balance['formatted']) ?>. Go to Add Funds."
    >
      <span class="balance-pill-icon" aria-hidden="true">
        <i data-lucide="wallet"></i>
      </span>
      <span class="balance-pill-label">Balance</span>
      <span class="balance-pill-value"><?= rg_e($balance['formatted']) ?></span>
    </a>

    <!-- Theme Toggle (Right-side order: Theme Toggle -> Notification Bell -> Avatar) -->
    <?php
      $themeToggleId = 'dash-theme-toggle';
      require RG_APP . '/views/theme/toggle.php';
    ?>

    <!-- Notification Bell + Dropdown -->
    <div class="nav-dropdown-wrap" id="notif-dropdown-wrap">
      <button
        type="button"
        class="nav-icon-btn"
        id="notif-toggle-btn"
        aria-label="Notifications"
        aria-expanded="false"
        aria-controls="notif-dropdown-menu"
      >
        <i data-lucide="bell" aria-hidden="true"></i>
        <span
          class="notif-badge"
          id="notif-unread-badge"
          <?= $unreadCount === 0 ? 'hidden' : '' ?>
        ><?= rg_e((string) $unreadCount) ?></span>
      </button>

      <div
        class="glass-dropdown notif-dropdown"
        id="notif-dropdown-menu"
        role="region"
        aria-label="Notifications"
        hidden
      >
        <div class="dropdown-header">
          <div>
            <p class="dropdown-title">Notifications</p>
            <p class="dropdown-subtitle" id="notif-subtitle">
              <?= $unreadCount > 0 ? rg_e((string) $unreadCount) . ' unread updates' : 'All caught up' ?>
            </p>
          </div>
          <button type="button" class="dropdown-action-link" id="notif-mark-all-btn">
            Mark all read
          </button>
        </div>

        <ul class="notif-list" id="notif-list" role="list">
          <?php foreach ($notifications as $notif): ?>
            <li class="notif-item<?= !empty($notif['unread']) ? ' is-unread' : '' ?>" data-notif-id="<?= rg_e($notif['id']) ?>">
              <button type="button" class="notif-item-btn">
                <span class="notif-dot notif-dot-<?= rg_e($notif['tone']) ?>" aria-hidden="true"></span>
                <span class="notif-copy">
                  <span class="notif-item-title"><?= rg_e($notif['title']) ?></span>
                  <span class="notif-item-msg"><?= rg_e($notif['message']) ?></span>
                  <span class="notif-item-time"><?= rg_e($notif['time']) ?></span>
                </span>
              </button>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <!-- Profile Avatar + Dropdown -->
    <div class="nav-dropdown-wrap" id="profile-dropdown-wrap">
      <button
        type="button"
        class="profile-trigger"
        id="profile-toggle-btn"
        aria-label="Account menu for <?= rg_e($customer['displayName']) ?>"
        aria-expanded="false"
        aria-controls="profile-dropdown-menu"
      >
        <span class="profile-avatar" aria-hidden="true"><?= rg_e($customer['initial']) ?></span>
        <span class="profile-meta">
          <span class="profile-name"><?= rg_e($customer['displayName']) ?></span>
          <span class="profile-role"><?= rg_e($customer['roleLabel']) ?></span>
        </span>
        <i data-lucide="chevron-down" class="profile-chevron" aria-hidden="true"></i>
      </button>

      <div
        class="glass-dropdown profile-dropdown"
        id="profile-dropdown-menu"
        role="menu"
        aria-label="Profile options"
        hidden
      >
        <div class="profile-dropdown-head">
          <span class="profile-avatar profile-avatar-sm" aria-hidden="true"><?= rg_e($customer['initial']) ?></span>
          <div class="profile-dropdown-user">
            <p class="profile-dropdown-name"><?= rg_e($customer['displayName']) ?></p>
            <p class="profile-dropdown-email">
              <?= rg_e($customer['email'] !== '' ? $customer['email'] : '@' . $customer['username']) ?>
            </p>
          </div>
        </div>

        <div class="dropdown-divider" role="separator"></div>

        <a
          href="/my-account.php"
          class="dropdown-menu-item"
          role="menuitem"
        >
          <i data-lucide="user" aria-hidden="true"></i>
          <span>My Account</span>
        </a>

        <a
          href="/add-funds.php"
          class="dropdown-menu-item"
          role="menuitem"
        >
          <i data-lucide="wallet" aria-hidden="true"></i>
          <span>Add Funds</span>
        </a>

        <a
          href="/settings.php"
          class="dropdown-menu-item"
          role="menuitem"
        >
          <i data-lucide="settings" aria-hidden="true"></i>
          <span>Settings</span>
        </a>

        <div class="dropdown-divider" role="separator"></div>

        <form action="/api/auth/logout.php" method="post" class="dropdown-logout-form">
          <input type="hidden" name="csrf_token" value="<?= rg_e($csrfToken) ?>" />
          <button type="submit" class="dropdown-menu-item dropdown-menu-danger" role="menuitem">
            <i data-lucide="log-out" aria-hidden="true"></i>
            <span>Logout</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
