<?php

declare(strict_types=1);

$userTabs = [
    'overview' => ['Overview', 'layout-dashboard', null],
    'orders' => ['Orders', 'shopping-bag', null],
    'transactions' => ['Transactions', 'receipt', null],
    'activity' => ['Account Activity', 'history', null],
];
$orderStatCards = [
    'all' => ['Total Orders', 'shopping-bag', 'adm-icon-blue'],
    'completed' => ['Completed', 'check-circle-2', 'adm-icon-success'],
    'pending' => ['Pending', 'clock', 'adm-status-icon-pending'],
    'processing' => ['Processing', 'loader', 'adm-status-icon-in_progress'],
    'cancelled' => ['Cancelled', 'x-circle', 'adm-status-icon-cancelled'],
];
$transactionStatCards = [
    'all' => ['Total Transactions', 'receipt', 'adm-icon-blue'],
    'credits' => ['Total Credits', 'arrow-down-left', 'adm-icon-success'],
    'debits' => ['Total Debits', 'arrow-up-right', 'stat-icon-danger'],
    'refunds' => ['Total Refunds', 'rotate-ccw', 'adm-icon-cyan'],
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
              aria-selected="<?= $key === 'overview' ? 'true' : 'false' ?>" tabindex="<?= $key === 'overview' ? '0' : '-1' ?>">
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

  <div id="au-orders" class="auo-panel" role="tabpanel" aria-labelledby="au-tab-orders" tabindex="0" hidden>
    <section class="auo-stats-grid" aria-label="Order status filters">
      <?php foreach ($orderStatCards as $key => [$label, $icon, $tone]): ?>
        <button
          type="button"
          class="adm-kpi-card glass-panel au-filter auo-stat-card"
          data-auo-status="<?= rg_e($key) ?>"
          aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"
        >
          <span class="adm-kpi-title"><?= rg_e($label) ?></span>
          <span class="adm-kpi-value" data-auo-count="<?= rg_e($key) ?>">&ndash;</span>
          <span class="stat-icon <?= rg_e($tone) ?>" aria-hidden="true"><i data-lucide="<?= rg_e($icon) ?>"></i></span>
        </button>
      <?php endforeach; ?>
    </section>

    <section class="an-panel glass-panel auo-table-panel" id="auo-results" aria-label="Customer orders">
      <div class="an-toolbar auo-toolbar">
        <div class="an-search-box auo-search-box" role="search">
          <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
          <label class="sr-only" for="auo-search">Search by Order ID or Service Name</label>
          <input
            type="search"
            id="auo-search"
            class="an-input an-search-input"
            placeholder="Search Order ID or Service Name..."
            autocomplete="off"
          />
          <button type="button" class="an-search-clear" id="auo-search-clear" aria-label="Clear search" hidden>
            <i data-lucide="x" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <div id="auo-loading" class="an-skeleton-list" aria-label="Loading orders" aria-busy="true" hidden>
        <?php for ($row = 0; $row < 5; $row++): ?>
          <div class="an-skeleton-row" aria-hidden="true">
            <span class="an-skel an-skel-pill"></span>
            <span class="an-skel an-skel-desc"></span>
            <span class="an-skel an-skel-time"></span>
          </div>
        <?php endfor; ?>
      </div>

      <div class="an-state-box is-error" id="auo-error" role="alert" hidden>
        <span class="an-state-icon" aria-hidden="true"><i data-lucide="alert-circle"></i></span>
        <h2 class="an-state-title">Unable to load orders</h2>
        <p class="an-state-desc" id="auo-error-desc">Something went wrong while loading this user's orders.</p>
        <button type="button" class="btn btn-glass an-btn-sm" id="auo-retry">
          <i data-lucide="refresh-cw" aria-hidden="true"></i> Retry
        </button>
      </div>

      <div class="an-state-box" id="auo-empty" hidden>
        <span class="an-state-icon" id="auo-empty-icon-wrap" aria-hidden="true"><i data-lucide="shopping-bag"></i></span>
        <h2 class="an-state-title" id="auo-empty-title" aria-live="polite"></h2>
        <p class="an-state-desc" id="auo-empty-desc"></p>
        <button type="button" class="btn btn-glass an-btn-sm" id="auo-empty-action" hidden></button>
      </div>

      <div class="adm-table-wrap auo-table-wrap" id="auo-table-wrap" hidden>
        <table class="adm-table auo-table" aria-label="Customer orders, newest first">
          <thead>
            <tr>
              <th scope="col">Order ID</th>
              <th scope="col">Service</th>
              <th scope="col">Status</th>
              <th scope="col">Date</th>
              <th scope="col" class="auo-col-actions">Actions</th>
            </tr>
          </thead>
          <tbody id="auo-rows"></tbody>
        </table>
      </div>

      <nav class="an-pagination au-pagination auo-pagination" id="auo-pagination" aria-label="Customer orders pagination" hidden>
        <span class="an-page-info" id="auo-range" role="status"></span>
        <div class="an-pagination-controls" id="auo-pages">
          <button type="button" class="an-page-btn" id="auo-prev" aria-label="Previous page">
            <i data-lucide="chevron-left" aria-hidden="true"></i><span class="an-page-btn-label">Previous</span>
          </button>
          <div class="an-pagination-controls" id="auo-numbers"></div>
          <button type="button" class="an-page-btn" id="auo-next" aria-label="Next page">
            <span class="an-page-btn-label">Next</span><i data-lucide="chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </nav>
    </section>
  </div>

  <div id="au-transactions" class="aut-panel" role="tabpanel" aria-labelledby="au-tab-transactions" tabindex="0" hidden>
    <section class="aut-stats-grid" aria-label="Transaction filters">
      <?php foreach ($transactionStatCards as $key => [$label, $icon, $tone]): ?>
        <button
          type="button"
          class="adm-kpi-card glass-panel au-filter aut-stat-card"
          data-aut-filter="<?= rg_e($key) ?>"
          aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"
        >
          <span class="adm-kpi-title"><?= rg_e($label) ?></span>
          <span class="adm-kpi-value" data-aut-stat="<?= rg_e($key) ?>">&ndash;</span>
          <span class="stat-icon <?= rg_e($tone) ?>" aria-hidden="true"><i data-lucide="<?= rg_e($icon) ?>"></i></span>
        </button>
      <?php endforeach; ?>
    </section>

    <section class="an-panel glass-panel aut-table-panel" id="aut-results" aria-label="Customer transactions">
      <div class="an-toolbar aut-toolbar">
        <div class="an-search-box aut-search-box" role="search">
          <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
          <label class="sr-only" for="aut-search">Search by Transaction ID</label>
          <input
            type="search"
            id="aut-search"
            class="an-input an-search-input"
            placeholder="Search Transaction ID..."
            autocomplete="off"
          />
          <button type="button" class="an-search-clear" id="aut-search-clear" aria-label="Clear search" hidden>
            <i data-lucide="x" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <div id="aut-loading" class="an-skeleton-list" aria-label="Loading transactions" aria-busy="true" hidden>
        <?php for ($row = 0; $row < 5; $row++): ?>
          <div class="an-skeleton-row" aria-hidden="true">
            <span class="an-skel an-skel-pill"></span>
            <span class="an-skel an-skel-desc"></span>
            <span class="an-skel an-skel-time"></span>
          </div>
        <?php endfor; ?>
      </div>

      <div class="an-state-box" id="aut-empty" hidden>
        <span class="an-state-icon" id="aut-empty-icon-wrap" aria-hidden="true"><i data-lucide="receipt"></i></span>
        <h2 class="an-state-title" id="aut-empty-title" aria-live="polite"></h2>
        <p class="an-state-desc" id="aut-empty-desc"></p>
        <button type="button" class="btn btn-glass an-btn-sm" id="aut-empty-action" hidden></button>
      </div>

      <div class="adm-table-wrap aut-table-wrap" id="aut-table-wrap" hidden>
        <table class="adm-table aut-table" aria-label="Customer transactions, newest first">
          <thead>
            <tr>
              <th scope="col">Transaction ID</th>
              <th scope="col">Type</th>
              <th scope="col" class="adm-col-amount">Amount</th>
              <th scope="col">Date</th>
              <th scope="col" class="aut-col-actions">Actions</th>
            </tr>
          </thead>
          <tbody id="aut-rows"></tbody>
        </table>
      </div>

      <nav class="an-pagination au-pagination aut-pagination" id="aut-pagination" aria-label="Customer transactions pagination" hidden>
        <span class="an-page-info" id="aut-range" role="status"></span>
        <div class="an-pagination-controls" id="aut-pages">
          <button type="button" class="an-page-btn" id="aut-prev" aria-label="Previous page">
            <i data-lucide="chevron-left" aria-hidden="true"></i><span class="an-page-btn-label">Previous</span>
          </button>
          <div class="an-pagination-controls" id="aut-numbers"></div>
          <button type="button" class="an-page-btn" id="aut-next" aria-label="Next page">
            <span class="an-page-btn-label">Next</span><i data-lucide="chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </nav>
    </section>
  </div>

  <div id="au-activity" class="aua-panel" role="tabpanel" aria-labelledby="au-tab-activity" tabindex="0" hidden>
    <section class="an-panel glass-panel aua-table-panel" id="aua-results" aria-label="Account activity logs">
      <div class="an-toolbar aua-toolbar">
        <div class="an-search-box aua-search-box" role="search">
          <i data-lucide="search" class="an-search-icon" aria-hidden="true"></i>
          <label class="sr-only" for="aua-search">Search by activity type or description</label>
          <input
            type="search"
            id="aua-search"
            class="an-input an-search-input"
            placeholder="Search activity type or description..."
            autocomplete="off"
          />
          <button type="button" class="an-search-clear" id="aua-search-clear" aria-label="Clear search" hidden>
            <i data-lucide="x" aria-hidden="true"></i>
          </button>
        </div>

        <div class="au-status-filter aua-type-filter">
          <label class="adm-kpi-title" for="aua-type-filter">Activity Type</label>
          <div class="an-select-wrap">
            <select class="an-select" id="aua-type-filter">
              <option value="all">All Activities</option>
              <option value="login">Login</option>
              <option value="logout">Logout</option>
              <option value="password_changed">Password Changed</option>
              <option value="profile_updated">Profile Updated</option>
              <option value="account_suspended">Account Suspended</option>
              <option value="account_reactivated">Account Reactivated</option>
            </select>
            <i data-lucide="chevron-down" class="an-select-chevron" aria-hidden="true"></i>
          </div>
        </div>
      </div>

      <div class="an-state-box" id="aua-empty" hidden>
        <span class="an-state-icon" id="aua-empty-icon-wrap" aria-hidden="true"><i data-lucide="history"></i></span>
        <h2 class="an-state-title" id="aua-empty-title" aria-live="polite"></h2>
        <p class="an-state-desc" id="aua-empty-desc"></p>
        <button type="button" class="btn btn-glass an-btn-sm" id="aua-empty-action" hidden></button>
      </div>

      <div class="adm-table-wrap aua-table-wrap" id="aua-table-wrap" hidden>
        <table class="adm-table aua-table" aria-label="Account activity logs, newest first">
          <thead>
            <tr>
              <th scope="col">Activity</th>
              <th scope="col">Description</th>
              <th scope="col">Date</th>
              <th scope="col" class="aua-col-actions">Actions</th>
            </tr>
          </thead>
          <tbody id="aua-rows"></tbody>
        </table>
      </div>

      <nav class="an-pagination au-pagination aua-pagination" id="aua-pagination" aria-label="Account activity pagination" hidden>
        <span class="an-page-info" id="aua-range" role="status"></span>
        <div class="an-pagination-controls" id="aua-pages">
          <button type="button" class="an-page-btn" id="aua-prev" aria-label="Previous page">
            <i data-lucide="chevron-left" aria-hidden="true"></i><span class="an-page-btn-label">Previous</span>
          </button>
          <div class="an-pagination-controls" id="aua-numbers"></div>
          <button type="button" class="an-page-btn" id="aua-next" aria-label="Next page">
            <span class="an-page-btn-label">Next</span><i data-lucide="chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </nav>
    </section>

    <hr class="aua-section-divider" aria-hidden="true" />

    <section class="adm-section glass-panel au-section aua-manage-panel" aria-labelledby="aua-manage-title">
      <div class="aua-manage-body">
        <div class="aua-manage-copy">
          <div class="aua-manage-head">
            <h2 class="adm-section-title" id="aua-manage-title">Account Management</h2>
            <span id="aua-manage-status"></span>
          </div>
          <p class="adm-section-subtitle" id="aua-manage-desc">
            This customer's account is currently active with full access.
          </p>
        </div>

        <div class="aua-manage-actions">
          <button type="button" class="btn aua-btn-danger an-btn-sm" id="aua-suspend-btn">
            <i data-lucide="user-x" aria-hidden="true"></i>
            <span>Suspend Account</span>
          </button>
          <button type="button" class="btn aua-btn-success an-btn-sm" id="aua-reactivate-btn" hidden>
            <i data-lucide="user-check" aria-hidden="true"></i>
            <span>Reactivate Account</span>
          </button>
        </div>
      </div>
    </section>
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
