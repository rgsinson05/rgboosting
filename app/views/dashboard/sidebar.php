<?php

declare(strict_types=1);

/**
 * Floating Glass Sidebar (Desktop & Tablet)
 * Expects $csrfToken in scope; optional $activePage ('dashboard' | 'new-order').
 */

$activePage = $activePage ?? 'dashboard';

$sidebarMainItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => '/dashboard.php', 'active' => $activePage === 'dashboard', 'comingSoon' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'href' => '/new-order.php', 'active' => $activePage === 'new-order', 'comingSoon' => null],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => null, 'active' => false, 'comingSoon' => 'Orders history page is coming soon.'],
    ['key' => 'services', 'label' => 'Services', 'icon' => 'sparkles', 'href' => null, 'active' => false, 'comingSoon' => 'Services catalog is coming soon.'],
    ['key' => 'add-funds', 'label' => 'Add Funds', 'icon' => 'wallet', 'href' => null, 'active' => false, 'comingSoon' => 'Add Funds page is coming soon.'],
    ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'receipt', 'href' => null, 'active' => false, 'comingSoon' => 'Transactions ledger is coming soon.'],
    ['key' => 'support', 'label' => 'Support', 'icon' => 'life-buoy', 'href' => null, 'active' => false, 'comingSoon' => 'Support tickets page is coming soon.'],
];

$sidebarAccountItems = [
    ['key' => 'account', 'label' => 'My Account', 'icon' => 'user', 'active' => false, 'comingSoon' => 'My Account page is coming soon.'],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings', 'active' => false, 'comingSoon' => 'Settings page is coming soon.'],
];
?>
<aside class="dash-sidebar glass-surface" id="dash-sidebar" aria-label="Client Navigation">
  <div class="sidebar-top">
    <a href="/dashboard.php" class="brand-logo sidebar-brand" aria-label="RG Boosting Dashboard">
      <span class="brand-logo-rg">RG</span>
      <span class="brand-logo-text sidebar-label">BOOSTING</span>
    </a>

    <button
      type="button"
      class="sidebar-collapse-btn"
      id="sidebar-collapse-btn"
      aria-label="Collapse sidebar"
      aria-expanded="true"
      title="Toggle sidebar"
    >
      <i data-lucide="panel-left-close" class="icon-collapse" aria-hidden="true"></i>
      <i data-lucide="panel-left-open" class="icon-expand" aria-hidden="true"></i>
    </button>
  </div>

  <nav class="sidebar-nav" aria-label="Primary menu">
    <ul class="sidebar-list" role="list">
      <?php foreach ($sidebarMainItems as $item): ?>
        <li class="sidebar-item">
          <?php if ($item['href'] !== null): ?>
            <a
              href="<?= rg_e($item['href']) ?>"
              class="sidebar-link<?= $item['active'] ? ' is-active' : '' ?>"
              data-nav-key="<?= rg_e($item['key']) ?>"
              data-nav-label="<?= rg_e($item['label']) ?>"
              <?= $item['active'] ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
              <?php if ($item['active']): ?>
                <span class="sidebar-active-dot" aria-hidden="true"></span>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <button
              type="button"
              class="sidebar-link<?= $item['active'] ? ' is-active' : '' ?>"
              data-nav-key="<?= rg_e($item['key']) ?>"
              data-nav-label="<?= rg_e($item['label']) ?>"
              <?php if ($item['comingSoon'] !== null): ?>
                data-coming-soon="<?= rg_e($item['comingSoon']) ?>"
              <?php endif; ?>
              <?= $item['active'] ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
              <?php if ($item['active']): ?>
                <span class="sidebar-active-dot" aria-hidden="true"></span>
              <?php endif; ?>
            </button>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="sidebar-divider" role="separator"></div>

    <ul class="sidebar-list sidebar-list-account" role="list">
      <?php foreach ($sidebarAccountItems as $item): ?>
        <li class="sidebar-item">
          <button
            type="button"
            class="sidebar-link"
            data-nav-key="<?= rg_e($item['key']) ?>"
            data-nav-label="<?= rg_e($item['label']) ?>"
            data-coming-soon="<?= rg_e($item['comingSoon']) ?>"
            title="<?= rg_e($item['label']) ?>"
          >
            <span class="sidebar-link-icon" aria-hidden="true">
              <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
            </span>
            <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
          </button>
        </li>
      <?php endforeach; ?>

      <li class="sidebar-item">
        <form action="/api/auth/logout.php" method="post" class="sidebar-logout-form">
          <input type="hidden" name="csrf_token" value="<?= rg_e($csrfToken) ?>" />
          <button type="submit" class="sidebar-link sidebar-link-logout" title="Logout">
            <span class="sidebar-link-icon" aria-hidden="true">
              <i data-lucide="log-out"></i>
            </span>
            <span class="sidebar-label">Logout</span>
          </button>
        </form>
      </li>
    </ul>
  </nav>
</aside>
