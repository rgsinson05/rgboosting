<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/page.php';

$ctx = rg_page_context(false);
$isAuthenticated = $ctx['user'] !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>RG Boosting | Cheap &amp; Fast SMM Panel for Pinoys</title>
  <meta
    name="description"
    content="Discover RG Boosting, an affordable SMM panel for Pinoys. Explore social media services and get started with a simple ordering experience."
  />
  <meta name="theme-color" content="#070A12" />
  <?php require RG_APP . '/views/theme/head-init.php'; ?>

  <!-- Open Graph Metadata -->
  <meta property="og:type" content="website" />
  <meta property="og:title" content="RG Boosting | Cheap &amp; Fast SMM Panel for Pinoys" />
  <meta
    property="og:description"
    content="Discover RG Boosting, an affordable SMM panel for Pinoys. Explore social media services and get started with a simple ordering experience."
  />
  <meta property="og:site_name" content="RG Boosting" />

  <!-- Favicon Placeholder (Replace with final brand favicon when ready) -->
  <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />

  <!-- Google Fonts: Sora, Inter, JetBrains Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Sora:wght@600;700;800&display=swap"
    rel="stylesheet"
  />

  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="/css/style.css" />
  <!-- Global Theme System (Toggle + Light Mode) -->
  <link rel="stylesheet" href="/css/theme.css" />

  <!-- Lucide Icons (self-hosted, ISC license) -->
  <script src="/assets/vendor/lucide.min.js" defer></script>
  <!-- Global Theme System -->
  <script src="/js/theme.js" defer></script>
  <!-- Main Application Script -->
  <script src="/js/script.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to main content</a>

  <!-- =====================================================================
       SECTION 1: NAVBAR
       ===================================================================== -->
  <header class="site-header" id="site-header">
    <nav class="navbar container" aria-label="Primary Navigation">
      <!-- Temporary Text Logo: Swap markup inside .brand-logo with <img> when official logo is ready -->
      <a href="#home" class="brand-logo" aria-label="RG Boosting Home">
        <!--
          FUTURE LOGO REPLACEMENT:
          <img src="assets/images/logo-placeholder.png" alt="RG Boosting" class="brand-logo-img" />
        -->
        <span class="brand-logo-rg">RG</span>
        <span class="brand-logo-text">BOOSTING</span>
      </a>

      <!-- Desktop Navigation Links -->
      <div class="nav-desktop">
        <ul class="nav-links" role="list">
          <li><a href="#home" class="nav-link is-active" data-nav-section="home">Home</a></li>
          <li><a href="#services" class="nav-link" data-nav-section="services">Services</a></li>
          <li><a href="#how-it-works" class="nav-link" data-nav-section="how-it-works">How It Works</a></li>
          <li><a href="#faq" class="nav-link" data-nav-section="faq">FAQ</a></li>
        </ul>

        <div class="nav-actions">
          <?php
            $themeToggleId = 'theme-toggle-desktop';
            require RG_APP . '/views/theme/toggle.php';
          ?>
          <?php if ($isAuthenticated): ?>
            <a href="/dashboard.php" class="btn btn-ghost nav-login-btn">Dashboard</a>
            <form action="/api/auth/logout.php" method="post" class="nav-logout-form">
              <input type="hidden" name="csrf_token" value="<?= rg_e($ctx['csrfToken']) ?>" />
              <button type="submit" class="btn btn-primary nav-signup-btn">Logout</button>
            </form>
          <?php else: ?>
            <a href="/login.php" class="btn btn-ghost nav-login-btn">Login</a>
            <a href="/register.php" class="btn btn-primary nav-signup-btn">Signup</a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Mobile Theme Toggle & Menu Toggle -->
      <div class="nav-mobile-actions">
        <?php
          $themeToggleId = 'theme-toggle-mobile';
          require RG_APP . '/views/theme/toggle.php';
        ?>
        <button
          type="button"
          class="mobile-menu-toggle"
          id="mobile-menu-toggle"
          aria-label="Open navigation menu"
          aria-expanded="false"
          aria-controls="mobile-nav-drawer"
        >
          <i data-lucide="menu" class="icon-menu" aria-hidden="true"></i>
          <i data-lucide="x" class="icon-close" aria-hidden="true"></i>
        </button>
      </div>
    </nav>

    <!-- Mobile Navigation Overlay & Drawer -->
    <div class="mobile-nav-backdrop" id="mobile-nav-backdrop" hidden></div>
    <div
      class="mobile-nav-drawer"
      id="mobile-nav-drawer"
      role="dialog"
      aria-modal="true"
      aria-label="Mobile Navigation"
      hidden
    >
      <ul class="mobile-nav-list" role="list">
        <li>
          <a href="#home" class="mobile-nav-link is-active" data-nav-section="home">Home</a>
        </li>
        <li>
          <a href="#services" class="mobile-nav-link" data-nav-section="services">Services</a>
        </li>
        <li>
          <a href="#how-it-works" class="mobile-nav-link" data-nav-section="how-it-works">How It Works</a>
        </li>
        <li>
          <a href="#faq" class="mobile-nav-link" data-nav-section="faq">FAQ</a>
        </li>
      </ul>

      <div class="mobile-nav-divider" aria-hidden="true"></div>

      <div class="mobile-nav-actions">
        <?php if ($isAuthenticated): ?>
          <a href="/dashboard.php" class="btn btn-glass btn-full">Dashboard</a>
          <form action="/api/auth/logout.php" method="post" class="mobile-logout-form">
            <input type="hidden" name="csrf_token" value="<?= rg_e($ctx['csrfToken']) ?>" />
            <button type="submit" class="btn btn-primary btn-full">Logout</button>
          </form>
        <?php else: ?>
          <a href="/login.php" class="btn btn-glass btn-full">Login</a>
          <a href="/register.php" class="btn btn-primary btn-full">Signup</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main id="main-content">
    <!-- ===================================================================
         SECTION 2: HERO SECTION
         =================================================================== -->
    <section class="hero section" id="home" aria-labelledby="hero-title">
      <!-- Subtle Ambient Background Layers -->
      <div class="hero-bg" aria-hidden="true">
        <div class="hero-grid-pattern"></div>
        <div class="hero-orb hero-orb-blue"></div>
        <div class="hero-orb hero-orb-cyan"></div>
        <div class="hero-float-accent hero-float-1"></div>
        <div class="hero-float-accent hero-float-2"></div>
      </div>

      <div class="container hero-container">
        <div class="hero-content reveal">
          <!-- Hero Badge -->
          <div class="hero-badge">
            <i data-lucide="sparkles" class="hero-badge-icon" aria-hidden="true"></i>
            <span>YOUR TRUSTED SMM PANEL FOR PINOYS</span>
          </div>

          <!-- Main Headline -->
          <h1 class="hero-title" id="hero-title">
            Grow Your <span class="text-gradient">Social Media.</span>
            <span class="hero-title-break">Faster.</span>
          </h1>

          <!-- Hero Description -->
          <p class="hero-description">
            Boost your social media presence with affordable and reliable social media services.
            Get started with RG Boosting and manage your orders with ease.
          </p>

          <!-- Primary & Secondary CTAs -->
          <div class="hero-cta-group">
            <a href="/register.php" class="btn btn-primary btn-lg">
              <span>Get Started</span>
              <i data-lucide="arrow-right" class="btn-icon" aria-hidden="true"></i>
            </a>
            <a href="#services" class="btn btn-glass btn-lg">
              <span>Explore Services</span>
              <i data-lucide="layers" class="btn-icon" aria-hidden="true"></i>
            </a>
          </div>

          <!-- Hero Highlights / Stats Strip -->
          <div class="hero-stats" aria-label="Platform Highlights">
            <div class="hero-stat-item">
              <span class="hero-stat-value">24/7</span>
              <span class="hero-stat-label">Service Access</span>
            </div>
            <div class="hero-stat-divider" aria-hidden="true"></div>
            <div class="hero-stat-item">
              <span class="hero-stat-value">GCash</span>
              <span class="hero-stat-label">Payment Method</span>
            </div>
            <div class="hero-stat-divider" aria-hidden="true"></div>
            <div class="hero-stat-item">
              <span class="hero-stat-value">Easy</span>
              <span class="hero-stat-label">Ordering Process</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 3: FEATURED SERVICES
         =================================================================== -->
    <section class="services section" id="services" aria-labelledby="services-title">
      <div class="container">
        <div class="section-header reveal">
          <span class="section-eyebrow">Featured Platforms</span>
          <h2 class="section-title" id="services-title">Explore Our Services</h2>
          <p class="section-subtitle">
            Find the social media services you need, all in one place.
          </p>
        </div>

        <div class="services-grid">
          <!-- Card 1: Facebook -->
          <article class="service-card glass-card reveal" style="--reveal-delay: 0ms;">
            <div class="service-card-accent" aria-hidden="true"></div>
            <div class="service-card-top">
              <div class="service-icon-box" aria-hidden="true">
                <i data-lucide="thumbs-up" class="service-icon"></i>
              </div>
              <span class="platform-tag">FB</span>
            </div>
            <div class="service-card-body">
              <h3 class="service-card-title">Facebook</h3>
              <p class="service-card-desc">
                Social media services to support your Facebook presence.
              </p>
            </div>
            <div class="service-card-footer">
              <a
                href="#services-facebook"
                class="service-link"
                data-future-route="/services.php?platform=facebook"
                data-route-label="Facebook Services"
              >
                <span>Explore Services</span>
                <i data-lucide="arrow-up-right" class="service-link-icon" aria-hidden="true"></i>
              </a>
            </div>
          </article>

          <!-- Card 2: Instagram -->
          <article class="service-card glass-card reveal" style="--reveal-delay: 80ms;">
            <div class="service-card-accent" aria-hidden="true"></div>
            <div class="service-card-top">
              <div class="service-icon-box" aria-hidden="true">
                <i data-lucide="camera" class="service-icon"></i>
              </div>
              <span class="platform-tag">IG</span>
            </div>
            <div class="service-card-body">
              <h3 class="service-card-title">Instagram</h3>
              <p class="service-card-desc">
                Discover services for your Instagram profile.
              </p>
            </div>
            <div class="service-card-footer">
              <a
                href="#services-instagram"
                class="service-link"
                data-future-route="/services.php?platform=instagram"
                data-route-label="Instagram Services"
              >
                <span>Explore Services</span>
                <i data-lucide="arrow-up-right" class="service-link-icon" aria-hidden="true"></i>
              </a>
            </div>
          </article>

          <!-- Card 3: TikTok -->
          <article class="service-card glass-card reveal" style="--reveal-delay: 160ms;">
            <div class="service-card-accent" aria-hidden="true"></div>
            <div class="service-card-top">
              <div class="service-icon-box" aria-hidden="true">
                <i data-lucide="music" class="service-icon"></i>
              </div>
              <span class="platform-tag">TT</span>
            </div>
            <div class="service-card-body">
              <h3 class="service-card-title">TikTok</h3>
              <p class="service-card-desc">
                Explore services for your TikTok account.
              </p>
            </div>
            <div class="service-card-footer">
              <a
                href="#services-tiktok"
                class="service-link"
                data-future-route="/services.php?platform=tiktok"
                data-route-label="TikTok Services"
              >
                <span>Explore Services</span>
                <i data-lucide="arrow-up-right" class="service-link-icon" aria-hidden="true"></i>
              </a>
            </div>
          </article>

          <!-- Card 4: YouTube -->
          <article class="service-card glass-card reveal" style="--reveal-delay: 240ms;">
            <div class="service-card-accent" aria-hidden="true"></div>
            <div class="service-card-top">
              <div class="service-icon-box" aria-hidden="true">
                <i data-lucide="play" class="service-icon"></i>
              </div>
              <span class="platform-tag">YT</span>
            </div>
            <div class="service-card-body">
              <h3 class="service-card-title">YouTube</h3>
              <p class="service-card-desc">
                Find services for your YouTube channel.
              </p>
            </div>
            <div class="service-card-footer">
              <a
                href="#services-youtube"
                class="service-link"
                data-future-route="/services.php?platform=youtube"
                data-route-label="YouTube Services"
              >
                <span>Explore Services</span>
                <i data-lucide="arrow-up-right" class="service-link-icon" aria-hidden="true"></i>
              </a>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 4: HOW IT WORKS
         =================================================================== -->
    <section class="how-it-works section" id="how-it-works" aria-labelledby="how-title">
      <div class="container">
        <div class="section-header reveal">
          <span class="section-eyebrow">Simple Workflow</span>
          <h2 class="section-title" id="how-title">Get Started in 3 Simple Steps</h2>
          <p class="section-subtitle">
            Starting with RG Boosting is simple. Follow these three steps.
          </p>
        </div>

        <ol class="steps-grid" role="list">
          <!-- Step 01 -->
          <li class="step-card glass-card reveal" style="--reveal-delay: 0ms;">
            <div class="step-header">
              <span class="step-number" aria-hidden="true">01</span>
              <div class="step-icon-box" aria-hidden="true">
                <i data-lucide="user-plus" class="step-icon"></i>
              </div>
            </div>
            <h3 class="step-title">Create Your Account</h3>
            <p class="step-desc">
              Register for a free RG Boosting account to access our services and manage your orders.
            </p>
            <div class="step-connector" aria-hidden="true"></div>
          </li>

          <!-- Step 02 -->
          <li class="step-card glass-card reveal" style="--reveal-delay: 100ms;">
            <div class="step-header">
              <span class="step-number" aria-hidden="true">02</span>
              <div class="step-icon-box" aria-hidden="true">
                <i data-lucide="wallet" class="step-icon"></i>
              </div>
            </div>
            <h3 class="step-title">Add Funds</h3>
            <p class="step-desc">
              Add balance to your account using GCash to prepare for your first order.
            </p>
            <div class="payment-indicator">
              <i data-lucide="smartphone" class="payment-indicator-icon" aria-hidden="true"></i>
              <span>GCash Payment Supported</span>
            </div>
            <div class="step-connector" aria-hidden="true"></div>
          </li>

          <!-- Step 03 -->
          <li class="step-card glass-card reveal" style="--reveal-delay: 200ms;">
            <div class="step-header">
              <span class="step-number" aria-hidden="true">03</span>
              <div class="step-icon-box" aria-hidden="true">
                <i data-lucide="shopping-cart" class="step-icon"></i>
              </div>
            </div>
            <h3 class="step-title">Place Your Order</h3>
            <p class="step-desc">
              Choose your preferred service, enter the required details, and submit your order.
            </p>
          </li>
        </ol>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 5: FAQ
         =================================================================== -->
    <section class="faq section" id="faq" aria-labelledby="faq-title">
      <div class="container faq-container">
        <div class="section-header reveal">
          <span class="section-eyebrow">Support &amp; Clarity</span>
          <h2 class="section-title" id="faq-title">Frequently Asked Questions</h2>
          <p class="section-subtitle">
            Got questions? Here are some answers to help you get started.
          </p>
        </div>

        <div class="faq-list reveal" data-faq-accordion>
          <!-- FAQ 1 -->
          <div class="faq-item glass-card">
            <h3 class="faq-heading">
              <button
                type="button"
                class="faq-trigger"
                id="faq-btn-1"
                aria-expanded="false"
                aria-controls="faq-panel-1"
              >
                <span class="faq-question">What is RG Boosting?</span>
                <span class="faq-chevron-wrap" aria-hidden="true">
                  <i data-lucide="chevron-down" class="faq-chevron"></i>
                </span>
              </button>
            </h3>
            <div
              class="faq-panel"
              id="faq-panel-1"
              role="region"
              aria-labelledby="faq-btn-1"
            >
              <div class="faq-panel-inner">
                <p class="faq-answer">
                  RG Boosting is an SMM panel where users can explore and purchase social media
                  services through one platform.
                </p>
              </div>
            </div>
          </div>

          <!-- FAQ 2 -->
          <div class="faq-item glass-card">
            <h3 class="faq-heading">
              <button
                type="button"
                class="faq-trigger"
                id="faq-btn-2"
                aria-expanded="false"
                aria-controls="faq-panel-2"
              >
                <span class="faq-question">How do I add funds to my account?</span>
                <span class="faq-chevron-wrap" aria-hidden="true">
                  <i data-lucide="chevron-down" class="faq-chevron"></i>
                </span>
              </button>
            </h3>
            <div
              class="faq-panel"
              id="faq-panel-2"
              role="region"
              aria-labelledby="faq-btn-2"
            >
              <div class="faq-panel-inner">
                <p class="faq-answer">
                  RG Boosting will support GCash as its designated payment method. Follow the
                  available funding instructions when the payment feature becomes active.
                </p>
              </div>
            </div>
          </div>

          <!-- FAQ 3 -->
          <div class="faq-item glass-card">
            <h3 class="faq-heading">
              <button
                type="button"
                class="faq-trigger"
                id="faq-btn-3"
                aria-expanded="false"
                aria-controls="faq-panel-3"
              >
                <span class="faq-question">How do I place an order?</span>
                <span class="faq-chevron-wrap" aria-hidden="true">
                  <i data-lucide="chevron-down" class="faq-chevron"></i>
                </span>
              </button>
            </h3>
            <div
              class="faq-panel"
              id="faq-panel-3"
              role="region"
              aria-labelledby="faq-btn-3"
            >
              <div class="faq-panel-inner">
                <p class="faq-answer">
                  Create an account, add funds to your balance, choose a service, enter the
                  required information, and submit your order.
                </p>
              </div>
            </div>
          </div>

          <!-- FAQ 4 -->
          <div class="faq-item glass-card">
            <h3 class="faq-heading">
              <button
                type="button"
                class="faq-trigger"
                id="faq-btn-4"
                aria-expanded="false"
                aria-controls="faq-panel-4"
              >
                <span class="faq-question">How can I contact customer support?</span>
                <span class="faq-chevron-wrap" aria-hidden="true">
                  <i data-lucide="chevron-down" class="faq-chevron"></i>
                </span>
              </button>
            </h3>
            <div
              class="faq-panel"
              id="faq-panel-4"
              role="region"
              aria-labelledby="faq-btn-4"
            >
              <div class="faq-panel-inner">
                <p class="faq-answer">
                  You can reach RG Boosting through our Telegram contact or email address listed
                  in the website footer.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 6: FINAL CTA
         =================================================================== -->
    <section class="final-cta section" id="get-started" aria-labelledby="cta-title">
      <div class="container">
        <div class="cta-box reveal">
          <div class="cta-glow cta-glow-left" aria-hidden="true"></div>
          <div class="cta-glow cta-glow-right" aria-hidden="true"></div>

          <div class="cta-content">
            <h2 class="cta-title" id="cta-title">Ready to Boost Your Social Media?</h2>
            <p class="cta-description">
              Join RG Boosting and get started with an easier way to manage your social media
              services.
            </p>
            <div class="cta-action-wrap">
              <?php if ($isAuthenticated): ?>
                <a href="/dashboard.php" class="btn btn-primary btn-lg">
                  <span>Go to Dashboard</span>
                  <i data-lucide="arrow-right" class="btn-icon" aria-hidden="true"></i>
                </a>
              <?php else: ?>
                <a href="/register.php" class="btn btn-primary btn-lg">
                  <span>Create Your Account</span>
                  <i data-lucide="arrow-right" class="btn-icon" aria-hidden="true"></i>
                </a>
              <?php endif; ?>
            </div>
            <p class="cta-secondary-text">Simple. Convenient. Built for Pinoys.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- =====================================================================
       SECTION 7: FOOTER
       ===================================================================== -->
  <footer class="site-footer" id="footer">
    <div class="container">
      <div class="footer-grid">
        <!-- Column 1: Brand -->
        <div class="footer-brand">
          <a href="#home" class="brand-logo" aria-label="RG Boosting Home">
            <span class="brand-logo-rg">RG</span>
            <span class="brand-logo-text">BOOSTING</span>
          </a>
          <p class="footer-tagline">
            RG Boosting — Cheap &amp; Fast SMM Panel for Pinoys.
          </p>
        </div>

        <!-- Column 2: Quick Links -->
        <div class="footer-column">
          <h2 class="footer-heading">Quick Links</h2>
          <ul class="footer-links" role="list">
            <li><a href="#home" class="footer-link">Home</a></li>
            <li><a href="#services" class="footer-link">Services</a></li>
            <li>
              <a
                href="#terms"
                class="footer-link"
                data-future-route="/terms.php"
                data-route-label="Terms of Service"
              >
                Terms
              </a>
            </li>
            <li>
              <a
                href="#privacy"
                class="footer-link"
                data-future-route="/privacy.php"
                data-route-label="Privacy Policy"
              >
                Privacy
              </a>
            </li>
          </ul>
        </div>

        <!-- Column 3: Contact -->
        <div class="footer-column">
          <h2 class="footer-heading">Contact</h2>
          <ul class="footer-contact-list" role="list">
            <li>
              <a
                href="https://t.me/rgboosting"
                class="footer-contact-link"
                target="_blank"
                rel="noopener noreferrer"
              >
                <span class="footer-contact-icon" aria-hidden="true">
                  <i data-lucide="send"></i>
                </span>
                <span>@rgboosting</span>
              </a>
            </li>
            <li>
              <a href="mailto:rgestallosinson@gmail.com" class="footer-contact-link">
                <span class="footer-contact-icon" aria-hidden="true">
                  <i data-lucide="mail"></i>
                </span>
                <span>rgestallosinson@gmail.com</span>
              </a>
            </li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <p class="footer-copyright">&copy; 2026 RG Boosting. All rights reserved.</p>
      </div>
    </div>
  </footer>

  <!-- Non-blocking Placeholder Route Notice (For Future PHP/MySQL Pages) -->
  <div
    class="route-toast"
    id="route-toast"
    role="status"
    aria-live="polite"
    aria-atomic="true"
    hidden
  >
    <div class="route-toast-icon" aria-hidden="true">
      <i data-lucide="info"></i>
    </div>
    <div class="route-toast-body">
      <p class="route-toast-title" id="route-toast-title">Placeholder Destination</p>
      <p class="route-toast-text" id="route-toast-text"></p>
    </div>
    <button
      type="button"
      class="route-toast-close"
      id="route-toast-close"
      aria-label="Dismiss notification"
    >
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>
</body>
</html>
