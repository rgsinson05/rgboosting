<?php

declare(strict_types=1);

/**
 * Recent Orders (Desktop Data Table + Mobile Cards + Search & Status Filters)
 * Expects $dashboard['orders'] in scope.
 */

$orders = $dashboard['orders'];
$filterTabs = [
    ['key' => 'all', 'label' => 'All'],
    ['key' => 'pending', 'label' => 'Pending'],
    ['key' => 'processing', 'label' => 'Processing'],
    ['key' => 'completed', 'label' => 'Completed'],
    ['key' => 'cancelled', 'label' => 'Cancelled'],
];
?>
<section class="dash-orders glass-panel" id="recent-orders-section" aria-labelledby="recent-orders-title">
  <div class="orders-header">
    <div class="orders-title-group">
      <div class="orders-heading-row">
        <h2 class="orders-title" id="recent-orders-title">Recent Orders</h2>
        <span class="orders-count-pill" id="orders-count-pill"><?= rg_e((string) count($orders)) ?> shown</span>
      </div>
      <p class="orders-subtitle">Track live order statuses, search IDs, or inspect delivery details.</p>
    </div>

    <button
      type="button"
      class="btn btn-glass orders-view-all-btn"
      id="orders-view-all-btn"
      data-coming-soon="Full Orders archive page is coming soon."
    >
      <span>View All</span>
      <i data-lucide="arrow-right" aria-hidden="true"></i>
    </button>
  </div>

  <div class="orders-controls">
    <div class="orders-search-box">
      <i data-lucide="search" class="orders-search-icon" aria-hidden="true"></i>
      <label class="sr-only" for="order-search-input">Search orders by ID or service name</label>
      <input
        type="search"
        id="order-search-input"
        class="orders-search-input"
        placeholder="Search by Order ID or service..."
        autocomplete="off"
      />
      <button
        type="button"
        id="order-search-clear"
        class="orders-search-clear"
        aria-label="Clear search"
        hidden
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>

    <div class="orders-filter-bar" role="tablist" aria-label="Filter orders by status">
      <?php foreach ($filterTabs as $tab): ?>
        <button
          type="button"
          class="filter-pill<?= $tab['key'] === 'all' ? ' is-active' : '' ?>"
          role="tab"
          aria-selected="<?= $tab['key'] === 'all' ? 'true' : 'false' ?>"
          data-order-filter="<?= rg_e($tab['key']) ?>"
        >
          <?= rg_e($tab['label']) ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Desktop Data Table -->
  <div class="orders-table-wrap" id="orders-table-wrap">
    <table class="orders-table">
      <thead>
        <tr>
          <th scope="col">Order ID</th>
          <th scope="col">Service</th>
          <th scope="col">Quantity</th>
          <th scope="col">Amount</th>
          <th scope="col">Status</th>
          <th scope="col">Date</th>
          <th scope="col" class="col-action">Action</th>
        </tr>
      </thead>
      <tbody id="orders-table-body">
        <?php foreach ($orders as $order): ?>
          <tr
            class="order-row"
            data-order-id="<?= rg_e($order['id']) ?>"
            data-status="<?= rg_e($order['status']) ?>"
          >
            <td class="cell-id">
              <span class="order-id-badge"><?= rg_e($order['id']) ?></span>
            </td>
            <td class="cell-service">
              <div class="service-cell">
                <span class="service-name"><?= rg_e($order['service']) ?></span>
                <span class="service-meta"><?= rg_e($order['category']) ?></span>
              </div>
            </td>
            <td class="cell-qty"><?= rg_e(number_format((int) $order['quantity'])) ?></td>
            <td class="cell-amount"><?= rg_e($order['amountFormatted']) ?></td>
            <td class="cell-status">
              <span class="status-badge status-<?= rg_e($order['status']) ?>">
                <span class="status-dot" aria-hidden="true"></span>
                <?= rg_e($order['statusLabel']) ?>
              </span>
            </td>
            <td class="cell-date"><?= rg_e($order['date']) ?></td>
            <td class="cell-action">
              <button
                type="button"
                class="btn-row-details"
                data-order-details="<?= rg_e($order['id']) ?>"
                aria-label="View details for order <?= rg_e($order['id']) ?>"
              >
                <span>Details</span>
                <i data-lucide="chevron-right" aria-hidden="true"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Mobile Order Cards -->
  <div class="orders-mobile-list" id="orders-mobile-list">
    <?php foreach ($orders as $order): ?>
      <article
        class="order-mobile-card"
        data-order-id="<?= rg_e($order['id']) ?>"
        data-status="<?= rg_e($order['status']) ?>"
      >
        <div class="omc-top">
          <span class="order-id-badge"><?= rg_e($order['id']) ?></span>
          <span class="status-badge status-<?= rg_e($order['status']) ?>">
            <span class="status-dot" aria-hidden="true"></span>
            <?= rg_e($order['statusLabel']) ?>
          </span>
        </div>

        <div class="omc-service">
          <h3 class="omc-service-name"><?= rg_e($order['service']) ?></h3>
          <p class="omc-service-cat"><?= rg_e($order['category']) ?></p>
        </div>

        <div class="omc-metrics">
          <div class="omc-metric">
            <span class="omc-metric-label">Quantity</span>
            <span class="omc-metric-value"><?= rg_e(number_format((int) $order['quantity'])) ?></span>
          </div>
          <div class="omc-metric">
            <span class="omc-metric-label">Amount</span>
            <span class="omc-metric-value omc-amount"><?= rg_e($order['amountFormatted']) ?></span>
          </div>
        </div>

        <div class="omc-foot">
          <span class="omc-date"><?= rg_e($order['date']) ?></span>
          <button
            type="button"
            class="btn-row-details"
            data-order-details="<?= rg_e($order['id']) ?>"
          >
            <span>View Details</span>
            <i data-lucide="chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <!-- Empty State -->
  <div class="orders-empty-state" id="orders-empty-state" hidden>
    <div class="empty-state-icon" aria-hidden="true">
      <i data-lucide="search-x"></i>
    </div>
    <h3 class="empty-state-title">No matching orders found</h3>
    <p class="empty-state-text" id="orders-empty-text">
      Try adjusting your search query or switching the status filter.
    </p>
    <button type="button" class="btn btn-glass" id="orders-reset-filters-btn">
      <i data-lucide="rotate-ccw" aria-hidden="true"></i>
      <span>Reset Filters</span>
    </button>
  </div>
</section>
