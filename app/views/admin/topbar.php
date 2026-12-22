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

    <div class="adm-topbar-profile" aria-label="Signed in view placeholder: <?= rg_e($adminProfile['name']) ?>">
      <span class="adm-avatar adm-avatar-sm" aria-hidden="true"><?= rg_e($adminProfile['initial']) ?></span>
      <span class="adm-topbar-profile-meta">
        <span class="adm-topbar-profile-name"><?= rg_e($adminProfile['name']) ?></span>
        <span class="adm-topbar-profile-role"><?= rg_e($adminProfile['role']) ?></span>
      </span>
    </div>
  </div>
</header>
