<?php

declare(strict_types=1);

$userTabs = [
    'overview' => ['Overview', 'layout-dashboard', null],
    'orders' => ['Orders', 'shopping-bag', 2],
    'transactions' => ['Transactions', 'receipt', 3],
    'activity' => ['Account Activity', 'history', 4],
];
$accountFields = [
    'userId' => 'User ID',
    'username' => 'Username',
    'email' => 'Email',
    'accountStatus' => 'Account Status',
    'registrationDate' => 'Registration Date',
    'lastLogin' => 'Last Login',
];
?>
<div class="an-skel-body" id="au-loading" aria-label="Loading user details" aria-busy="true">
  <span class="an-skel an-skel-title"></span>
  <span class="an-skel an-skel-meta"></span>
  <span class="an-skel an-skel-desc"></span>
</div>
<div class="an-state-box is-error glass-panel" id="au-missing" role="alert" hidden>
  <span class="an-state-icon" aria-hidden="true"><i data-lucide="user-x"></i></span>
  <h1 class="an-state-title">User not found</h1>
  <p class="an-state-desc">This account is not in the users list.</p>
  <a class="btn btn-glass" href="/admin/users.php" data-au-back>Back to Users</a>
</div>

<div class="adm-content" id="au-details" hidden>
  <header class="adm-page-header">
    <div class="adm-heading-copy">
      <nav class="au-breadcrumb" aria-label="Breadcrumb">
        <a href="/admin/users.php" data-au-back>Users Management</a>
        <span aria-hidden="true">/</span>
        <a href="/admin/users.php" data-au-back>Users</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" data-au-field="username"></span>
      </nav>
      <div class="au-heading">
        <h1 class="adm-page-title" data-au-field="username"></h1>
        <span data-au-field="accountStatus"></span>
      </div>
      <p class="adm-page-subtitle">User ID: <span class="order-id-badge" data-au-field="userId"></span></p>
    </div>
    <a class="btn btn-glass" href="/admin/users.php" data-au-back>
      <i data-lucide="arrow-left" aria-hidden="true"></i> Back to Users
    </a>
  </header>

  <div class="au-tabs" role="tablist" aria-label="User details">
    <?php foreach ($userTabs as $key => [$label, $icon, $phase]): ?>
      <button type="button" role="tab" id="au-tab-<?= rg_e($key) ?>" aria-controls="au-<?= rg_e($key) ?>"
              aria-selected="<?= $phase === null ? 'true' : 'false' ?>" tabindex="<?= $phase === null ? '0' : '-1' ?>">
        <i data-lucide="<?= rg_e($icon) ?>" aria-hidden="true"></i> <?= rg_e($label) ?>
      </button>
    <?php endforeach; ?>
  </div>

  <div id="au-overview" class="au-overview" role="tabpanel" aria-labelledby="au-tab-overview" tabindex="0">
    <section class="adm-section glass-panel au-section au-account" aria-labelledby="au-account-title">
      <h2 class="adm-section-title" id="au-account-title">Account Information</h2>
      <dl class="an-kv-grid au-info">
        <?php foreach ($accountFields as $key => $label): ?>
          <div class="an-kv-item">
            <dt class="an-kv-label"><?= rg_e($label) ?></dt>
            <dd class="an-kv-value" data-au-field="<?= rg_e($key) ?>"></dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </section>

    <section class="adm-section glass-panel au-section" aria-labelledby="au-wallet-title">
      <div class="adm-kpi-top">
        <h2 class="adm-section-title" id="au-wallet-title">Wallet Balance</h2>
        <span class="stat-icon adm-icon-success" aria-hidden="true"><i data-lucide="wallet"></i></span>
      </div>
      <div>
        <p class="adm-kpi-value" data-au-field="walletBalance"></p>
        <p class="adm-section-subtitle">Current available balance</p>
      </div>
    </section>

    <section class="adm-section glass-panel au-section" aria-labelledby="au-stats-title">
      <h2 class="adm-section-title" id="au-stats-title">Order Statistics</h2>
      <div class="adm-kpi-grid au-stats">
        <article class="adm-kpi-card an-kv-item">
          <h3 class="adm-kpi-title">Total Orders</h3>
          <p class="adm-kpi-value" data-au-field="totalOrders"></p>
        </article>
        <article class="adm-kpi-card an-kv-item">
          <h3 class="adm-kpi-title">Completed Orders</h3>
          <p class="adm-kpi-value" data-au-field="completedOrders"></p>
        </article>
      </div>
    </section>

    <?php foreach (['orders', 'transactions'] as $key): ?>
      <section class="adm-recent-orders glass-panel au-section" aria-labelledby="au-recent-<?= $key ?>-title">
        <div class="adm-recent-head">
          <h2 class="adm-section-title" id="au-recent-<?= $key ?>-title">Recent <?= rg_e($userTabs[$key][0]) ?></h2>
          <button type="button" class="btn btn-glass adm-view-all-link" data-au-open="<?= $key ?>">
            View All <?= rg_e($userTabs[$key][0]) ?> <i data-lucide="arrow-right" aria-hidden="true"></i>
          </button>
        </div>
        <ul class="au-recent" id="au-recent-<?= $key ?>" role="list"></ul>
        <p class="adm-section-subtitle">No <?= $key ?> yet.</p>
      </section>
    <?php endforeach; ?>
  </div>

  <?php foreach ($userTabs as $key => [$label, $icon, $phase]): ?>
    <?php if ($phase === null) continue; ?>
    <div id="au-<?= rg_e($key) ?>" class="adm-placeholder-card glass-panel" role="tabpanel"
         aria-labelledby="au-tab-<?= rg_e($key) ?>" tabindex="0" hidden>
      <span class="adm-placeholder-icon" aria-hidden="true"><i data-lucide="<?= rg_e($icon) ?>"></i></span>
      <h2 class="adm-placeholder-title"><?= rg_e($label) ?></h2>
      <p class="adm-placeholder-desc">This section is planned for Phase <?= $phase ?>.</p>
    </div>
  <?php endforeach; ?>
</div>
