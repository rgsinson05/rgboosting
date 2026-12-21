<?php

declare(strict_types=1);

/**
 * Four Statistics Cards (4-col desktop, 2-col mobile)
 * Expects $dashboard['stats'] in scope.
 */
?>
<section class="dash-stats" aria-label="Order statistics">
  <div class="stats-grid">
    <?php foreach ($dashboard['stats'] as $stat): ?>
      <button
        type="button"
        class="stat-card glass-panel<?= $stat['key'] === 'all' ? ' is-selected' : '' ?>"
        data-stat-filter="<?= rg_e($stat['key']) ?>"
        data-tone="<?= rg_e($stat['tone']) ?>"
        aria-pressed="<?= $stat['key'] === 'all' ? 'true' : 'false' ?>"
      >
        <div class="stat-card-top">
          <span class="stat-label"><?= rg_e($stat['label']) ?></span>
          <span class="stat-icon stat-icon-<?= rg_e($stat['tone']) ?>" aria-hidden="true">
            <i data-lucide="<?= rg_e($stat['icon']) ?>"></i>
          </span>
        </div>

        <div class="stat-value-row">
          <span class="stat-value"><?= rg_e((string) $stat['value']) ?></span>
        </div>

        <div class="stat-card-foot">
          <span class="stat-hint"><?= rg_e($stat['hint']) ?></span>
          <span class="stat-filter-cue" aria-hidden="true">
            <i data-lucide="arrow-up-right"></i>
          </span>
        </div>
      </button>
    <?php endforeach; ?>
  </div>
</section>
