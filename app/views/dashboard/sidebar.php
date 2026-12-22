<?php

declare(strict_types=1);

/**
 * Floating Glass Sidebar (Desktop & Tablet)
 * Expects $csrfToken in scope. Optional: $activeNavKey (defaults to 'dashboard').
 */

$activeNavKey = isset($activeNavKey) && is_string($activeNavKey) ? $activeNavKey : 'dashboard';

$sidebarMainItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => '/dashboard.php', 'comingSoon' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'href' => null, 'comingSoon' => 'New Order page is coming soon.'],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => '/orders.php', 'comingSoon' => null],
    ['key' => 'services', 'label' => 'Services', 'icon' => 'sparkles', 'href' => null, 'comingSoon' => 'Services catalog is coming soon.'],
    ['key' => 'add-funds', 'label' => 'Add Funds', 'icon' => 'wallet', 'href' => '/add-funds.php', 'comingSoon' => null],
    ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'receipt', 'href' => null, 'comingSoon' => 'Transactions ledger is coming soon.'],
    ['key' => 'support', 'label' => 'Support', 'icon' => 'life-buoy', 'href' => null, 'comingSoon' => 'Support tickets page is coming soon.'],
];

$sidebarAccountItems = [
    ['key' => 'account', 'label' => 'My Account', 'icon' => 'user', 'href' => '/my-account.php'],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings', 'href' => '/settings.php'],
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
        <?php $isActive = $item['key'] === $activeNavKey; ?>
        <li class="sidebar-item">
          <?php if ($item['href'] !== null): ?>
            <a
              href="<?= rg_e($item['href']) ?>"
              class="sidebar-link<?= $isActive ? ' is-active' : '' ?>"
              data-nav-key="<?= rg_e($item['key']) ?>"
              data-nav-label="<?= rg_e($item['label']) ?>"
              <?= $isActive ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
              <?php if ($isActive): ?>
                <span class="sidebar-active-dot" aria-hidden="true"></span>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <button
              type="button"
              class="sidebar-link<?= $isActive ? ' is-active' : '' ?>"
              data-nav-key="<?= rg_e($item['key']) ?>"
              data-nav-label="<?= rg_e($item['label']) ?>"
              <?php if ($item['comingSoon'] !== null): ?>
                data-coming-soon="<?= rg_e($item['comingSoon']) ?>"
              <?php endif; ?>
              <?= $isActive ? 'aria-current="page"' : '' ?>
              title="<?= rg_e($item['label']) ?>"
            >
              <span class="sidebar-link-icon" aria-hidden="true">
                <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
              </span>
              <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
              <?php if ($isActive): ?>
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
        <?php $isActive = $item['key'] === $activeNavKey; ?>
        <li class="sidebar-item">
          <a
            href="<?= rg_e($item['href']) ?>"
            class="sidebar-link<?= $isActive ? ' is-active' : '' ?>"
            data-nav-key="<?= rg_e($item['key']) ?>"
            data-nav-label="<?= rg_e($item['label']) ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
            title="<?= rg_e($item['label']) ?>"
          >
            <span class="sidebar-link-icon" aria-hidden="true">
              <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
            </span>
            <span class="sidebar-label"><?= rg_e($item['label']) ?></span>
            <?php if ($isActive): ?>
              <span class="sidebar-active-dot" aria-hidden="true"></span>
            <?php endif; ?>
          </a>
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
