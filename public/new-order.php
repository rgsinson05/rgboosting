<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];
$csrfToken = $ctx['csrfToken'];
$dashboard = rg_dashboard_mock_data($user);
$customer = $dashboard['customer'];
$balance = $dashboard['balance'];

$activePage = 'new-order';
$navbarTitle = 'New Order';

$platforms = [
    [
        'id' => 'instagram',
        'name' => 'Instagram',
        'accent' => 'instagram',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"></circle></svg>',
    ],
    [
        'id' => 'facebook',
        'name' => 'Facebook',
        'accent' => 'facebook',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>',
    ],
    [
        'id' => 'tiktok',
        'name' => 'TikTok',
        'accent' => 'tiktok',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path></svg>',
    ],
    [
        'id' => 'youtube',
        'name' => 'YouTube',
        'accent' => 'youtube',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="4"></rect><polygon points="10 9 16 12 10 15 10 9" fill="currentColor" stroke="none"></polygon></svg>',
    ],
    [
        'id' => 'x',
        'name' => 'X',
        'accent' => 'x',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"></path><path d="M20 4L4 20"></path></svg>',
    ],
    [
        'id' => 'telegram',
        'name' => 'Telegram',
        'accent' => 'telegram',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"></path><path d="M22 2l-7 20-4-9-9-4 20-7z"></path></svg>',
    ],
    [
        'id' => 'spotify',
        'name' => 'Spotify',
        'accent' => 'spotify',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"></circle><path d="M7.5 10.2c3-.8 6.4-.5 9.2.9"></path><path d="M8.3 13.1c2.4-.6 5.1-.3 7.3.8"></path><path d="M9.1 15.8c1.8-.4 3.7-.2 5.3.6"></path></svg>',
    ],
    [
        'id' => 'other',
        'name' => 'Other',
        'accent' => 'other',
        'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"></circle><path d="M2.5 12h19"></path><path d="M12 2.5a14 14 0 0 1 0 19"></path><path d="M12 2.5a14 14 0 0 0 0 19"></path></svg>',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create New Order | RG Boosting</title>
  <meta name="description" content="Create a new social media boosting order on RG Boosting — choose a platform, select a service, and preview your order total." />
  <meta name="theme-color" content="#070B14" />
  <meta name="csrf-token" content="<?= rg_e($csrfToken) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
  <link rel="stylesheet" href="/css/new-order.css" />

  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/dashboard.js" defer></script>
  <script src="/js/new-order.js" defer></script>
</head>
<body class="dash-page">
  <a class="skip-link" href="#new-order-main">Skip to order form</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Application Frame: Floating Glass Sidebar + Main Workspace -->
  <div class="dash-app" id="dash-app">
    <?php require RG_APP . '/views/dashboard/sidebar.php'; ?>

    <div class="dash-workspace">
      <?php require RG_APP . '/views/dashboard/navbar.php'; ?>

      <main id="new-order-main" class="dash-main">
        <div class="new-order-shell">
          <!-- A. Page Header -->
          <section class="dash-welcome glass-panel no-header" aria-labelledby="new-order-title">
            <div class="dash-welcome-copy">
              <div class="no-eyebrow-row">
                <span class="dash-welcome-eyebrow">Order Builder</span>
                <span class="no-sample-pill">Frontend Preview</span>
              </div>
              <h1 class="dash-welcome-title" id="new-order-title">
                Create <span class="text-gradient">New Order</span>
              </h1>
              <p class="dash-welcome-subtitle">
                Choose a platform, pick a service, enter your target link and quantity, then review your estimate before confirming.
              </p>
            </div>

            <div class="dash-welcome-actions">
              <button
                type="button"
                class="dash-balance-chip dash-balance-chip-mobile"
                data-coming-soon="Add Funds page is coming soon."
                aria-label="Account balance <?= rg_e($balance['formatted']) ?>. Add funds coming soon."
              >
                <span class="dash-balance-icon" aria-hidden="true">
                  <i data-lucide="wallet"></i>
                </span>
                <span class="dash-balance-meta">
                  <span class="dash-balance-label">Balance</span>
                  <span class="dash-balance-amount"><?= rg_e($balance['formatted']) ?></span>
                </span>
              </button>

              <a href="/dashboard.php" class="btn btn-glass no-back-btn">
                <i data-lucide="arrow-left" aria-hidden="true"></i>
                <span>Back to Dashboard</span>
              </a>
            </div>
          </section>

          <!-- Frontend Success Confirmation Banner (shown after modal confirmation) -->
          <section
            class="glass-panel no-success-banner"
            id="order-success-banner"
            role="status"
            aria-live="polite"
            hidden
          >
            <div class="no-success-icon" aria-hidden="true">
              <i data-lucide="check-circle-2"></i>
            </div>
            <div class="no-success-copy">
              <p class="no-success-title" id="order-success-title">Order Preview Confirmed</p>
              <p class="no-success-text" id="order-success-text">
                Your order summary was confirmed in the frontend preview. No real order was created or billed.
              </p>
            </div>
            <button
              type="button"
              class="no-success-dismiss"
              id="order-success-dismiss"
              aria-label="Dismiss confirmation banner"
            >
              <i data-lucide="x" aria-hidden="true"></i>
            </button>
          </section>

          <!-- Single-Column Order Form -->
          <form id="new-order-form" class="glass-panel no-form-card" novalidate>
            <!-- B. Platform Category Selection — Hybrid -->
            <section class="no-section" aria-labelledby="platform-section-label">
              <div class="no-section-head">
                <div>
                  <h2 class="no-section-title" id="platform-section-label">
                    <span class="no-step-num">01</span>
                    <span>Platform Category</span>
                  </h2>
                  <p class="no-section-hint">Select a social network to filter available services.</p>
                </div>
                <span class="no-selected-platform-pill" id="selected-platform-badge">Instagram</span>
              </div>

              <div
                class="no-platform-grid"
                id="platform-grid"
                role="radiogroup"
                aria-labelledby="platform-section-label"
              >
                <?php foreach ($platforms as $index => $platform): ?>
                  <?php $isSelected = $index === 0; ?>
                  <button
                    type="button"
                    class="no-platform-card<?= $isSelected ? ' is-selected' : '' ?>"
                    role="radio"
                    aria-checked="<?= $isSelected ? 'true' : 'false' ?>"
                    data-platform-id="<?= rg_e($platform['id']) ?>"
                    data-accent="<?= rg_e($platform['accent']) ?>"
                  >
                    <span class="no-platform-icon" aria-hidden="true">
                      <?= $platform['svg'] ?>
                    </span>
                    <span class="no-platform-meta">
                      <span class="no-platform-name"><?= rg_e($platform['name']) ?></span>
                      <span class="no-platform-count" data-platform-count="<?= rg_e($platform['id']) ?>">Services</span>
                    </span>
                    <span class="no-platform-check" aria-hidden="true">
                      <i data-lucide="check"></i>
                    </span>
                  </button>
                <?php endforeach; ?>
              </div>
            </section>

            <div class="no-divider" role="separator"></div>

            <!-- C. Service Selection — Searchable Dropdown -->
            <section class="no-section" aria-labelledby="service-section-label">
              <div class="no-section-head">
                <div>
                  <h2 class="no-section-title" id="service-section-label">
                    <span class="no-step-num">02</span>
                    <span>Select Service</span>
                  </h2>
                  <p class="no-section-hint" id="service-section-hint">
                    Search and choose a service for the selected platform.
                  </p>
                </div>
                <span class="orders-count-pill" id="service-count-pill">0 services</span>
              </div>

              <div class="no-combobox" id="service-combobox">
                <button
                  type="button"
                  class="no-combobox-trigger"
                  id="service-dropdown-trigger"
                  aria-haspopup="listbox"
                  aria-expanded="false"
                  aria-controls="service-dropdown-panel"
                >
                  <span class="no-trigger-main">
                    <span class="no-trigger-id" id="trigger-service-id">#101</span>
                    <span class="no-trigger-text">
                      <span class="no-trigger-name" id="trigger-service-name">Loading services...</span>
                      <span class="no-trigger-category" id="trigger-service-category">—</span>
                    </span>
                  </span>
                  <span class="no-trigger-right">
                    <span class="no-trigger-rate" id="trigger-service-rate">₱0.00 / 1K</span>
                    <i data-lucide="chevron-down" class="no-trigger-chevron" aria-hidden="true"></i>
                  </span>
                </button>

                <div
                  class="no-combobox-panel"
                  id="service-dropdown-panel"
                  role="region"
                  aria-label="Service list"
                  hidden
                >
                  <div class="no-combobox-search">
                    <i data-lucide="search" class="no-combobox-search-icon" aria-hidden="true"></i>
                    <label for="service-search-input" class="sr-only">Search services</label>
                    <input
                      type="search"
                      id="service-search-input"
                      class="no-combobox-search-input"
                      placeholder="Search services by name, ID, or category..."
                      autocomplete="off"
                    />
                    <button
                      type="button"
                      class="no-combobox-search-clear"
                      id="service-search-clear"
                      aria-label="Clear service search"
                      hidden
                    >
                      <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                  </div>

                  <ul
                    class="no-combobox-list"
                    id="service-listbox"
                    role="listbox"
                    aria-labelledby="service-section-label"
                  ></ul>

                  <div class="no-combobox-empty" id="service-dropdown-empty" hidden>
                    <p id="service-dropdown-empty-text">No services match your search.</p>
                    <button type="button" class="btn btn-glass no-clear-search-btn" id="service-reset-search-btn">
                      Clear search
                    </button>
                  </div>
                </div>
              </div>

              <!-- D. Service Information — Always Visible -->
              <div class="no-service-info" id="service-info-panel" aria-live="polite">
                <div class="no-info-top">
                  <div class="no-info-heading">
                    <div class="no-info-badges">
                      <span class="no-info-platform-tag" id="info-platform-tag">Instagram</span>
                      <span class="no-info-cat-tag" id="info-category-tag">Followers</span>
                      <span class="no-info-sample-tag">Sample Placeholder</span>
                    </div>
                    <h3 class="no-info-name" id="info-service-name">—</h3>
                  </div>
                  <div class="no-info-rate-box">
                    <span class="no-info-rate-label">Rate per 1,000</span>
                    <span class="no-info-rate-value" id="info-service-rate">₱0.00</span>
                  </div>
                </div>

                <p class="no-info-desc" id="info-service-desc">—</p>

                <div class="no-info-metrics" id="info-metrics-grid">
                  <div class="no-metric-chip">
                    <span class="no-metric-label">Rate / 1,000</span>
                    <span class="no-metric-value" id="info-metric-rate">₱0.00</span>
                  </div>
                  <div class="no-metric-chip">
                    <span class="no-metric-label">Minimum</span>
                    <span class="no-metric-value" id="info-metric-min">0</span>
                  </div>
                  <div class="no-metric-chip">
                    <span class="no-metric-label">Maximum</span>
                    <span class="no-metric-value" id="info-metric-max">0</span>
                  </div>
                </div>

                <!-- Optional fields rendered ONLY when sample data provides them -->
                <div class="no-info-optional" id="info-optional-grid" hidden></div>

                <p class="no-info-disclaimer">
                  <i data-lucide="sparkles" aria-hidden="true"></i>
                  <span>Sample catalog data for frontend preview — all rates, limits, and delivery/refill details are placeholders.</span>
                </p>
              </div>
            </section>

            <div class="no-divider" role="separator"></div>

            <!-- E. Target Link -->
            <section class="no-section" aria-labelledby="target-link-label">
              <div class="no-section-head">
                <div>
                  <label class="no-section-title" id="target-link-label" for="target-link-input">
                    <span class="no-step-num">03</span>
                    <span>Target Link</span>
                  </label>
                  <p class="no-section-hint" id="target-link-instruction">
                    Enter the full URL for the target profile, post, or media item.
                  </p>
                </div>
              </div>

              <div class="no-input-group" id="target-link-group">
                <span class="no-input-icon" aria-hidden="true">
                  <i data-lucide="link-2"></i>
                </span>
                <input
                  type="url"
                  id="target-link-input"
                  name="target_link"
                  class="no-text-input no-text-input-link"
                  placeholder="https://www.instagram.com/username/"
                  autocomplete="off"
                  spellcheck="false"
                  aria-describedby="target-link-feedback target-link-example-row"
                  aria-invalid="false"
                  required
                />
                <div class="no-input-actions">
                  <button
                    type="button"
                    class="no-input-clear"
                    id="target-link-clear"
                    aria-label="Clear target link"
                    hidden
                  >
                    <i data-lucide="x" aria-hidden="true"></i>
                  </button>
                  <span class="no-input-status-icon" id="target-link-status-icon" aria-hidden="true"></span>
                </div>
              </div>

              <p class="no-field-feedback" id="target-link-feedback" role="status" aria-live="polite" hidden></p>

              <div class="no-example-row" id="target-link-example-row">
                <span class="no-example-label">Example URL:</span>
                <code class="no-example-url" id="target-link-example">https://www.instagram.com/rg.creator.ph/</code>
                <button type="button" class="no-example-fill-btn" id="use-example-link-btn">
                  Use example
                </button>
              </div>
            </section>

            <div class="no-divider" role="separator"></div>

            <!-- F. Quantity -->
            <section class="no-section" aria-labelledby="quantity-label">
              <div class="no-section-head">
                <div>
                  <label class="no-section-title" id="quantity-label" for="quantity-input">
                    <span class="no-step-num">04</span>
                    <span>Quantity</span>
                  </label>
                  <p class="no-section-hint">Enter a custom amount or pick a quick preset below.</p>
                </div>
                <span class="no-limits-badge" id="quantity-limits-badge">Min: 100 · Max: 50,000</span>
              </div>

              <div class="no-qty-row">
                <div class="no-input-group no-qty-input-group" id="quantity-group">
                  <span class="no-input-icon" aria-hidden="true">
                    <i data-lucide="hash"></i>
                  </span>
                  <input
                    type="number"
                    id="quantity-input"
                    name="quantity"
                    class="no-text-input no-text-input-qty"
                    inputmode="numeric"
                    min="100"
                    max="50000"
                    step="1"
                    value="1000"
                    placeholder="Enter quantity"
                    aria-describedby="quantity-limits-badge quantity-feedback"
                    aria-invalid="false"
                    required
                  />
                </div>

                <div class="no-presets" id="quantity-presets" role="group" aria-label="Quick quantity presets">
                  <button type="button" class="no-preset-btn" data-qty-preset="100">100</button>
                  <button type="button" class="no-preset-btn" data-qty-preset="500">500</button>
                  <button type="button" class="no-preset-btn is-active" data-qty-preset="1000">1,000</button>
                  <button type="button" class="no-preset-btn" data-qty-preset="5000">5,000</button>
                </div>
              </div>

              <p class="no-field-feedback" id="quantity-feedback" role="status" aria-live="polite" hidden></p>
            </section>

            <div class="no-divider" role="separator"></div>

            <!-- G. Inline Order Summary -->
            <section class="no-summary-card" aria-labelledby="inline-summary-title">
              <div class="no-summary-head">
                <h2 class="no-summary-title" id="inline-summary-title">Order Summary</h2>
                <span class="no-summary-formula">Total = (Qty / 1,000) × Rate</span>
              </div>

              <dl class="no-summary-list">
                <div class="no-summary-row">
                  <dt>Platform</dt>
                  <dd id="summary-platform">Instagram</dd>
                </div>
                <div class="no-summary-row">
                  <dt>Service</dt>
                  <dd id="summary-service">—</dd>
                </div>
                <div class="no-summary-row">
                  <dt>Target Link</dt>
                  <dd class="no-summary-link is-placeholder" id="summary-link">Not entered yet</dd>
                </div>
                <div class="no-summary-row">
                  <dt>Quantity</dt>
                  <dd class="no-summary-mono" id="summary-quantity">1,000</dd>
                </div>
                <div class="no-summary-row">
                  <dt>Rate per 1,000</dt>
                  <dd class="no-summary-mono" id="summary-rate">₱0.00</dd>
                </div>
              </dl>

              <div class="no-summary-total-row">
                <span class="no-summary-total-label">Estimated Total</span>
                <span class="no-summary-total-value" id="summary-total">₱0.00</span>
              </div>
            </section>

            <!-- H. Place Order CTA -->
            <div class="no-submit-row">
              <button type="submit" class="btn btn-primary no-submit-btn" id="place-order-btn">
                <i data-lucide="shopping-cart" aria-hidden="true"></i>
                <span>Place Order</span>
              </button>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/new-order-modal.php'; ?>
  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
