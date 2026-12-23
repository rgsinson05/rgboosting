<?php

declare(strict_types=1);

/**
 * RGBoosting Admin Dashboard — Collapsible Sidebar & Mobile Off-Canvas Drawer.
 * Expects $activeAdminNav (string, defaults to 'overview') and $adminProfile.
 */

$activeAdminNav = isset($activeAdminNav) && is_string($activeAdminNav) ? $activeAdminNav : 'overview';
$adminNavItems = rg_admin_nav_items();
$adminProfile = isset($adminProfile) && is_array($adminProfile) ? $adminProfile : rg_admin_profile_mock();
?>
<!-- Mobile / Tablet Off-Canvas Overlay -->
<div class="adm-sidebar-backdrop" id="adm-sidebar-backdrop" aria-hidden="true"></div>

<aside
  class="adm-sidebar glass-surface"
  id="adm-sidebar"
  aria-label="Admin Navigation"
>
  <div class="adm-sidebar-top">
    <a href="/admin/index.php" class="brand-logo adm-sidebar-brand" aria-label="RG Boosting Admin Overview">
      <span class="brand-logo-rg">RG</span>
      <span class="adm-brand-stack adm-sidebar-label">
        <span class="brand-logo-text">BOOSTING</span>
        <span class="adm-brand-badge">Admin</span>
      </span>
    </a>

    <!-- Desktop collapse toggle (>= 1024px) -->
    <button
      type="button"
      class="sidebar-collapse-btn adm-collapse-btn"
      id="adm-sidebar-collapse-btn"
      aria-label="Collapse sidebar"
      aria-expanded="true"
      title="Collapse sidebar"
    >
      <i data-lucide="panel-left-close" class="icon-collapse" aria-hidden="true"></i>
      <i data-lucide="panel-left-open" class="icon-expand" aria-hidden="true"></i>
    </button>

    <!-- Mobile / Tablet drawer close button (< 1024px) -->
    <button
      type="button"
      class="adm-drawer-close-btn"
      id="adm-drawer-close-btn"
      aria-label="Close navigation menu"
    >
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>

  <nav class="adm-sidebar-nav" aria-label="Admin menu">
    <ul class="adm-sidebar-list" role="list">
      <?php foreach ($adminNavItems as $item): ?>
        <?php $isActive = $item['key'] === $activeAdminNav; ?>
        <li class="adm-sidebar-item">
          <?php if ($item['href'] !== null): ?>
            <a
              href="<?= rg_e($item['href']) ?>"
              class="sidebar-link adm-sidebar-link<?= $isActive ? ' is-active' : '' ?>"
              data-admin-nav="<?= rg_e($item['key']) ?>"
              <?= $isActive ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="adm-sidebar-label adm-nav-text"><?= rg_e($item['label']) ?></span>
              <?php if ($item['key'] === 'notifications'): ?>
                <span class="adm-nav-badge" data-admin-notifications-unread hidden>0</span>
              <?php endif; ?>
              <?php if ($isActive): ?>
                <span class="sidebar-active-dot adm-sidebar-label" aria-hidden="true"></span>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <button
              type="button"
              class="sidebar-link adm-sidebar-link<?= $isActive ? ' is-active' : '' ?>"
              data-admin-nav="<?= rg_e($item['key']) ?>"
              data-admin-coming-soon="<?= rg_e((string) ($item['comingSoon'] ?? 'This section is not yet implemented.')) ?>"
              <?= $isActive ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="adm-sidebar-label adm-nav-text"><?= rg_e($item['label']) ?></span>
              <?php if ($isActive): ?>
                <span class="sidebar-active-dot adm-sidebar-label" aria-hidden="true"></span>
              <?php endif; ?>
            </button>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <div class="adm-sidebar-footer">
    <div class="adm-sidebar-user" title="<?= rg_e($adminProfile['name'] . ' · ' . $adminProfile['role']) ?>">
      <span class="adm-avatar" aria-hidden="true"><?= rg_e($adminProfile['initial']) ?></span>
      <span class="adm-sidebar-user-meta adm-sidebar-label">
        <span class="adm-sidebar-user-name"><?= rg_e($adminProfile['name']) ?></span>
        <span class="adm-sidebar-user-role"><?= rg_e($adminProfile['role']) ?></span>
      </span>
    </div>
  </div>
</aside>
