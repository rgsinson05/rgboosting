<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';

$ctx = rg_page_context();

if ($ctx['user'] === null) {
    header('Location: /login.php', true, 302);
    exit;
}

$user = $ctx['user'];

$createdAt = new DateTimeImmutable($user['created_at'] ?? 'now', new DateTimeZone('Asia/Manila'));
$lastLoginRaw = $user['last_login_at'] ?? null;
$lastLoginAt = $lastLoginRaw
    ? (new DateTimeImmutable($lastLoginRaw, new DateTimeZone('Asia/Manila')))->format('M j, Y · g:i A')
    : 'First session';

$roleLabel = match ($user['role'] ?? 'user') {
    'admin' => 'Administrator',
    default => 'Member',
};
$statusLabel = match ($user['status'] ?? 'active') {
    'active' => 'Active',
    'suspended' => 'Suspended',
    'inactive' => 'Inactive',
    default => 'Active',
};
$initial = strtoupper(substr((string) $user['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard | RG Boosting</title>
  <meta name="description" content="Manage your RG Boosting account." />
  <meta name="theme-color" content="#070B14" />
  <meta name="csrf-token" content="<?= rg_e($ctx['csrfToken']) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="/css/dashboard.css" />
</head>
<body>
  <a class="skip-link" href="#dashboard-main">Skip to dashboard</a>

  <div class="dash-bg" aria-hidden="true">
    <div class="dash-grid"></div>
    <div class="dash-orb dash-orb-blue"></div>
    <div class="dash-orb dash-orb-cyan"></div>
  </div>

  <header class="dash-header">
    <div class="dash-header-inner">
      <a href="/index.php" class="brand-logo" aria-label="RG Boosting Home">
        <span class="brand-logo-rg">RG</span>
        <span class="brand-logo-text">BOOSTING</span>
      </a>

      <div class="dash-header-actions">
        <a href="/index.php" class="dash-header-link">View Site</a>
        <form action="/api/auth/logout.php" method="post" class="dash-logout-form">
          <input type="hidden" name="csrf_token" value="<?= rg_e($ctx['csrfToken']) ?>" />
          <button type="submit" class="btn btn-glass">Logout</button>
        </form>
      </div>
    </div>
  </header>

  <main id="dashboard-main" class="dash-main">
    <div class="dash-shell">
      <section class="dash-hero glass-panel" aria-labelledby="dash-welcome">
        <div class="dash-avatar" aria-hidden="true"><?= rg_e($initial) ?></div>
        <div class="dash-hero-copy">
          <span class="dash-eyebrow">Account Overview</span>
          <h1 class="dash-title" id="dash-welcome">
            Welcome back, <span class="text-gradient"><?= rg_e((string) $user['username']) ?></span>
          </h1>
          <p class="dash-subtitle">
            You are securely signed in to your RG Boosting account.
          </p>
        </div>
        <span class="dash-status-pill" data-status="<?= rg_e((string) $user['status']) ?>">
          <span class="dash-status-dot" aria-hidden="true"></span>
          <?= rg_e($statusLabel) ?>
        </span>
      </section>

      <section class="dash-grid-layout" aria-label="Account information">
        <article class="dash-card glass-panel">
          <div class="dash-card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="5"></circle>
              <path d="M20 21a8 8 0 0 0-16 0"></path>
            </svg>
          </div>
          <h2 class="dash-card-title">Profile</h2>
          <dl class="dash-info-list">
            <div class="dash-info-row">
              <dt>Username</dt>
              <dd><?= rg_e((string) $user['username']) ?></dd>
            </div>
            <div class="dash-info-row">
              <dt>Email Address</dt>
              <dd><?= rg_e((string) $user['email']) ?></dd>
            </div>
            <div class="dash-info-row">
              <dt>Role</dt>
              <dd><?= rg_e($roleLabel) ?></dd>
            </div>
            <div class="dash-info-row">
              <dt>Account Status</dt>
              <dd><?= rg_e($statusLabel) ?></dd>
            </div>
          </dl>
        </article>

        <article class="dash-card glass-panel">
          <div class="dash-card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <h2 class="dash-card-title">Account Activity</h2>
          <dl class="dash-info-list">
            <div class="dash-info-row">
              <dt>Member Since</dt>
              <dd><?= rg_e($createdAt->format('M j, Y')) ?></dd>
            </div>
            <div class="dash-info-row">
              <dt>Last Login</dt>
              <dd><?= rg_e($lastLoginAt) ?></dd>
            </div>
            <div class="dash-info-row">
              <dt>User ID</dt>
              <dd><code>#<?= rg_e((string) $user['id']) ?></code></dd>
            </div>
            <div class="dash-info-row">
              <dt>Session Security</dt>
              <dd>HttpOnly · SameSite=Lax</dd>
            </div>
          </dl>
        </article>
      </section>

      <section class="dash-coming glass-panel" aria-labelledby="dash-next-title">
        <div>
          <span class="dash-eyebrow">Coming Next</span>
          <h2 class="dash-coming-title" id="dash-next-title">Wallet, Orders &amp; Services</h2>
          <p class="dash-coming-text">
            The complete SMM dashboard &mdash; GCash wallet funding, service catalog, and order
            management &mdash; will be added in upcoming development tasks.
          </p>
        </div>
        <div class="dash-coming-tags" aria-label="Planned features">
          <span class="dash-tag">Wallet</span>
          <span class="dash-tag">Orders</span>
          <span class="dash-tag">Services</span>
        </div>
      </section>
    </div>
  </main>

  <footer class="dash-footer">
    <p>&copy; 2026 RG Boosting. All rights reserved.</p>
  </footer>
</body>
</html>
