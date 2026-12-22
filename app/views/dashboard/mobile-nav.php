<?php

declare(strict_types=1);

/**
 * Floating Glass Mobile Bottom Navigation & Glassmorphism Action Sheets (< 768px)
 * Expects $balance and $csrfToken in scope.
 */

$activeNavKey = isset($activeNavKey) && is_string($activeNavKey) ? $activeNavKey : 'dashboard';

$mobileNavItems = [
    ['key' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'href' => '/dashboard.php', 'comingSoon' => null, 'sheet' => null],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus-circle', 'href' => '/new-order.php', 'comingSoon' => null, 'sheet' => null],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => '/orders.php', 'comingSoon' => null, 'sheet' => null],
    ['key' => 'funds', 'label' => 'Funds', 'icon' => 'wallet', 'href' => null, 'comingSoon' => null, 'sheet' => 'funds-sheet'],
    ['key' => 'more', 'label' => 'More', 'icon' => 'more-horizontal', 'href' => null, 'comingSoon' => null, 'sheet' => 'more-sheet'],
];

$fundsSheetItems = [
    [
        'key' => 'add-funds',
        'label' => 'Add Funds',
        'desc' => 'Top up your wallet balance',
        'icon' => 'wallet',
        'href' => '/add-funds.php',
        'comingSoon' => null,
    ],
    [
        'key' => 'transactions',
        'label' => 'Transactions',
        'desc' => 'View payment and balance history',
        'icon' => 'receipt',
        'href' => '/transactions.php',
        'comingSoon' => null,
    ],
];

$moreSheetItems = [
    [
        'key' => 'services',
        'label' => 'Services',
        'desc' => 'Browse available boosting services',
        'icon' => 'sparkles',
        'href' => '/services.php',
        'comingSoon' => null,
    ],
    [
        'key' => 'support',
        'label' => 'Support',
        'desc' => 'Get help and view tickets',
        'icon' => 'life-buoy',
        'href' => '/support.php',
        'comingSoon' => null,
    ],
    [
        'key' => 'account',
        'label' => 'My Account',
        'desc' => 'View and edit your profile',
        'icon' => 'user',
        'href' => '/my-account.php',
        'comingSoon' => null,
    ],
    [
        'key' => 'settings',
        'label' => 'Settings',
        'desc' => 'Manage account preferences',
        'icon' => 'settings',
        'href' => '/settings.php',
        'comingSoon' => null,
    ],
];

$mobileBalanceFormatted = isset($balance['formatted']) ? (string) $balance['formatted'] : '';
?>
<div class="mobile-sheet-backdrop" id="mobile-sheet-backdrop" aria-hidden="true"></div>

<!-- Funds Sheet (Add Funds & Transactions) -->
<section
  class="mobile-sheet glass-panel"
  id="funds-sheet"
  role="dialog"
  aria-modal="true"
  aria-labelledby="funds-sheet-title"
  aria-hidden="true"
  tabindex="-1"
>
  <div class="mobile-sheet-handle" aria-hidden="true"></div>
  <div class="mobile-sheet-header">
    <div>
      <span class="mobile-sheet-eyebrow">Wallet</span>
      <h2 class="mobile-sheet-title" id="funds-sheet-title">Funds</h2>
    </div>
    <div class="mobile-sheet-header-right">
      <?php if ($mobileBalanceFormatted !== ''): ?>
        <span class="mobile-sheet-balance" aria-label="Current balance <?= rg_e($mobileBalanceFormatted) ?>">
          <?= rg_e($mobileBalanceFormatted) ?>
        </span>
      <?php endif; ?>
      <button
        type="button"
        class="mobile-sheet-close"
        data-sheet-close
        aria-label="Close Funds menu"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <div class="mobile-sheet-list" role="menu" aria-label="Funds navigation">
    <?php foreach ($fundsSheetItems as $item): ?>
      <a
        href="<?= rg_e($item['href']) ?>"
        class="mobile-sheet-item"
        role="menuitem"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
      >
        <span class="mobile-sheet-item-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-sheet-item-copy">
          <span class="mobile-sheet-item-label"><?= rg_e($item['label']) ?></span>
          <span class="mobile-sheet-item-desc"><?= rg_e($item['desc']) ?></span>
        </span>
        <i data-lucide="chevron-right" class="mobile-sheet-item-chevron" aria-hidden="true"></i>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- More Sheet (Services, Support, Settings, Logout) -->
<section
  class="mobile-sheet glass-panel"
  id="more-sheet"
  role="dialog"
  aria-modal="true"
  aria-labelledby="more-sheet-title"
  aria-hidden="true"
  tabindex="-1"
>
  <div class="mobile-sheet-handle" aria-hidden="true"></div>
  <div class="mobile-sheet-header">
    <div>
      <span class="mobile-sheet-eyebrow">Navigation</span>
      <h2 class="mobile-sheet-title" id="more-sheet-title">More</h2>
    </div>
    <button
      type="button"
      class="mobile-sheet-close"
      data-sheet-close
      aria-label="Close More menu"
    >
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>

  <div class="mobile-sheet-list" role="menu" aria-label="Additional navigation">
    <?php foreach ($moreSheetItems as $item): ?>
      <a
        href="<?= rg_e($item['href']) ?>"
        class="mobile-sheet-item"
        role="menuitem"
        data-nav-key="<?= rg_e($item['key']) ?>"
        data-nav-label="<?= rg_e($item['label']) ?>"
      >
        <span class="mobile-sheet-item-icon" aria-hidden="true">
          <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
        </span>
        <span class="mobile-sheet-item-copy">
          <span class="mobile-sheet-item-label"><?= rg_e($item['label']) ?></span>
          <span class="mobile-sheet-item-desc"><?= rg_e($item['desc']) ?></span>
        </span>
        <i data-lucide="chevron-right" class="mobile-sheet-item-chevron" aria-hidden="true"></i>
      </a>
    <?php endforeach; ?>

    <div class="mobile-sheet-divider" role="separator"></div>

    <form action="/api/auth/logout.php" method="post" class="mobile-sheet-logout-form">
      <input type="hidden" name="csrf_token" value="<?= rg_e($csrfToken) ?>" />
      <button type="submit" class="mobile-sheet-item mobile-sheet-item-danger" role="menuitem">
        <span class="mobile-sheet-item-icon" aria-hidden="true">
          <i data-lucide="log-out"></i>
        </span>
        <span class="mobile-sheet-item-copy">
          <span class="mobile-sheet-item-label">Logout</span>
          <span class="mobile-sheet-item-desc">Sign out of your account</span>
        </span>
      </button>
    </form>
  </div>
</section>

<nav class="mobile-bottom-nav glass-surface" id="mobile-bottom-nav" aria-label="Mobile Navigation">
  <?php foreach ($mobileNavItems as $item): ?>
    <?php
      $isActive = $item['key'] === $activeNavKey
          || ($item['key'] === 'funds' && in_array($activeNavKey, ['add-funds', 'transactions'], true))
          || ($item['key'] === 'more' && in_array($activeNavKey, ['services', 'support', 'account', 'settings'], true));
    ?>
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
        <?php if ($item['sheet'] !== null): ?>
          data-sheet-toggle="<?= rg_e($item['sheet']) ?>"
          aria-haspopup="dialog"
          aria-expanded="false"
          aria-controls="<?= rg_e($item['sheet']) ?>"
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
