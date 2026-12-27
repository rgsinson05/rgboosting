<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';
require_once RG_APP . '/views/dashboard/data.php';
require_once RG_APP . '/views/add-funds/mock-data.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];
$csrfToken = $ctx['csrfToken'];

// Reuse shared dashboard shell context (customer & notifications)
$dashboard = rg_dashboard_mock_data($user);
$customer = $dashboard['customer'];

// Isolated Add Funds mock dataset (single source of truth for this page)
$addFunds = rg_add_funds_mock_data();
$wallet = $addFunds['wallet'];
$gcash = $addFunds['gcash'];
$telegram = $addFunds['telegram'];
$instructions = $addFunds['instructions'];
$transactions = $addFunds['transactions'];

// Keep navbar balance synced with the isolated Add Funds wallet mock balance
$balance = [
    'amount' => $wallet['amount'],
    'formatted' => $wallet['formatted'],
];

// Active navigation metadata consumed by shared sidebar, navbar, and mobile nav
$activeNavKey = 'add-funds';
$navbarPageTitle = 'Add Funds';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Funds | RG Boosting</title>
  <meta name="description" content="Top up your RG Boosting wallet via GCash and view your recent completed transactions." />
  <meta name="theme-color" content="#070B14" />
  <?php require RG_APP . '/views/theme/head-init.php'; ?>
  <meta name="csrf-token" content="<?= rg_e($csrfToken) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
  <link rel="stylesheet" href="/css/add-funds.css" />
  <link rel="stylesheet" href="/css/theme.css" />

  <script src="/assets/vendor/lucide.min.js" defer></script>
  <script src="/js/theme.js" defer></script>
  <script src="/js/notifications.js" defer></script>
  <script src="/js/dashboard.js" defer></script>
  <script src="/js/add-funds.js" defer></script>
