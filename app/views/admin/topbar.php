<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Minimal Top Navigation Bar.
 * Expects $adminPageTitle (string) and $adminProfile (array).
 */

$adminPageTitle = isset($adminPageTitle) && is_string($adminPageTitle) ? $adminPageTitle : 'Overview';
$adminProfile = isset($adminProfile) && is_array($adminProfile) ? $adminProfile : rg_admin_profile_mock();
?>
<header class="adm-topbar glass-surface" id="adm-topbar">
  <div class="adm-topbar-left">
    <button
      type="button"
      class="adm-menu-toggle"
      id="adm-menu-toggle"
      aria-label="Open navigation menu"
      aria-expanded="false"
      aria-controls="adm-sidebar"
    >
      <i data-lucide="menu" aria-hidden="true"></i>
    </button>

    <div class="adm-topbar-title-wrap">
      <span class="adm-topbar-eyebrow">Admin Dashboard</span>
      <span class="adm-topbar-title"><?= rg_e($adminPageTitle) ?></span>
    </div>
  </div>

  <div class="adm-topbar-right">
    <span class="adm-mock-badge" title="Displaying illustrative mock data for frontend preview">
      <span class="adm-mock-dot" aria-hidden="true"></span>
      <span class="adm-mock-text">UI Preview · Mock Data</span>
    </span>

    <div class="adm-notif-bell-wrap" id="adm-notif-bell-wrap">
      <button
        type="button"
        class="adm-bell-btn"
        id="adm-notif-bell-btn"
        aria-label="Notifications"
        aria-haspopup="dialog"
        aria-expanded="false"
        aria-controls="adm-notif-dropdown"
        title="Notifications"
      >
        <i data-lucide="bell" aria-hidden="true"></i>
        <span class="adm-bell-badge" data-admin-notifications-unread hidden>0</span>
      </button>

      <div
        class="adm-notif-dropdown glass-panel"
        id="adm-notif-dropdown"
        role="dialog"
        aria-label="Recent notifications"
        hidden
      >
        <div class="adm-notif-dropdown-head">
          <span class="adm-notif-dropdown-title">Notifications</span>
          <span class="adm-notif-dropdown-unread" id="adm-notif-dropdown-unread" hidden>0 unread</span>
        </div>

        <ul class="adm-notif-dropdown-list" id="adm-notif-dropdown-list" role="list" aria-label="Latest notifications"></ul>

        <div class="adm-notif-dropdown-empty" id="adm-notif-dropdown-empty" hidden>
          <span class="adm-notif-empty-icon" aria-hidden="true">
            <i data-lucide="bell-off"></i>
          </span>
          <p class="adm-notif-empty-title">You're all caught up!</p>
          <p class="adm-notif-empty-desc">No notifications yet.</p>
        </div>

        <div class="adm-notif-dropdown-foot">
          <a
            href="/admin/notifications.php"
            class="adm-notif-view-all"
            id="adm-notif-view-all"
          >
            <span>View All Notifications</span>
            <i data-lucide="arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>

    <div class="adm-topbar-profile" aria-label="Signed in view placeholder: <?= rg_e($adminProfile['name']) ?>">
      <span class="adm-avatar adm-avatar-sm" aria-hidden="true"><?= rg_e($adminProfile['initial']) ?></span>
      <span class="adm-topbar-profile-meta">
        <span class="adm-topbar-profile-name"><?= rg_e($adminProfile['name']) ?></span>
        <span class="adm-topbar-profile-role"><?= rg_e($adminProfile['role']) ?></span>
      </span>
    </div>
  </div>
</header>
