<?php

declare(strict_types=1);

/**
 * Floating Glass Mobile Bottom Navigation (< 768px)
 */

$mobileNavItems = [
    ['key' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'active' => true, 'comingSoon' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'active' => false, 'comingSoon' => 'New Order page is coming soon.'],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'active' => false, 'comingSoon' => 'Orders page is coming soon.'],
    ['key' => 'add-funds', 'label' => 'Funds', 'icon' => 'wallet', 'active' => false, 'comingSoon' => 'Add Funds page is coming soon.'],
    ['key' => 'account', 'label' => 'Profile', 'icon' => 'user', 'active' => false, 'comingSoon' => 'Profile page is coming soon.'],
];
?>
<nav class="mobile-bottom-nav glass-surface" id="mobile-bottom-nav" aria-label="Mobile Navigation">
  <?php foreach ($mobileNavItems as $item): ?>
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
  <?php endforeach; ?>
</nav>