</head>
<body class="dash-page af-page">
  <a class="skip-link" href="#add-funds-main">Skip to add funds content</a>

  <!-- Ambient Dark Background -->
  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <!-- Toast Notification Region -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <!-- Application Frame: Shared Floating Glass Sidebar + Main Workspace -->
  <div class="dash-app" id="dash-app">
    <?php require RG_APP . '/views/dashboard/sidebar.php'; ?>

    <div class="dash-workspace">
      <?php require RG_APP . '/views/dashboard/navbar.php'; ?>

      <main id="add-funds-main" class="dash-main">
        <div class="dash-content af-content">
          <!-- Page Title Header (Compact, keeps focus on Hybrid Layout) -->
          <div class="af-page-heading">
            <span class="dash-welcome-eyebrow">Wallet Top-Up</span>
            <h1 class="af-page-title">Add Funds</h1>
            <p class="af-page-subtitle">Send your payment via GCash and confirm your top-up in our official Telegram group.</p>
          </div>

          <!-- 1. TOP SECTION — Full-Width Prominent Available Balance Card -->
          <section class="af-balance-card glass-panel" aria-labelledby="af-balance-label">
            <div class="af-balance-main">
              <span class="af-balance-icon" aria-hidden="true">
                <i data-lucide="wallet"></i>
              </span>
              <div class="af-balance-copy">
                <span class="af-balance-label" id="af-balance-label"><?= rg_e($wallet['label']) ?></span>
                <p class="af-balance-amount" aria-live="polite"><?= rg_e($wallet['formatted']) ?></p>
              </div>
            </div>

            <div class="af-balance-meta">
              <span class="af-currency-badge">
                <i data-lucide="shield-check" aria-hidden="true"></i>
                <span><?= rg_e($wallet['currency']) ?> Wallet</span>
              </span>
              <p class="af-balance-caption"><?= rg_e($wallet['caption']) ?></p>
            </div>
          </section>

          <!-- 2. MIDDLE SECTION — Two-Column Layout (GCash Payment + Instructions) -->
          <div class="af-middle-grid">
            <!-- Left Column: GCash Payment -->
            <section class="af-card af-gcash-card glass-panel" aria-labelledby="af-gcash-title">
              <div class="af-card-head">
                <div class="af-card-heading-group">
                  <span class="af-provider-badge">
                    <i data-lucide="smartphone" aria-hidden="true"></i>
                    <span><?= rg_e($gcash['providerLabel']) ?></span>
                  </span>
                  <h2 class="af-card-title" id="af-gcash-title">GCash Payment</h2>
                </div>
                <span class="af-placeholder-pill">Mock Data</span>
              </div>

              <div class="af-gcash-body">
                <!-- Compact QR Code Preview (Click to open fullscreen modal) -->
                <div class="af-qr-preview-col">
                  <button
                    type="button"
                    class="af-qr-trigger"
                    id="af-qr-trigger"
                    aria-haspopup="dialog"
                    aria-controls="af-qr-modal"
                    aria-expanded="false"
                    aria-label="Open GCash QR code placeholder in fullscreen modal"
                  >
                    <img
                      src="<?= rg_e($gcash['qrImage']) ?>"
                      alt="<?= rg_e($gcash['qrAlt']) ?>"
                      class="af-qr-thumb"
                      width="200"
                      height="200"
                      loading="eager"
                    />
                    <span class="af-qr-overlay" aria-hidden="true">
                      <i data-lucide="maximize-2"></i>
                      <span>View Larger</span>
                    </span>
                  </button>
                  <p class="af-qr-hint">
                    <i data-lucide="expand" aria-hidden="true"></i>
                    <span>Click QR to enlarge</span>
                  </p>
                </div>

                <!-- Account Name + Mobile Number + Copy Button -->
                <div class="af-gcash-details">
                  <div class="af-detail-field">
                    <span class="af-detail-label">Account Name</span>
                    <p class="af-detail-value"><?= rg_e($gcash['accountName']) ?></p>
                  </div>

                  <div class="af-detail-field">
                    <span class="af-detail-label">GCash Mobile Number</span>
                    <div class="af-number-row">
                      <p class="af-detail-value af-detail-mono" id="af-gcash-number-display"><?= rg_e($gcash['mobileNumber']) ?></p>
                      <button
                        type="button"
                        class="btn btn-glass af-copy-number-btn"
                        id="af-copy-number-btn"
                        data-copy-value="<?= rg_e($gcash['mobileNumberCopy']) ?>"
                        data-copy-label="GCash number"
                        data-copy-default="Copy Number"
                        aria-label="Copy GCash mobile number <?= rg_e($gcash['mobileNumber']) ?>"
                      >
                        <i data-lucide="copy" class="af-copy-icon-default" aria-hidden="true"></i>
                        <i data-lucide="check" class="af-copy-icon-success" aria-hidden="true"></i>
                        <span class="af-copy-text">Copy Number</span>
                      </button>
                    </div>
                  </div>

                  <p class="af-qr-disclaimer">
                    <i data-lucide="info" aria-hidden="true"></i>
                    <span><?= rg_e($gcash['qrNotice']) ?></span>
                  </p>
                </div>
              </div>
            </section>

            <!-- Right Column: Payment Instructions -->
            <section class="af-card af-instructions-card glass-panel" aria-labelledby="af-instructions-title">
              <div class="af-card-head">
                <div class="af-card-heading-group">
                  <span class="af-section-kicker">How To Top Up</span>
                  <h2 class="af-card-title" id="af-instructions-title">Payment Instructions</h2>
                </div>
                <span class="af-step-count-badge" aria-hidden="true">4 Steps</span>
              </div>

              <ol class="af-steps-list">
                <?php foreach ($instructions as $instruction): ?>
                  <li class="af-step-item">
                    <span class="af-step-num" aria-hidden="true"><?= rg_e((string) $instruction['step']) ?></span>
                    <p class="af-step-text"><?= rg_e($instruction['text']) ?></p>
                  </li>
                <?php endforeach; ?>
              </ol>

              <div class="af-telegram-cta">
                <a
                  href="<?= rg_e($telegram['groupUrl']) ?>"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="btn btn-primary af-telegram-btn"
                  id="af-telegram-btn"
                >
                  <i data-lucide="send" aria-hidden="true"></i>
                  <span><?= rg_e($telegram['buttonLabel']) ?></span>
                  <i data-lucide="external-link" class="af-ext-icon" aria-hidden="true"></i>
                </a>
                <p class="af-telegram-note"><?= rg_e($telegram['helperText']) ?></p>
              </div>
            </section>
          </div>

          <!-- 3. BOTTOM SECTION — Full-Width Recent Transactions Table -->
          <section class="af-transactions-card glass-panel" aria-labelledby="af-transactions-title">
            <div class="af-transactions-head">
              <div class="orders-title-group">
                <div class="orders-heading-row">
                  <h2 class="orders-title" id="af-transactions-title">Recent Transactions</h2>
                  <span class="orders-count-pill">Latest <?= rg_e((string) count($transactions)) ?></span>
                </div>
                <p class="orders-subtitle">Your 10 most recent completed wallet top-ups, newest first.</p>
              </div>
            </div>

            <div
              class="af-table-scroll"
              role="region"
              aria-labelledby="af-transactions-title"
              tabindex="0"
            >
              <table class="af-table">
                <thead>
                  <tr>
                    <th scope="col">Amount</th>
                    <th scope="col">Date &amp; Time</th>
                    <th scope="col">Transaction Reference</th>
                    <th scope="col" class="af-col-status">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($transactions as $tx): ?>
                    <tr class="af-tx-row">
                      <td class="af-cell-amount"><?= rg_e($tx['amountFormatted']) ?></td>
                      <td class="af-cell-date"><?= rg_e($tx['dateTime']) ?></td>
                      <td class="af-cell-ref">
                        <div class="af-ref-wrap">
                          <span class="af-ref-code"><?= rg_e($tx['reference']) ?></span>
                          <button
                            type="button"
                            class="af-ref-copy-btn"
                            data-copy-value="<?= rg_e($tx['reference']) ?>"
                            data-copy-label="Transaction reference"
                            data-copy-default="Copy"
                            aria-label="Copy transaction reference <?= rg_e($tx['reference']) ?>"
                            title="Copy transaction reference"
                          >
                            <i data-lucide="copy" class="af-copy-icon-default" aria-hidden="true"></i>
                            <i data-lucide="check" class="af-copy-icon-success" aria-hidden="true"></i>
                            <span class="af-copy-text">Copy</span>
                          </button>
                        </div>
                      </td>
                      <td class="af-cell-status">
                        <span class="status-badge status-completed">
                          <span class="status-dot" aria-hidden="true"></span>
                          <?= rg_e($tx['statusLabel']) ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <!-- Fullscreen Accessible QR Code Modal -->
  <div
    class="af-qr-modal-backdrop"
    id="af-qr-modal-backdrop"
    aria-hidden="true"
  >
    <div
      class="af-qr-modal glass-panel"
      id="af-qr-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="af-qr-modal-title"
      aria-describedby="af-qr-modal-desc"
      tabindex="-1"
    >
      <button
        type="button"
        class="dash-modal-close af-qr-modal-close"
        id="af-qr-modal-close"
        aria-label="Close QR code preview"
      >
        <i data-lucide="x" aria-hidden="true"></i>
      </button>

      <div class="af-qr-modal-head">
        <span class="dash-modal-eyebrow"><?= rg_e($gcash['providerLabel']) ?> QR Code</span>
        <h2 class="af-qr-modal-title" id="af-qr-modal-title"><?= rg_e($gcash['accountName']) ?></h2>
        <p class="af-qr-modal-number"><?= rg_e($gcash['mobileNumber']) ?></p>
      </div>

      <div class="af-qr-modal-frame">
        <img
          src="<?= rg_e($gcash['qrImage']) ?>"
          alt="<?= rg_e($gcash['qrAlt']) ?>"
          class="af-qr-modal-img"
          width="420"
          height="420"
        />
      </div>

      <p class="af-qr-modal-caption" id="af-qr-modal-desc">
        <i data-lucide="info" aria-hidden="true"></i>
        <span><?= rg_e($gcash['qrNotice']) ?> Press Escape or click outside to close.</span>
      </p>
    </div>
  </div>

  <?php require RG_APP . '/views/dashboard/mobile-nav.php'; ?>
</body>
</html>
