<?php

declare(strict_types=1);

/**
 * Floating Glass Mobile Bottom Navigation (< 768px)
 * Optional: $activeNavKey (defaults to 'dashboard').
 */

$activeNavKey = isset($activeNavKey) && is_string($activeNavKey) ? $activeNavKey : 'dashboard';

$mobileNavItems = [
    ['key' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'href' => '/dashboard.php', 'comingSoon' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'href' => null, 'comingSoon' => 'New Order page is coming soon.'],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => null, 'comingSoon' => 'Orders page is coming soon.'],
    ['key' => 'add-funds', 'label' => 'Funds', 'icon' => 'wallet', 'href' => '/add-funds.php', 'comingSoon' => null],
    ['key' => 'account', 'label' => 'Profile', 'icon' => 'user', 'href' => null, 'comingSoon' => 'Profile page is coming soon.'],
];
?>
<nav class="mobile-bottom-nav glass-surface" id="mobile-bottom-nav" aria-label="Mobile Navigation">
  <?php foreach ($mobileNavItems as $item): ?>
    <?php $isActive = $item['key'] === $activeNavKey; ?>
    <?php if ($item['href'] !== null): ?>
      <a
        href="<?= rg_e($item['href']) ?>"
        class="mobile-nav-btn<?= $isActive ? ' is-active' : '' ?>"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
        <?= $isActive ? 'aria-current="page"' : '' ?>
      >
        <span class="mobile-nav-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-nav-label"><?= rg_e($item['label']) ?></span>
      </a>
    <?php else: ?>
      <button
        type="button"
        class="mobile-nav-btn<?= $isActive ? ' is-active' : '' ?>"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
        <?php if ($item['comingSoon'] !== null): ?>
          data-coming-soon="<?= rg_e($item['comingSoon']) ?>"
        <?php endif; ?>
        <?= $isActive ? 'aria-current="page"' : '' ?>
      >
        <span class="mobile-nav-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-nav-label"><?= rg_e($item['label']) ?></span>
      </button>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
