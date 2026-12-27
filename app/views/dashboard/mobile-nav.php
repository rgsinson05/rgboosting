<?php

declare(strict_types=1);

/**
 * Floating Glass Mobile Bottom Navigation & Glassmorphism Action Sheets (< 768px)
 * Expects $balance and $csrfToken in scope.
 */

$activeNavKey = isset($activeNavKey) && is_string($activeNavKey) ? $activeNavKey : 'dashboard';

$mobileNavItems = [
    ['key' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'href' => '/dashboard.php', 'comingSoon' => null, 'sheet' => null, 'isFab' => false],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => '/orders.php', 'comingSoon' => null, 'sheet' => null, 'isFab' => false],
    ['key' => 'new-order', 'label' => 'New Order', 'icon' => 'plus', 'href' => '/new-order.php', 'comingSoon' => null, 'sheet' => null, 'isFab' => true],
    ['key' => 'funds', 'label' => 'Funds', 'icon' => 'wallet', 'href' => null, 'comingSoon' => null, 'sheet' => 'funds-sheet', 'isFab' => false],
    ['key' => 'more', 'label' => 'More', 'icon' => 'more-horizontal', 'href' => null, 'comingSoon' => null, 'sheet' => 'more-sheet', 'isFab' => false],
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

<nav class="mobile-bottom-nav" id="mobile-bottom-nav" aria-label="Mobile Navigation">
  <div class="mobile-nav-surface" aria-hidden="true"></div>
  <div class="mobile-nav-border" aria-hidden="true">
    <span class="mobile-nav-border-left"></span>
    <svg
      class="mobile-nav-notch-svg"
      width="100"
      height="68"
      viewBox="0 0 100 68"
      fill="none"
      focusable="false"
      aria-hidden="true"
    >
      <path
        d="M 0 0.5 L 4.09 0.5 A 13.5 13.5 0 0 1 17.00 10.06 A 34.5 34.5 0 0 0 83.00 10.06 A 13.5 13.5 0 0 1 95.91 0.5 L 100 0.5"
        stroke="currentColor"
        stroke-width="1"
      />
      <line x1="0" y1="67.5" x2="100" y2="67.5" stroke="currentColor" stroke-width="1" />
    </svg>
    <span class="mobile-nav-border-right"></span>
  </div>
  <?php foreach ($mobileNavItems as $item): ?>
    <?php
      $isActive = $item['key'] === $activeNavKey
          || ($item['key'] === 'funds' && in_array($activeNavKey, ['add-funds', 'transactions'], true))
          || ($item['key'] === 'more' && in_array($activeNavKey, ['services', 'support', 'account', 'settings'], true));
    ?>
    <?php if (!empty($item['isFab'])): ?>
      <div class="mobile-nav-fab-slot">
        <a
          href="<?= rg_e($item['href']) ?>"
          class="mobile-nav-fab<?= $isActive ? ' is-active' : '' ?>"
          data-nav-key="<?= rg_e($item['key']) ?>"
          data-nav-label="<?= rg_e($item['label']) ?>"
          data-tooltip="Create New Order"
          aria-label="Create New Order"
          title="Create New Order"
          <?= $isActive ? 'aria-current="page"' : '' ?>
        >
          <span class="mobile-nav-fab-circle" aria-hidden="true">
            <i data-lucide="<?= rg_e($item['icon']) ?>"></i>
          </span>
        </a>
      </div>
    <?php elseif ($item['href'] !== null): ?>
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
