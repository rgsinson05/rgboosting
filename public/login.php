<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';

$ctx = rg_page_context();

if ($ctx['user'] !== null) {
    header('Location: /dashboard.php', true, 302);
    exit;
}

$allowedViews = [
    'login' => ['title' => 'Login | RG Boosting', 'heading' => 'heading-login'],
    'signup' => ['title' => 'Create Account | RG Boosting', 'heading' => 'heading-signup'],
    'forgot' => ['title' => 'Forgot Password | RG Boosting', 'heading' => 'heading-forgot'],
];
$requestedView = isset($_GET['view']) && is_string($_GET['view'])
    ? strtolower(trim($_GET['view']))
    : 'login';
$view = array_key_exists($requestedView, $allowedViews) ? $requestedView : 'login';

$activeLogin = $view === 'login';
$activeSignup = $view === 'signup';
$activeForgot = $view === 'forgot';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= rg_e($allowedViews[$view]['title']) ?></title>
  <meta
    name="description"
    content="Sign in, create an account, or recover your password on RG Boosting — your cheap and fast SMM panel for Pinoys."
  />
  <meta name="theme-color" content="#070B14" />

  <!-- Open Graph Metadata -->
  <meta property="og:type" content="website" />
  <meta property="og:title" content="Account Access | RG Boosting" />
  <meta
    property="og:description"
    content="Sign in or create your RG Boosting account to manage your social media services."
  />
  <meta property="og:site_name" content="RG Boosting" />

  <!-- Favicon (Shared with RG Boosting landing page) -->
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <!-- CSRF + API configuration for the authentication client -->
  <meta name="csrf-token" content="<?= rg_e($ctx['csrfToken']) ?>" />
  <meta name="rg-api-base" content="/api/auth" />
  <meta name="rg-initial-view" content="<?= rg_e($view) ?>" />
  <script nonce="<?= rg_e(rg_csp_nonce()) ?>">
    window.RG_AUTH_CONFIG = Object.freeze({
      csrfToken: <?= json_encode($ctx['csrfToken'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      apiBase: "/api/auth",
      dashboardUrl: "/dashboard.php",
      initialView: <?= json_encode($view, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    });
  </script>

  <!-- Google Fonts: Sora, Inter, JetBrains Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />

  <!-- Authentication Stylesheets -->
  <link rel="stylesheet" href="/css/auth.css" />
  <link rel="stylesheet" href="/css/responsive.css" />

  <!-- Modular Vanilla JavaScript (deferred, order preserved) -->
  <script src="/js/notifications.js" defer></script>
  <script src="/js/validation.js" defer></script>
  <script src="/js/admin-users-mock.js" defer></script>
  <script src="/js/auth.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#auth-main">Skip to authentication form</a>

  <!-- Ambient Animated Background -->
  <div class="auth-bg" aria-hidden="true">
    <div class="auth-grid-overlay"></div>
    <div class="auth-orb auth-orb-blue"></div>
    <div class="auth-orb auth-orb-cyan"></div>
    <div class="auth-orb auth-orb-deep"></div>
  </div>

  <!-- Top Utility Header -->
  <header class="auth-header">
    <div class="auth-header-inner">
      <!-- Temporary Text Logo: Swap inner markup with <img> when official logo is ready -->
      <a href="/index.php" class="brand-logo" aria-label="RG Boosting Home">
        <!--
          FUTURE LOGO REPLACEMENT:
          <img src="assets/images/logo-placeholder.png" alt="RG Boosting" class="brand-logo-img" />
        -->
        <span class="brand-logo-rg">RG</span>
        <span class="brand-logo-text">BOOSTING</span>
      </a>

      <div class="auth-header-right">
        <span class="preview-chip" title="Protected by secure sessions and CSRF tokens">
          <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <span>Secure Account Access</span>
        </span>
        <a href="/index.php" class="back-home-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m15 18-6-6 6-6"></path>
          </svg>
          <span>Back to Home</span>
        </a>
      </div>
    </div>
  </header>

  <!-- Main Authentication Layout -->
  <main id="auth-main" class="auth-main">
    <div class="auth-shell">
      <!-- Brand Showcase Column (Desktop) -->
      <aside class="auth-showcase" aria-label="RG Boosting Platform Highlights">
        <div class="showcase-badge">
          <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path>
          </svg>
          <span>Cheap &amp; Fast SMM Panel for Pinoys</span>
        </div>

        <h1 class="showcase-title">
          One Account.<br />
          <span class="text-gradient">Total Control</span><br />
          Over Your Orders.
        </h1>

        <p class="showcase-copy">
          Access Facebook, Instagram, TikTok, and YouTube social media services from a clean,
          modern dashboard built for everyday Filipino creators and resellers.
        </p>

        <ul class="showcase-highlights" role="list">
          <li class="highlight-card">
            <span class="highlight-icon" aria-hidden="true">
              <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </span>
            <div class="highlight-text">
              <span class="highlight-value">24/7</span>
              <span class="highlight-label">Service Access</span>
            </div>
          </li>
          <li class="highlight-card">
            <span class="highlight-icon" aria-hidden="true">
              <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path>
                <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
              </svg>
            </span>
            <div class="highlight-text">
              <span class="highlight-value">GCash</span>
              <span class="highlight-label">Payment Method</span>
            </div>
          </li>
          <li class="highlight-card">
            <span class="highlight-icon" aria-hidden="true">
              <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
              </svg>
            </span>
            <div class="highlight-text">
              <span class="highlight-value">Easy</span>
              <span class="highlight-label">Ordering Process</span>
            </div>
          </li>
        </ul>

        <div class="showcase-notice">
          <svg class="icon-sm showcase-notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path>
            <path d="m9 12 2 2 4-4"></path>
          </svg>
          <p>
            <strong>Account Security:</strong> Passwords are salted and hashed on the server before
            storage. Sessions use HttpOnly, SameSite cookies and CSRF token validation on every
            authentication request.
          </p>
        </div>
      </aside>

      <!-- Authentication Glass Card -->
      <section class="auth-card" aria-label="Authentication">
        <div class="auth-card-accent" aria-hidden="true"></div>

        <!-- Mobile-only compact tagline -->
        <div class="auth-mobile-intro">
          <span class="mobile-eyebrow">RG Boosting Portal</span>
        </div>

        <!-- Combined Tab Switcher (Visible for Login & Sign Up) -->
        <div class="auth-tabs-wrap" id="auth-tabs-wrap">
          <div class="auth-tabs" role="tablist" aria-label="Authentication options" data-active="<?= $activeSignup ? 'signup' : 'login' ?>">
            <span class="auth-tab-indicator" id="auth-tab-indicator" aria-hidden="true"></span>
            <button
              type="button"
              role="tab"
              id="tab-login"
              class="auth-tab<?= $activeLogin ? ' is-active' : '' ?>"
              aria-selected="<?= $activeLogin ? 'true' : 'false' ?>"
              aria-controls="panel-login"
              data-switch-view="login"
            >
              Login
            </button>
            <button
              type="button"
              role="tab"
              id="tab-signup"
              class="auth-tab<?= $activeSignup ? ' is-active' : '' ?>"
              aria-selected="<?= $activeSignup ? 'true' : 'false' ?>"
              aria-controls="panel-signup"
              data-switch-view="signup"
            >
              Sign Up
            </button>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 1: LOGIN FORM
             =============================================================== -->
        <div
          id="panel-login"
          class="auth-view<?= $activeLogin ? ' is-active' : '' ?>"
          role="tabpanel"
          aria-labelledby="tab-login"
          data-auth-view="login"
          <?= $activeLogin ? '' : 'hidden' ?>
        >
          <div class="auth-view-header">
            <h2 class="auth-title" id="heading-login" tabindex="-1">Welcome Back</h2>
            <p class="auth-subtitle">Sign in to access your RG Boosting account.</p>
          </div>

          <div class="inline-banner" id="login-banner" role="status" aria-live="polite" hidden></div>

          <div class="inline-banner is-error auth-suspended-notice" id="login-suspended-notice" role="alert" aria-live="assertive" hidden>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
            </svg>
            <div class="auth-suspended-body">
              <strong class="auth-suspended-title">Account Suspended</strong>
              <p>Your account has been temporarily suspended.</p>
              <p class="auth-suspended-reason-label"><strong>Reason for suspension:</strong></p>
              <p class="auth-suspended-reason" id="login-suspended-reason"></p>
              <p class="auth-suspended-support">Please contact our support team if you believe this action was made in error.</p>
            </div>
          </div>

          <form id="login-form" class="auth-form" novalidate>
            <!-- Email or Username -->
            <div class="form-group">
              <label class="form-label" for="login-identifier">Email Address or Username</label>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                </span>
                <input
                  type="text"
                  id="login-identifier"
                  name="identifier"
                  class="form-input"
                  placeholder="you@example.com or username"
                  autocomplete="username"
                  spellcheck="false"
                  autocapitalize="none"
                  aria-describedby="login-identifier-error"
                  required
                />
              </div>
              <p class="field-error" id="login-identifier-error" role="alert" hidden></p>
            </div>

            <!-- Password -->
            <div class="form-group">
              <div class="form-label-row">
                <label class="form-label" for="login-password">Password</label>
                <button
                  type="button"
                  class="text-link text-link-sm"
                  data-switch-view="forgot"
                >
                  Forgot Password?
                </button>
              </div>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </svg>
                </span>
                <input
                  type="password"
                  id="login-password"
                  name="password"
                  class="form-input has-trailing-action"
                  placeholder="Enter your password"
                  autocomplete="current-password"
                  aria-describedby="login-password-error"
                  required
                />
                <button
                  type="button"
                  class="password-toggle"
                  data-toggle-password="login-password"
                  aria-label="Show password"
                  aria-pressed="false"
                >
                  <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                    <line x1="2" x2="22" y1="2" y2="22"></line>
                  </svg>
                </button>
              </div>
              <p class="field-error" id="login-password-error" role="alert" hidden></p>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn btn-primary btn-submit" id="login-submit-btn">
              <span class="btn-spinner" aria-hidden="true"></span>
              <span class="btn-label">Login</span>
              <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="m12 5 7 7-7 7"></path>
              </svg>
            </button>
          </form>

          <p class="auth-switch-prompt">
            Don&rsquo;t have an account?
            <button type="button" class="text-link" data-switch-view="signup">
              Create Account
            </button>
          </p>

          <p class="auth-demo-footnote">
            Sessions are secured with HttpOnly cookies. Your password is never stored in the browser.
          </p>
        </div>

        <!-- ===============================================================
             VIEW 2: SIGN UP / REGISTRATION FORM
             =============================================================== -->
        <div
          id="panel-signup"
          class="auth-view<?= $activeSignup ? ' is-active' : '' ?>"
          role="tabpanel"
          aria-labelledby="tab-signup"
          data-auth-view="signup"
          <?= $activeSignup ? '' : 'hidden' ?>
        >
          <div class="auth-view-header">
            <h2 class="auth-title" id="heading-signup" tabindex="-1">Create Your Account</h2>
            <p class="auth-subtitle">Join RG Boosting and get started in minutes.</p>
          </div>

          <div class="inline-banner" id="signup-banner" role="status" aria-live="polite" hidden></div>

          <form id="signup-form" class="auth-form" novalidate>
            <!-- Username -->
            <div class="form-group">
              <div class="form-label-row">
                <label class="form-label" for="signup-username">Username</label>
                <span class="char-counter" id="username-counter" aria-live="polite">0/20</span>
              </div>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="5"></circle>
                    <path d="M20 21a8 8 0 0 0-16 0"></path>
                  </svg>
                </span>
                <input
                  type="text"
                  id="signup-username"
                  name="username"
                  class="form-input"
                  placeholder="e.g. juan_delacruz"
                  maxlength="20"
                  autocomplete="username"
                  spellcheck="false"
                  autocapitalize="none"
                  aria-describedby="signup-username-hint signup-username-error"
                  required
                />
              </div>
              <p class="field-hint" id="signup-username-hint">
                3&ndash;20 characters: letters, numbers, and underscores only.
              </p>
              <p class="field-error" id="signup-username-error" role="alert" hidden></p>
            </div>

            <!-- Email Address -->
            <div class="form-group">
              <label class="form-label" for="signup-email">Email Address</label>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                  </svg>
                </span>
                <input
                  type="email"
                  id="signup-email"
                  name="email"
                  class="form-input"
                  placeholder="you@example.com"
                  autocomplete="email"
                  spellcheck="false"
                  autocapitalize="none"
                  aria-describedby="signup-email-error"
                  required
                />
              </div>
              <p class="field-error" id="signup-email-error" role="alert" hidden></p>
            </div>

            <!-- Password + Live Strength Indicator -->
            <div class="form-group">
              <label class="form-label" for="signup-password">Password</label>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </svg>
                </span>
                <input
                  type="password"
                  id="signup-password"
                  name="password"
                  class="form-input has-trailing-action"
                  placeholder="Create a strong password"
                  autocomplete="new-password"
                  aria-describedby="password-strength-box signup-password-error"
                  required
                />
                <button
                  type="button"
                  class="password-toggle"
                  data-toggle-password="signup-password"
                  aria-label="Show password"
                  aria-pressed="false"
                >
                  <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                    <line x1="2" x2="22" y1="2" y2="22"></line>
                  </svg>
                </button>
              </div>

              <!-- Live Password Strength Meter -->
              <div class="strength-box" id="password-strength-box" data-strength="empty">
                <div class="strength-header">
                  <span class="strength-caption">Password Strength</span>
                  <span class="strength-meta">
                    <span class="strength-score" id="strength-score">0/5</span>
                    <span class="strength-badge" id="strength-label">Not set</span>
                  </span>
                </div>
                <div class="strength-bars" aria-hidden="true">
                  <span class="strength-bar"></span>
                  <span class="strength-bar"></span>
                  <span class="strength-bar"></span>
                  <span class="strength-bar"></span>
                </div>
                <ul class="password-rules" aria-label="Password requirements">
                  <li class="rule-item" data-rule="minLength">
                    <span class="rule-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                    <span>At least 8 characters</span>
                  </li>
                  <li class="rule-item" data-rule="uppercase">
                    <span class="rule-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                    <span>One uppercase letter (A&ndash;Z)</span>
                  </li>
                  <li class="rule-item" data-rule="lowercase">
                    <span class="rule-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                    <span>One lowercase letter (a&ndash;z)</span>
                  </li>
                  <li class="rule-item" data-rule="number">
                    <span class="rule-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                    <span>One number (0&ndash;9)</span>
                  </li>
                  <li class="rule-item" data-rule="special">
                    <span class="rule-icon" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                    <span>One special character (!@#$%&hellip;)</span>
                  </li>
                </ul>
              </div>

              <p class="field-error" id="signup-password-error" role="alert" hidden></p>
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
              <label class="form-label" for="signup-confirm-password">Confirm Password</label>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path>
                    <path d="m9 12 2 2 4-4"></path>
                  </svg>
                </span>
                <input
                  type="password"
                  id="signup-confirm-password"
                  name="confirmPassword"
                  class="form-input has-trailing-action"
                  placeholder="Re-enter your password"
                  autocomplete="new-password"
                  aria-describedby="signup-confirm-feedback signup-confirm-error"
                  required
                />
                <button
                  type="button"
                  class="password-toggle"
                  data-toggle-password="signup-confirm-password"
                  aria-label="Show confirm password"
                  aria-pressed="false"
                >
                  <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                    <line x1="2" x2="22" y1="2" y2="22"></line>
                  </svg>
                </button>
              </div>
              <p class="field-success" id="signup-confirm-feedback" aria-live="polite" hidden></p>
              <p class="field-error" id="signup-confirm-error" role="alert" hidden></p>
            </div>

            <!-- Terms & Conditions + Privacy Policy -->
            <div class="form-group">
              <div class="terms-row">
                <label class="checkbox-label checkbox-label-terms" for="signup-terms">
                  <input
                    type="checkbox"
                    id="signup-terms"
                    name="terms"
                    class="checkbox-input"
                    aria-describedby="signup-terms-error"
                    required
                  />
                  <span class="checkbox-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                  </span>
                  <span class="checkbox-text">
                    I agree to the
                    <button type="button" class="text-link inline-doc-link" data-open-modal="terms">
                      Terms &amp; Conditions
                    </button>
                    and
                    <button type="button" class="text-link inline-doc-link" data-open-modal="privacy">
                      Privacy Policy
                    </button>
                  </span>
                </label>
              </div>
              <p class="field-error" id="signup-terms-error" role="alert" hidden></p>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn btn-primary btn-submit" id="signup-submit-btn">
              <span class="btn-spinner" aria-hidden="true"></span>
              <span class="btn-label">Create Account</span>
              <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="m12 5 7 7-7 7"></path>
              </svg>
            </button>
          </form>

          <p class="auth-switch-prompt">
            Already have an account?
            <button type="button" class="text-link" data-switch-view="login">
              Login
            </button>
          </p>

          <p class="auth-demo-footnote">
            Passwords are hashed on the server and are never saved in browser storage.
          </p>
        </div>

        <!-- ===============================================================
             VIEW 3: FORGOT PASSWORD
             =============================================================== -->
        <div
          id="panel-forgot"
          class="auth-view<?= $activeForgot ? ' is-active' : '' ?>"
          role="region"
          aria-labelledby="heading-forgot"
          data-auth-view="forgot"
          <?= $activeForgot ? '' : 'hidden' ?>
        >
          <button
            type="button"
            class="back-to-login-btn"
            data-switch-view="login"
          >
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="m15 18-6-6 6-6"></path>
            </svg>
            <span>Back to Login</span>
          </button>

          <div class="auth-view-header auth-view-header-forgot">
            <div class="forgot-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="7.5" cy="15.5" r="5.5"></circle>
                <path d="m21 2-9.6 9.6"></path>
                <path d="m15.5 7.5 3 3L22 7l-3-3"></path>
              </svg>
            </div>
            <h2 class="auth-title" id="heading-forgot" tabindex="-1">Reset Your Password</h2>
            <p class="auth-subtitle">
              Enter the email address linked to your account to check password recovery
              availability.
            </p>
          </div>

          <div class="inline-banner" id="forgot-banner" role="status" aria-live="polite" hidden></div>

          <form id="forgot-form" class="auth-form" novalidate>
            <div class="form-group">
              <label class="form-label" for="forgot-email">Email Address</label>
              <div class="input-wrapper">
                <span class="input-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                  </svg>
                </span>
                <input
                  type="email"
                  id="forgot-email"
                  name="email"
                  class="form-input"
                  placeholder="you@example.com"
                  autocomplete="email"
                  spellcheck="false"
                  autocapitalize="none"
                  aria-describedby="forgot-email-error"
                  required
                />
              </div>
              <p class="field-error" id="forgot-email-error" role="alert" hidden></p>
            </div>

            <button type="submit" class="btn btn-primary btn-submit" id="forgot-submit-btn">
              <span class="btn-spinner" aria-hidden="true"></span>
              <span class="btn-label">Send Reset Instructions</span>
              <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m22 2-7 20-4-9-9-4Z"></path>
                <path d="M22 2 11 13"></path>
              </svg>
            </button>
          </form>

          <!-- Recovery unavailable notice (shown when email delivery is not configured) -->
          <div class="forgot-confirmation" id="forgot-confirmation" hidden>
            <div class="confirmation-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <h3 class="confirmation-title" id="forgot-confirmation-title">Password recovery is not yet available</h3>
            <p class="confirmation-text" id="forgot-confirmation-text">
              Email delivery is not configured for this account yet, so no reset email was sent.
              Please contact support for assistance.
            </p>
            <span id="forgot-confirmed-email" hidden></span>
            <div class="confirmation-actions">
              <button type="button" class="btn btn-glass" id="forgot-reset-again-btn">
                Try Another Email
              </button>
              <button type="button" class="btn btn-primary" data-switch-view="login">
                Return to Login
              </button>
            </div>
          </div>

          <p class="auth-demo-footnote">
            Recovery will activate once email delivery is configured.
          </p>
        </div>
      </section>
    </div>
  </main>

  <!-- Compact Auth Footer -->
  <footer class="auth-footer">
    <p class="auth-footer-copy">&copy; 2026 RG Boosting. All rights reserved.</p>
    <div class="auth-footer-links">
      <button type="button" class="footer-doc-btn" data-open-modal="terms">Terms</button>
      <span aria-hidden="true">&middot;</span>
      <button type="button" class="footer-doc-btn" data-open-modal="privacy">Privacy</button>
      <span aria-hidden="true">&middot;</span>
      <a href="https://t.me/rgboosting" target="_blank" rel="noopener noreferrer">Telegram</a>
      <span aria-hidden="true">&middot;</span>
      <a href="mailto:rgestallosinson@gmail.com">Support</a>
    </div>
  </footer>

  <!-- =====================================================================
       LEGAL MODAL / DIALOG (Terms & Conditions / Privacy Policy)
       ===================================================================== -->
  <div
    class="modal-backdrop"
    id="legal-modal-backdrop"
    hidden
  >
    <div
      class="modal-dialog"
      id="legal-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="legal-modal-title"
      aria-describedby="legal-modal-subtitle"
    >
      <div class="modal-header">
        <div class="modal-title-group">
          <span class="modal-eyebrow" id="legal-modal-eyebrow">Legal</span>
          <h2 class="modal-title" id="legal-modal-title">Terms &amp; Conditions</h2>
          <p class="modal-subtitle" id="legal-modal-subtitle">
            Terms for using RG Boosting.
          </p>
        </div>
        <button
          type="button"
          class="modal-close-btn"
          id="legal-modal-close"
          aria-label="Close dialog"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18"></path>
            <path d="m6 6 12 12"></path>
          </svg>
        </button>
      </div>

      <div class="modal-switcher" role="tablist" aria-label="Legal document tabs">
        <button
          type="button"
          role="tab"
          class="modal-tab is-active"
          id="modal-tab-terms"
          aria-selected="true"
          aria-controls="modal-doc-terms"
          data-modal-doc="terms"
        >
          Terms &amp; Conditions
        </button>
        <button
          type="button"
          role="tab"
          class="modal-tab"
          id="modal-tab-privacy"
          aria-selected="false"
          aria-controls="modal-doc-privacy"
          data-modal-doc="privacy"
        >
          Privacy Policy
        </button>
      </div>

      <div class="modal-body" id="legal-modal-body" tabindex="0">
        <!-- Terms Document -->
        <article id="modal-doc-terms" role="tabpanel" aria-labelledby="modal-tab-terms" class="legal-doc">
          <p class="legal-note">
            <strong>Notice:</strong> These Terms &amp; Conditions are working policy copy for the
            current release and may be updated as services launch.
          </p>
          <h3>1. Account Registration</h3>
          <p>
            By creating an RG Boosting account once live services launch, you agree to provide
            accurate account details, maintain a valid email address, and keep your login
            credentials confidential.
          </p>
          <h3>2. Acceptable Use</h3>
          <p>
            RG Boosting services must be used responsibly and in compliance with applicable laws
            and the rules of third-party social media platforms. Misuse, automated abuse, or
            unauthorized access attempts may result in account suspension.
          </p>
          <h3>3. Funds &amp; Payments</h3>
          <p>
            When payments become active, GCash will serve as the designated funding method. Always
            follow official funding instructions shown inside the authenticated dashboard.
          </p>
          <h3>4. Orders &amp; Support</h3>
          <p>
            Customers are responsible for supplying accurate links and order quantities before
            submission. For assistance, reach out via Telegram (<code>@rgboosting</code>) or email
            (<code>rgestallosinson@gmail.com</code>).
          </p>
          <h3>5. Updates to Terms</h3>
          <p>
            These terms may be revised before and after platform launch. Continued use of the
            platform following updates indicates acceptance of the revised terms.
          </p>
        </article>

        <!-- Privacy Document -->
        <article id="modal-doc-privacy" role="tabpanel" aria-labelledby="modal-tab-privacy" class="legal-doc" hidden>
          <p class="legal-note">
            <strong>Privacy Statement:</strong> RG Boosting stores your username, email address,
            and a salted password hash in its MySQL database. Passwords are never stored in
            plaintext or in browser storage.
          </p>
          <h3>1. Data Collection</h3>
          <p>
            RG Boosting collects only the information required to create and maintain your
            account, process orders, and provide customer support (such as username, email
            address, and order history).
          </p>
          <h3>2. Password Handling</h3>
          <p>
            Passwords are protected using strong cryptographic one-way hashing and are never
            stored in plaintext.
          </p>
          <h3>3. Payments &amp; Transactions</h3>
          <p>
            GCash funding references submitted after launch will be used solely to verify and
            credit account balances. RG Boosting does not ask for your GCash MPIN or OTP.
          </p>
          <h3>4. Contact &amp; Data Requests</h3>
          <p>
            If you have questions about privacy or data handling, contact us at
            <code>rgestallosinson@gmail.com</code> or via Telegram at <code>@rgboosting</code>.
          </p>
        </article>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-glass" id="legal-modal-dismiss-btn">
          Close
        </button>
        <button type="button" class="btn btn-primary" id="legal-modal-agree-btn">
          Agree &amp; Close
        </button>
      </div>
    </div>
  </div>

  <!-- Toast Notification Container -->
  <div
    class="toast-container"
    id="toast-container"
    aria-label="Notifications"
    aria-live="polite"
    aria-relevant="additions text"
  ></div>
</body>
</html>
