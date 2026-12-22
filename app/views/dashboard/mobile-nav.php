<?php

declare(strict_types=1);

/**
 * Floating Glass Mobile Bottom Navigation (< 768px)
 * Optional $activePage ('dashboard' | 'new-order').
 */

$activePage = $activePage ?? 'dashboard';

$mobileNavItems = [
    ['key' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'href' => '/dashboard.php', 'active' => $activePage === 'dashboard', 'comingSoon' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'href' => '/new-order.php', 'active' => $activePage === 'new-order', 'comingSoon' => null],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => null, 'active' => false, 'comingSoon' => 'Orders page is coming soon.'],
    ['key' => 'add-funds', 'label' => 'Funds', 'icon' => 'wallet', 'href' => null, 'active' => false, 'comingSoon' => 'Add Funds page is coming soon.'],
    ['key' => 'account', 'label' => 'Profile', 'icon' => 'user', 'href' => null, 'active' => false, 'comingSoon' => 'Profile page is coming soon.'],
];
?>
<nav class="mobile-bottom-nav glass-surface" id="mobile-bottom-nav" aria-label="Mobile Navigation">
  <?php foreach ($mobileNavItems as $item): ?>
    <?php if ($item['href'] !== null): ?>
      <a
        href="<?= rg_e($item['href']) ?>"
        class="mobile-nav-btn<?= $item['active'] ? ' is-active' : '' ?>"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
        <?= $item['active'] ? 'aria-current="page"' : '' ?>
      >
        <span class="mobile-nav-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-nav-label"><?= rg_e($item['label']) ?></span>
      </a>
    <?php else: ?>
      <button
        type="button"
        class="mobile-nav-btn<?= $item['active'] ? ' is-active' : '' ?>"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
        <?php if ($item['comingSoon'] !== null): ?>
          data-coming-soon="<?= rg_e($item['comingSoon']) ?>"
        <?php endif; ?>
        <?= $item['active'] ? 'aria-current="page"' : '' ?>
      >
        <span class="mobile-nav-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-nav-label"><?= rg_e($item['label']) ?></span>
      </button>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
