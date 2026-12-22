/**
 * RG Boosting — New Order Page (Frontend-Only Sample Catalog & Interactions)
 * Pure Vanilla JavaScript (ES6+), CSP-safe & XSS-safe (textContent/DOM APIs only).
 */

(() => {
  "use strict";

  const PRESET_VALUES = [100, 500, 1000, 5000];

  const PLATFORM_META = {
    instagram: {
      id: "instagram",
      name: "Instagram",
      placeholder: "https://www.instagram.com/username/",
      exampleUrl: "https://www.instagram.com/rg.creator.ph/",
      instruction:
        "Enter a full Instagram profile, post, or reel URL starting with https://. Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["instagram.com", "instagr.am"],
    },
    facebook: {
      id: "facebook",
      name: "Facebook",
      placeholder: "https://www.facebook.com/page-or-post-url",
      exampleUrl: "https://www.facebook.com/rgboosting.official/posts/98412",
      instruction:
        "Enter a full Facebook page, profile, video, or post URL starting with https://. Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["facebook.com", "fb.com", "fb.watch"],
    },
    tiktok: {
      id: "tiktok",
      name: "TikTok",
      placeholder: "https://www.tiktok.com/@username/video/1234567890",
      exampleUrl: "https://www.tiktok.com/@rgboosting/video/744189021",
      instruction:
        "Enter a full TikTok profile or video URL starting with https://. Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["tiktok.com", "vm.tiktok.com", "vt.tiktok.com"],
    },
    youtube: {
      id: "youtube",
      name: "YouTube",
      placeholder: "https://www.youtube.com/watch?v=VIDEO_ID",
      exampleUrl: "https://www.youtube.com/@rgboostingph",
      instruction:
        "Enter a full YouTube channel, video, or Shorts URL (youtube.com or youtu.be). Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["youtube.com", "youtu.be"],
    },
    x: {
      id: "x",
      name: "X",
      placeholder: "https://x.com/username/status/1234567890",
      exampleUrl: "https://x.com/rgboostingph/status/1892014412",
      instruction:
        "Enter a full X (x.com or twitter.com) profile or post URL starting with https://. Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["x.com", "twitter.com"],
    },
    telegram: {
      id: "telegram",
      name: "Telegram",
      placeholder: "https://t.me/channel_or_group",
      exampleUrl: "https://t.me/rgboosting_updates",
      instruction:
        "Enter a full Telegram channel, group, or post URL (t.me or telegram.me). Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["t.me", "telegram.me", "telegram.org"],
    },
    spotify: {
      id: "spotify",
      name: "Spotify",
      placeholder: "https://open.spotify.com/track/TRACK_ID",
      exampleUrl: "https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC",
      instruction:
        "Enter a full Spotify artist, track, album, or playlist URL (open.spotify.com). Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: ["open.spotify.com", "spotify.com"],
    },
    other: {
      id: "other",
      name: "Other",
      placeholder: "https://example.com/your-target-page",
      exampleUrl: "https://threads.net/@rgboosting.ph",
      instruction:
        "Enter any valid http:// or https:// URL for other supported platforms or web pages. Frontend validation checks URL format only and does not verify public accessibility.",
      allowedHosts: null,
    },
  };

  /**
   * Sample frontend catalog.
   * Optional fields (estimatedDelivery, refill, guarantee) are intentionally varied
   * so the Service Information panel renders them only when provided.
   */
  const SERVICES = [
    // Instagram
    {
      id: 101,
      platform: "instagram",
      name: "Instagram Followers · High Retention",
      category: "Followers",
      description:
        "Sample high-retention follower package for public Instagram creator and business profiles.",
      ratePer1k: 20.0,
      min: 100,
      max: 50000,
      estimatedDelivery: "1–6 hours (sample)",
      refill: "30-day refill (sample)",
      guarantee: "Retention guarantee (sample)",
    },
    {
      id: 102,
      platform: "instagram",
      name: "Instagram Post Likes · Fast Speed",
      category: "Likes",
      description:
        "Sample post and reel likes designed for quick engagement previews on single media URLs.",
      ratePer1k: 12.0,
      min: 50,
      max: 25000,
      estimatedDelivery: "15–45 mins (sample)",
    },
    {
      id: 103,
      platform: "instagram",
      name: "Instagram Reels Views · Discovery Boost",
      category: "Views",
      description:
        "Sample Reels and video view counter package with scalable volume limits.",
      ratePer1k: 5.5,
      min: 500,
      max: 100000,
      estimatedDelivery: "10–30 mins (sample)",
      guarantee: "Non-drop views (sample)",
    },
    {
      id: 104,
      platform: "instagram",
      name: "Instagram Story Views · Standard",
      category: "Story Views",
      description:
        "Basic sample story view delivery for active 24-hour Instagram stories.",
      ratePer1k: 9.0,
      min: 100,
      max: 3000,
    },

    // Facebook
    {
      id: 201,
      platform: "facebook",
      name: "Facebook Page Likes & Followers",
      category: "Page Growth",
      description:
        "Sample combined page likes and followers package for public Facebook business pages.",
      ratePer1k: 28.0,
      min: 100,
      max: 20000,
      estimatedDelivery: "4–12 hours (sample)",
      refill: "30-day refill (sample)",
      guarantee: "Drop protection (sample)",
    },
    {
      id: 202,
      platform: "facebook",
      name: "Facebook Post Reactions · PH Mix",
      category: "Reactions",
      description:
        "Sample post likes and reactions for public Facebook photos, status updates, and shares.",
      ratePer1k: 20.0,
      min: 100,
      max: 10000,
      estimatedDelivery: "30–90 mins (sample)",
    },
    {
      id: 203,
      platform: "facebook",
      name: "Facebook Video & Reels Views",
      category: "Views",
      description:
        "Sample view delivery tailored for public Facebook Reels and Watch videos.",
      ratePer1k: 6.5,
      min: 500,
      max: 50000,
      refill: "14-day refill (sample)",
    },

    // TikTok
    {
      id: 301,
      platform: "tiktok",
      name: "TikTok Video Views · Instant Start",
      category: "Views",
      description:
        "High-volume sample TikTok video views formatted for short-form video links.",
      ratePer1k: 3.0,
      min: 500,
      max: 250000,
      estimatedDelivery: "5–20 mins (sample)",
      guarantee: "No-drop counter (sample)",
    },
    {
      id: 302,
      platform: "tiktok",
      name: "TikTok Followers · Creator Standard",
      category: "Followers",
      description:
        "Sample TikTok account followers for public creator handles.",
      ratePer1k: 35.0,
      min: 100,
      max: 25000,
      estimatedDelivery: "2–8 hours (sample)",
      refill: "30-day refill (sample)",
      guarantee: "Retention guarantee (sample)",
    },
    {
      id: 303,
      platform: "tiktok",
      name: "TikTok Video Likes · Steady",
      category: "Likes",
      description:
        "Sample heart likes delivered gradually to a specific TikTok video URL.",
      ratePer1k: 14.5,
      min: 100,
      max: 4000,
    },

    // YouTube
    {
      id: 401,
      platform: "youtube",
      name: "YouTube Subscribers · Non-Drop",
      category: "Subscribers",
      description:
        "Sample channel subscriber growth package with moderated daily pacing.",
      ratePer1k: 170.0,
      min: 100,
      max: 5000,
      estimatedDelivery: "12–48 hours (sample)",
      refill: "60-day refill (sample)",
      guarantee: "Non-drop guarantee (sample)",
    },
    {
      id: 402,
      platform: "youtube",
      name: "YouTube High-Retention Views",
      category: "Views",
      description:
        "Sample video views designed for standard YouTube watch URLs and Shorts.",
      ratePer1k: 45.0,
      min: 500,
      max: 100000,
      estimatedDelivery: "2–6 hours (sample)",
      refill: "30-day refill (sample)",
    },
    {
      id: 403,
      platform: "youtube",
      name: "YouTube Video Likes · Fast",
      category: "Likes",
      description:
        "Sample thumbs-up likes for public YouTube videos and livestreams.",
      ratePer1k: 26.0,
      min: 50,
      max: 10000,
    },

    // X
    {
      id: 501,
      platform: "x",
      name: "X Followers · Profile Authority",
      category: "Followers",
      description:
        "Sample X (formerly Twitter) profile follower package for public accounts.",
      ratePer1k: 65.0,
      min: 100,
      max: 15000,
      estimatedDelivery: "3–12 hours (sample)",
      refill: "30-day refill (sample)",
      guarantee: "Drop protection (sample)",
    },
    {
      id: 502,
      platform: "x",
      name: "X Post Likes & Reposts Bundle",
      category: "Engagement",
      description:
        "Sample post engagement package for individual X status URLs.",
      ratePer1k: 32.0,
      min: 100,
      max: 4500,
      estimatedDelivery: "30–120 mins (sample)",
    },
    {
      id: 503,
      platform: "x",
      name: "X Post Impressions & Views",
      category: "Impressions",
      description:
        "Sample reach and view counter boost for public X posts and media threads.",
      ratePer1k: 7.5,
      min: 1000,
      max: 100000,
    },

    // Telegram
    {
      id: 601,
      platform: "telegram",
      name: "Telegram Channel Members · Steady",
      category: "Members",
      description:
        "Sample channel and supergroup member growth for public Telegram invite links.",
      ratePer1k: 38.0,
      min: 100,
      max: 30000,
      estimatedDelivery: "1–6 hours (sample)",
      refill: "30-day refill (sample)",
      guarantee: "Low-drop guarantee (sample)",
    },
    {
      id: 602,
      platform: "telegram",
      name: "Telegram Post Views · Last 5 Posts",
      category: "Post Views",
      description:
        "Sample view counter boost for public Telegram channel posts.",
      ratePer1k: 4.5,
      min: 500,
      max: 100000,
      estimatedDelivery: "10–30 mins (sample)",
    },
    {
      id: 603,
      platform: "telegram",
      name: "Telegram Post Reactions · Positive Mix",
      category: "Reactions",
      description:
        "Sample emoji reactions for individual Telegram channel announcements.",
      ratePer1k: 16.0,
      min: 100,
      max: 5000,
    },

    // Spotify
    {
      id: 701,
      platform: "spotify",
      name: "Spotify Track Plays · Standard",
      category: "Plays",
      description:
        "Sample stream play count package for public Spotify track URLs.",
      ratePer1k: 42.0,
      min: 1000,
      max: 100000,
      estimatedDelivery: "24–72 hours (sample)",
      guarantee: "Royalty-safe pacing (sample)",
    },
    {
      id: 702,
      platform: "spotify",
      name: "Spotify Artist & Playlist Followers",
      category: "Followers",
      description:
        "Sample follower boost for Spotify artist profiles or public playlists.",
      ratePer1k: 55.0,
      min: 100,
      max: 20000,
      estimatedDelivery: "6–24 hours (sample)",
      refill: "30-day refill (sample)",
    },
    {
      id: 703,
      platform: "spotify",
      name: "Spotify Monthly Listeners · Preview",
      category: "Listeners",
      description:
        "Sample listener visibility package for artist profiles on Spotify.",
      ratePer1k: 88.0,
      min: 500,
      max: 4000,
    },

    // Other
    {
      id: 801,
      platform: "other",
      name: "Threads Profile Followers · Sample",
      category: "Threads",
      description:
        "Sample follower delivery for public Threads profiles via full HTTPS URL.",
      ratePer1k: 48.0,
      min: 100,
      max: 10000,
      estimatedDelivery: "2–8 hours (sample)",
      refill: "14-day refill (sample)",
    },
    {
      id: 802,
      platform: "other",
      name: "LinkedIn Post Reactions · Professional",
      category: "LinkedIn",
      description:
        "Sample post reaction package for public LinkedIn articles and updates.",
      ratePer1k: 95.0,
      min: 100,
      max: 2000,
      estimatedDelivery: "6–18 hours (sample)",
      guarantee: "Steady pacing (sample)",
    },
    {
      id: 803,
      platform: "other",
      name: "Website Traffic · Direct Referral",
      category: "Web Traffic",
      description:
        "Sample direct web visit preview for general landing pages and blogs.",
      ratePer1k: 11.0,
      min: 1000,
      max: 50000,
    },
  ];

  const state = {
    platformId: "instagram",
    serviceId: 101,
    searchQuery: "",
    dropdownOpen: false,
    focusedOptionIndex: -1,
    linkTouched: false,
    qtyTouched: false,
    lastFocusedBeforeModal: null,
  };

  /* ------------------------------------------------------------------------
     HELPERS
     ------------------------------------------------------------------------ */
  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  function formatPeso(amount) {
    const safe = Number.isFinite(amount) ? amount : 0;
    return (
      "₱" +
      safe.toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
    );
  }

  function formatNumber(num) {
    return Number(num).toLocaleString("en-US");
  }

  function getPlatform(platformId = state.platformId) {
    return PLATFORM_META[platformId] || PLATFORM_META.instagram;
  }

  function getServicesForPlatform(platformId = state.platformId) {
    return SERVICES.filter((svc) => svc.platform === platformId);
  }

  function getFilteredServices() {
    const list = getServicesForPlatform(state.platformId);
    const q = state.searchQuery.trim().toLowerCase();
    if (!q) return list;

    return list.filter((svc) => {
      return (
        String(svc.id).includes(q) ||
        svc.name.toLowerCase().includes(q) ||
        svc.category.toLowerCase().includes(q) ||
        svc.description.toLowerCase().includes(q)
      );
    });
  }

  function getSelectedService() {
    return (
      SERVICES.find((svc) => svc.id === state.serviceId && svc.platform === state.platformId) ||
      getServicesForPlatform(state.platformId)[0] ||
      SERVICES[0]
    );
  }

  function createLucideIcon(name) {
    const el = document.createElement("i");
    el.setAttribute("data-lucide", name);
    el.setAttribute("aria-hidden", "true");
    return el;
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  /* ------------------------------------------------------------------------
     VALIDATION LOGIC
     ------------------------------------------------------------------------ */
  function validateTargetLink(rawValue, platformId = state.platformId) {
    const value = String(rawValue || "").trim();
    const platform = getPlatform(platformId);

    if (value === "") {
      return {
        valid: false,
        empty: true,
        message: "Target link is required.",
      };
    }

    if (/\s/.test(value)) {
      return {
        valid: false,
        empty: false,
        message: "URL must not contain spaces.",
      };
    }

    let parsed;
    try {
      parsed = new URL(value);
    } catch {
      return {
        valid: false,
        empty: false,
        message: "Enter a complete URL starting with https:// or http://.",
      };
    }

    if (parsed.protocol !== "https:" && parsed.protocol !== "http:") {
      return {
        valid: false,
        empty: false,
        message: "URL must start with https:// or http://.",
      };
    }

    const hostname = parsed.hostname.toLowerCase().replace(/^www\./, "");
    if (!hostname || !hostname.includes(".") || hostname.startsWith(".") || hostname.endsWith(".")) {
      return {
        valid: false,
        empty: false,
        message: "Enter a valid domain name (e.g., https://example.com/...).",
      };
    }

    if (Array.isArray(platform.allowedHosts) && platform.allowedHosts.length > 0) {
      const matchesPlatform = platform.allowedHosts.some(
        (allowed) => hostname === allowed || hostname.endsWith("." + allowed)
      );
      if (!matchesPlatform) {
        return {
          valid: false,
          empty: false,
          message: `Expected a ${platform.name} link (e.g., ${platform.allowedHosts[0]}). Switch to "Other" for different domains.`,
        };
      }
    }

    return {
      valid: true,
      empty: false,
      value,
      message:
        "Valid URL format (frontend format check only — does not confirm public accessibility).",
    };
  }

  function validateQuantity(rawValue, service = getSelectedService()) {
    const str = String(rawValue ?? "").trim();
    if (str === "") {
      return {
        valid: false,
        empty: true,
        value: null,
        message: `Enter a quantity between ${formatNumber(service.min)} and ${formatNumber(service.max)}.`,
      };
    }

    if (!/^\d+$/.test(str)) {
      return {
        valid: false,
        empty: false,
        value: null,
        message: "Quantity must be a whole number.",
      };
    }

    const num = Number.parseInt(str, 10);
    if (!Number.isSafeInteger(num) || num <= 0) {
      return {
        valid: false,
        empty: false,
        value: null,
        message: "Enter a positive whole number.",
      };
    }

    if (num < service.min) {
      return {
        valid: false,
        empty: false,
        value: num,
        message: `Minimum quantity for this service is ${formatNumber(service.min)}.`,
      };
    }

    if (num > service.max) {
      return {
        valid: false,
        empty: false,
        value: num,
        message: `Maximum quantity for this service is ${formatNumber(service.max)}.`,
      };
    }

    return {
      valid: true,
      empty: false,
      value: num,
      message: "",
    };
  }

  /* ------------------------------------------------------------------------
     DOM RENDERING
     ------------------------------------------------------------------------ */
  function initPlatformCounts() {
    document.querySelectorAll("[data-platform-count]").forEach((el) => {
      const pid = el.getAttribute("data-platform-count");
      const count = getServicesForPlatform(pid).length;
      el.textContent = `${count} service${count === 1 ? "" : "s"}`;
    });
  }

  function renderPlatformSelection() {
    const platform = getPlatform();
    document.querySelectorAll(".no-platform-card").forEach((card) => {
      const isSelected = card.getAttribute("data-platform-id") === state.platformId;
      card.classList.toggle("is-selected", isSelected);
      card.setAttribute("aria-checked", isSelected ? "true" : "false");
    });

    const badge = document.getElementById("selected-platform-badge");
    if (badge) badge.textContent = platform.name;

    const sectionHint = document.getElementById("service-section-hint");
    if (sectionHint) {
      sectionHint.textContent = `Search and choose an available ${platform.name} service.`;
    }

    const countPill = document.getElementById("service-count-pill");
    if (countPill) {
      const count = getServicesForPlatform().length;
      countPill.textContent = `${count} service${count === 1 ? "" : "s"}`;
    }

    const searchInput = document.getElementById("service-search-input");
    if (searchInput) {
      searchInput.placeholder = `Search ${platform.name} services by name, ID, or category...`;
    }

    // Target Link platform guidance
    const linkInput = document.getElementById("target-link-input");
    const linkInstruction = document.getElementById("target-link-instruction");
    const linkExample = document.getElementById("target-link-example");

    if (linkInput) linkInput.placeholder = platform.placeholder;
    if (linkInstruction) linkInstruction.textContent = platform.instruction;
    if (linkExample) linkExample.textContent = platform.exampleUrl;
  }

  function renderServiceDropdownList() {
    const listbox = document.getElementById("service-listbox");
    const emptyEl = document.getElementById("service-dropdown-empty");
    const emptyText = document.getElementById("service-dropdown-empty-text");
    if (!listbox) return;

    const filtered = getFilteredServices();
    listbox.textContent = "";

    if (filtered.length === 0) {
      listbox.hidden = true;
      if (emptyEl) emptyEl.hidden = false;
      if (emptyText) {
        emptyText.textContent = `No ${getPlatform().name} services match "${state.searchQuery.trim()}".`;
      }
      state.focusedOptionIndex = -1;
      return;
    }

    listbox.hidden = false;
    if (emptyEl) emptyEl.hidden = true;

    filtered.forEach((svc, index) => {
      const li = document.createElement("li");
      li.setAttribute("role", "presentation");

      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "no-service-option";
      btn.setAttribute("role", "option");
      btn.setAttribute("data-service-id", String(svc.id));
      btn.setAttribute("data-option-index", String(index));

      const isSelected = svc.id === state.serviceId;
      btn.classList.toggle("is-selected", isSelected);
      btn.classList.toggle("is-focused", index === state.focusedOptionIndex);
      btn.setAttribute("aria-selected", isSelected ? "true" : "false");

      const left = document.createElement("span");
      left.className = "no-opt-left";

      const titleRow = document.createElement("span");
      titleRow.className = "no-opt-title-row";

      const idSpan = document.createElement("span");
      idSpan.className = "no-opt-id";
      idSpan.textContent = `#${svc.id}`;

      const nameSpan = document.createElement("span");
      nameSpan.className = "no-opt-name";
      nameSpan.textContent = svc.name;

      titleRow.append(idSpan, nameSpan);

      const metaSpan = document.createElement("span");
      metaSpan.className = "no-opt-meta";
      metaSpan.textContent = `${svc.category} · Min ${formatNumber(svc.min)} – Max ${formatNumber(svc.max)}`;

      left.append(titleRow, metaSpan);

      const rateSpan = document.createElement("span");
      rateSpan.className = "no-opt-rate";
      rateSpan.textContent = `${formatPeso(svc.ratePer1k)} / 1K`;

      btn.append(left, rateSpan);
      li.appendChild(btn);
      listbox.appendChild(li);
    });
  }

  function renderSelectedServiceUI() {
    const svc = getSelectedService();
    const platform = getPlatform(svc.platform);

    // Dropdown trigger
    const triggerId = document.getElementById("trigger-service-id");
    const triggerName = document.getElementById("trigger-service-name");
    const triggerCat = document.getElementById("trigger-service-category");
    const triggerRate = document.getElementById("trigger-service-rate");

    if (triggerId) triggerId.textContent = `#${svc.id}`;
    if (triggerName) triggerName.textContent = svc.name;
    if (triggerCat) triggerCat.textContent = `${platform.name} · ${svc.category}`;
    if (triggerRate) triggerRate.textContent = `${formatPeso(svc.ratePer1k)} / 1K`;

    // Always-visible Service Info Panel
    const infoPlatformTag = document.getElementById("info-platform-tag");
    const infoCatTag = document.getElementById("info-category-tag");
    const infoName = document.getElementById("info-service-name");
    const infoRate = document.getElementById("info-service-rate");
    const infoDesc = document.getElementById("info-service-desc");
    const infoMetricRate = document.getElementById("info-metric-rate");
    const infoMetricMin = document.getElementById("info-metric-min");
    const infoMetricMax = document.getElementById("info-metric-max");
    const optionalGrid = document.getElementById("info-optional-grid");

    if (infoPlatformTag) infoPlatformTag.textContent = platform.name;
    if (infoCatTag) infoCatTag.textContent = svc.category;
    if (infoName) infoName.textContent = svc.name;
    if (infoRate) infoRate.textContent = formatPeso(svc.ratePer1k);
    if (infoDesc) infoDesc.textContent = svc.description;
    if (infoMetricRate) infoMetricRate.textContent = formatPeso(svc.ratePer1k);
    if (infoMetricMin) infoMetricMin.textContent = formatNumber(svc.min);
    if (infoMetricMax) infoMetricMax.textContent = formatNumber(svc.max);

    // Optional fields: render ONLY when sample data provides them
    if (optionalGrid) {
      optionalGrid.textContent = "";
      const optionalItems = [];
      if (svc.estimatedDelivery) {
        optionalItems.push({
          icon: "clock",
          label: "Estimated Delivery",
          value: svc.estimatedDelivery,
        });
      }
      if (svc.refill) {
        optionalItems.push({
          icon: "refresh-cw",
          label: "Refill Policy",
          value: svc.refill,
        });
      }
      if (svc.guarantee) {
        optionalItems.push({
          icon: "shield-check",
          label: "Guarantee",
          value: svc.guarantee,
        });
      }

      if (optionalItems.length === 0) {
        optionalGrid.hidden = true;
      } else {
        optionalItems.forEach((item) => {
          const chip = document.createElement("div");
          chip.className = "no-optional-chip";

          const iconWrap = document.createElement("span");
          iconWrap.className = "no-optional-icon";
          iconWrap.appendChild(createLucideIcon(item.icon));

          const copy = document.createElement("div");
          copy.className = "no-optional-copy";

          const labelEl = document.createElement("span");
          labelEl.className = "no-optional-label";
          labelEl.textContent = item.label;

          const valueEl = document.createElement("span");
          valueEl.className = "no-optional-value";
          valueEl.textContent = item.value;

          copy.append(labelEl, valueEl);
          chip.append(iconWrap, copy);
          optionalGrid.appendChild(chip);
        });
        optionalGrid.hidden = false;
        refreshIcons();
      }
    }

    // Quantity limits & input bounds
    const qtyInput = document.getElementById("quantity-input");
    const limitsBadge = document.getElementById("quantity-limits-badge");
    if (limitsBadge) {
      limitsBadge.textContent = `Min: ${formatNumber(svc.min)} · Max: ${formatNumber(svc.max)}`;
    }
    if (qtyInput) {
      qtyInput.min = String(svc.min);
      qtyInput.max = String(svc.max);
    }

    renderQuantityPresets();
  }

  function renderQuantityPresets() {
    const svc = getSelectedService();
    const qtyInput = document.getElementById("quantity-input");
    const currentRaw = qtyInput ? qtyInput.value.trim() : "";
    const currentInt = /^\d+$/.test(currentRaw) ? Number.parseInt(currentRaw, 10) : null;

    document.querySelectorAll("[data-qty-preset]").forEach((btn) => {
      const preset = Number.parseInt(btn.getAttribute("data-qty-preset") || "0", 10);
      const outOfBounds = preset < svc.min || preset > svc.max;

      btn.disabled = outOfBounds;
      btn.setAttribute("aria-disabled", outOfBounds ? "true" : "false");

      if (preset < svc.min) {
        btn.title = `Unavailable: below minimum (${formatNumber(svc.min)})`;
      } else if (preset > svc.max) {
        btn.title = `Unavailable: above maximum (${formatNumber(svc.max)})`;
      } else {
        btn.title = `Set quantity to ${formatNumber(preset)}`;
      }

      btn.classList.toggle("is-active", !outOfBounds && currentInt === preset);
    });
  }

  function renderTargetLinkValidation(forceShow = false) {
    const linkInput = document.getElementById("target-link-input");
    const group = document.getElementById("target-link-group");
    const feedback = document.getElementById("target-link-feedback");
    const statusIcon = document.getElementById("target-link-status-icon");
    const clearBtn = document.getElementById("target-link-clear");
    if (!linkInput || !group || !feedback || !statusIcon) return { valid: false };

    const raw = linkInput.value;
    if (clearBtn) {
      clearBtn.hidden = raw === "";
    }

    const result = validateTargetLink(raw);
    const shouldDisplay = forceShow || state.linkTouched || raw.trim() !== "";

    group.classList.remove("is-valid", "is-invalid");
    feedback.classList.remove("is-valid", "is-invalid");
    statusIcon.textContent = "";

    if (!shouldDisplay) {
      feedback.hidden = true;
      feedback.textContent = "";
      linkInput.setAttribute("aria-invalid", "false");
      return result;
    }

    if (result.valid) {
      group.classList.add("is-valid");
      feedback.classList.add("is-valid");
      feedback.textContent = result.message;
      feedback.hidden = false;
      linkInput.setAttribute("aria-invalid", "false");
      statusIcon.appendChild(createLucideIcon("check-circle-2"));
    } else {
      group.classList.add("is-invalid");
      feedback.classList.add("is-invalid");
      feedback.textContent = result.message;
      feedback.hidden = false;
      linkInput.setAttribute("aria-invalid", "true");
      statusIcon.appendChild(createLucideIcon("alert-circle"));
    }

    refreshIcons();
    return result;
  }

  function renderQuantityValidation(forceShow = false) {
    const qtyInput = document.getElementById("quantity-input");
    const group = document.getElementById("quantity-group");
    const feedback = document.getElementById("quantity-feedback");
    if (!qtyInput || !group || !feedback) return { valid: false, value: null };

    const result = validateQuantity(qtyInput.value);
    const shouldDisplay = forceShow || state.qtyTouched;

    group.classList.remove("is-valid", "is-invalid");
    feedback.classList.remove("is-valid", "is-invalid");

    if (result.valid) {
      group.classList.add("is-valid");
      feedback.hidden = true;
      feedback.textContent = "";
      qtyInput.setAttribute("aria-invalid", "false");
    } else if (shouldDisplay || qtyInput.value.trim() !== "") {
      group.classList.add("is-invalid");
      feedback.classList.add("is-invalid");
      feedback.textContent = result.message;
      feedback.hidden = false;
      qtyInput.setAttribute("aria-invalid", "true");
    } else {
      feedback.hidden = true;
      feedback.textContent = "";
      qtyInput.setAttribute("aria-invalid", "false");
    }

    renderQuantityPresets();
    return result;
  }

  function renderInlineSummary() {
    const svc = getSelectedService();
    const platform = getPlatform(svc.platform);
    const linkInput = document.getElementById("target-link-input");
    const qtyInput = document.getElementById("quantity-input");

    const sumPlatform = document.getElementById("summary-platform");
    const sumService = document.getElementById("summary-service");
    const sumLink = document.getElementById("summary-link");
    const sumQty = document.getElementById("summary-quantity");
    const sumRate = document.getElementById("summary-rate");
    const sumTotal = document.getElementById("summary-total");

    const rawLink = linkInput ? linkInput.value.trim() : "";
    const qtyResult = validateQuantity(qtyInput ? qtyInput.value : "", svc);
    const validQty = qtyResult.valid ? qtyResult.value : 0;
    const total = (validQty / 1000) * svc.ratePer1k;

    if (sumPlatform) sumPlatform.textContent = platform.name;
    if (sumService) sumService.textContent = svc.name;
    if (sumLink) {
      if (rawLink !== "") {
        sumLink.textContent = rawLink;
        sumLink.classList.remove("is-placeholder");
      } else {
        sumLink.textContent = "Not entered yet";
        sumLink.classList.add("is-placeholder");
      }
    }
    if (sumQty) {
      sumQty.textContent = qtyResult.valid ? formatNumber(validQty) : "—";
    }
    if (sumRate) sumRate.textContent = formatPeso(svc.ratePer1k);
    if (sumTotal) sumTotal.textContent = formatPeso(total);
  }

  /* ------------------------------------------------------------------------
     DROPDOWN OPEN / CLOSE & SERVICE SELECTION
     ------------------------------------------------------------------------ */
  function setDropdownOpen(open) {
    const trigger = document.getElementById("service-dropdown-trigger");
    const panel = document.getElementById("service-dropdown-panel");
    const searchInput = document.getElementById("service-search-input");
    if (!trigger || !panel) return;

    state.dropdownOpen = open;
    trigger.setAttribute("aria-expanded", open ? "true" : "false");
    panel.hidden = !open;

    if (open) {
      const filtered = getFilteredServices();
      state.focusedOptionIndex = Math.max(
        0,
        filtered.findIndex((svc) => svc.id === state.serviceId)
      );
      renderServiceDropdownList();
      if (searchInput) {
        window.requestAnimationFrame(() => searchInput.focus());
      }
    } else {
      state.focusedOptionIndex = -1;
    }
  }

  function selectPlatform(platformId) {
    if (!PLATFORM_META[platformId] || state.platformId === platformId) {
      setDropdownOpen(false);
      return;
    }

    state.platformId = platformId;
    state.searchQuery = "";

    const searchInput = document.getElementById("service-search-input");
    const searchClear = document.getElementById("service-search-clear");
    if (searchInput) searchInput.value = "";
    if (searchClear) searchClear.hidden = true;

    const platformServices = getServicesForPlatform(platformId);
    if (platformServices.length > 0) {
      state.serviceId = platformServices[0].id;
    }

    setDropdownOpen(false);
    renderPlatformSelection();
    applyServiceChangeAdjustments();
  }

  function selectService(serviceId) {
    const match = SERVICES.find((svc) => svc.id === serviceId && svc.platform === state.platformId);
    if (!match) return;

    state.serviceId = match.id;
    setDropdownOpen(false);

    const trigger = document.getElementById("service-dropdown-trigger");
    if (trigger) trigger.focus();

    applyServiceChangeAdjustments();
  }

  function applyServiceChangeAdjustments() {
    const svc = getSelectedService();
    const qtyInput = document.getElementById("quantity-input");

    if (qtyInput) {
      const currentVal = qtyInput.value.trim();
      if (/^\d+$/.test(currentVal)) {
        const num = Number.parseInt(currentVal, 10);
        if (num < svc.min) {
          qtyInput.value = String(svc.min);
        } else if (num > svc.max) {
          qtyInput.value = String(svc.max);
        }
      } else if (currentVal === "") {
        qtyInput.value = String(Math.min(Math.max(1000, svc.min), svc.max));
      }
    }

    renderSelectedServiceUI();
    renderServiceDropdownList();
    renderTargetLinkValidation(false);
    renderQuantityValidation(false);
    renderInlineSummary();
  }

  /* ------------------------------------------------------------------------
     CONFIRMATION MODAL
     ------------------------------------------------------------------------ */
  function openConfirmModal(orderSnapshot) {
    const backdrop = document.getElementById("confirm-order-modal-backdrop");
    const modal = document.getElementById("confirm-order-modal");
    if (!backdrop || !modal) return;

    state.lastFocusedBeforeModal = document.activeElement;

    const setElText = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = value;
    };

    setElText("confirm-modal-platform", orderSnapshot.platformName);
    setElText("confirm-modal-service", orderSnapshot.service.name);
    setElText("confirm-modal-total", formatPeso(orderSnapshot.total));
    setElText("confirm-modal-quantity", formatNumber(orderSnapshot.quantity));
    setElText("confirm-modal-rate", formatPeso(orderSnapshot.service.ratePer1k));
    setElText("confirm-modal-link", orderSnapshot.link);

    backdrop.hidden = false;
    document.body.classList.add("modal-open");
    modal.focus();
  }

  function closeConfirmModal() {
    const backdrop = document.getElementById("confirm-order-modal-backdrop");
    if (!backdrop || backdrop.hidden) return;

    backdrop.hidden = true;
    document.body.classList.remove("modal-open");

    if (state.lastFocusedBeforeModal && typeof state.lastFocusedBeforeModal.focus === "function") {
      state.lastFocusedBeforeModal.focus();
    }
    state.lastFocusedBeforeModal = null;
  }

  function handleConfirmOrder() {
    const svc = getSelectedService();
    const platform = getPlatform(svc.platform);
    const linkInput = document.getElementById("target-link-input");
    const qtyInput = document.getElementById("quantity-input");

    const linkResult = validateTargetLink(linkInput ? linkInput.value : "");
    const qtyResult = validateQuantity(qtyInput ? qtyInput.value : "", svc);
    if (!linkResult.valid || !qtyResult.valid) {
      closeConfirmModal();
      return;
    }

    const total = (qtyResult.value / 1000) * svc.ratePer1k;
    const previewRef = `PREVIEW-${Math.floor(1000 + Math.random() * 9000)}`;

    closeConfirmModal();

    const banner = document.getElementById("order-success-banner");
    const bannerTitle = document.getElementById("order-success-title");
    const bannerText = document.getElementById("order-success-text");

    if (banner && bannerTitle && bannerText) {
      bannerTitle.textContent = `Order Preview Confirmed (${previewRef})`;
      bannerText.textContent = `${platform.name} — ${svc.name} (${formatNumber(qtyResult.value)} units, estimated ${formatPeso(total)}) for ${linkResult.value}. Frontend confirmation only; no real order was created or billed.`;
      banner.hidden = false;
      banner.scrollIntoView({ behavior: "smooth", block: "nearest" });
    }

    notify(
      "success",
      `${svc.name} (${formatNumber(qtyResult.value)}) preview confirmed for ${formatPeso(total)}. No real order was submitted.`,
      "Order Confirmed (Preview)"
    );
  }

  /* ------------------------------------------------------------------------
     EVENT BINDING
     ------------------------------------------------------------------------ */
  function bindEvents() {
    const platformGrid = document.getElementById("platform-grid");
    const combobox = document.getElementById("service-combobox");
    const dropdownTrigger = document.getElementById("service-dropdown-trigger");
    const searchInput = document.getElementById("service-search-input");
    const searchClear = document.getElementById("service-search-clear");
    const resetSearchBtn = document.getElementById("service-reset-search-btn");
    const listbox = document.getElementById("service-listbox");

    const linkInput = document.getElementById("target-link-input");
    const linkClear = document.getElementById("target-link-clear");
    const useExampleBtn = document.getElementById("use-example-link-btn");

    const qtyInput = document.getElementById("quantity-input");
    const presetsWrap = document.getElementById("quantity-presets");

    const form = document.getElementById("new-order-form");
    const modalBackdrop = document.getElementById("confirm-order-modal-backdrop");
    const modalClose = document.getElementById("confirm-modal-close");
    const modalCancel = document.getElementById("confirm-modal-cancel");
    const modalConfirm = document.getElementById("confirm-modal-submit");
    const bannerDismiss = document.getElementById("order-success-dismiss");

    // 1. Platform card clicks & arrow key navigation
    if (platformGrid) {
      platformGrid.addEventListener("click", (event) => {
        const card = event.target.closest("[data-platform-id]");
        if (!card) return;
        const pid = card.getAttribute("data-platform-id");
        if (pid) selectPlatform(pid);
      });

      platformGrid.addEventListener("keydown", (event) => {
        const cards = Array.from(platformGrid.querySelectorAll("[data-platform-id]"));
        const currentIndex = cards.indexOf(document.activeElement);
        if (currentIndex === -1) return;

        let nextIndex = -1;
        if (event.key === "ArrowRight" || event.key === "ArrowDown") {
          nextIndex = (currentIndex + 1) % cards.length;
        } else if (event.key === "ArrowLeft" || event.key === "ArrowUp") {
          nextIndex = (currentIndex - 1 + cards.length) % cards.length;
        }

        if (nextIndex !== -1) {
          event.preventDefault();
          cards[nextIndex].focus();
          const pid = cards[nextIndex].getAttribute("data-platform-id");
          if (pid) selectPlatform(pid);
        }
      });
    }

    // 2. Searchable Service Dropdown
    if (dropdownTrigger) {
      dropdownTrigger.addEventListener("click", () => {
        setDropdownOpen(!state.dropdownOpen);
      });
    }

    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.searchQuery = searchInput.value;
        if (searchClear) {
          searchClear.hidden = searchInput.value.trim() === "";
        }
        state.focusedOptionIndex = 0;
        renderServiceDropdownList();
      });

      searchInput.addEventListener("keydown", (event) => {
        const filtered = getFilteredServices();
        if (event.key === "ArrowDown") {
          event.preventDefault();
          if (filtered.length > 0) {
            state.focusedOptionIndex = (state.focusedOptionIndex + 1) % filtered.length;
            renderServiceDropdownList();
          }
        } else if (event.key === "ArrowUp") {
          event.preventDefault();
          if (filtered.length > 0) {
            state.focusedOptionIndex =
              (state.focusedOptionIndex - 1 + filtered.length) % filtered.length;
            renderServiceDropdownList();
          }
        } else if (event.key === "Enter") {
          event.preventDefault();
          if (filtered.length > 0) {
            const idx = Math.max(0, Math.min(state.focusedOptionIndex, filtered.length - 1));
            selectService(filtered[idx].id);
          }
        } else if (event.key === "Escape") {
          event.preventDefault();
          setDropdownOpen(false);
          if (dropdownTrigger) dropdownTrigger.focus();
        }
      });
    }

    if (searchClear && searchInput) {
      searchClear.addEventListener("click", () => {
        searchInput.value = "";
        state.searchQuery = "";
        searchClear.hidden = true;
        state.focusedOptionIndex = 0;
        renderServiceDropdownList();
        searchInput.focus();
      });
    }

    if (resetSearchBtn && searchInput) {
      resetSearchBtn.addEventListener("click", () => {
        searchInput.value = "";
        state.searchQuery = "";
        if (searchClear) searchClear.hidden = true;
        state.focusedOptionIndex = 0;
        renderServiceDropdownList();
        searchInput.focus();
      });
    }

    if (listbox) {
      listbox.addEventListener("click", (event) => {
        const opt = event.target.closest("[data-service-id]");
        if (!opt) return;
        const id = Number.parseInt(opt.getAttribute("data-service-id") || "0", 10);
        if (id > 0) selectService(id);
      });
    }

    document.addEventListener("click", (event) => {
      if (state.dropdownOpen && combobox && !combobox.contains(event.target)) {
        setDropdownOpen(false);
      }
    });

    // 3. Target Link
    if (linkInput) {
      linkInput.addEventListener("input", () => {
        if (linkInput.value.trim() !== "") {
          state.linkTouched = true;
        }
        renderTargetLinkValidation(false);
        renderInlineSummary();
      });

      linkInput.addEventListener("blur", () => {
        if (linkInput.value.trim() !== "") {
          state.linkTouched = true;
          renderTargetLinkValidation(true);
        }
      });
    }

    if (linkClear && linkInput) {
      linkClear.addEventListener("click", () => {
        linkInput.value = "";
        state.linkTouched = false;
        renderTargetLinkValidation(false);
        renderInlineSummary();
        linkInput.focus();
      });
    }

    if (useExampleBtn && linkInput) {
      useExampleBtn.addEventListener("click", () => {
        linkInput.value = getPlatform().exampleUrl;
        state.linkTouched = true;
        renderTargetLinkValidation(true);
        renderInlineSummary();
        linkInput.focus();
      });
    }

    // 4. Quantity & Presets
    if (qtyInput) {
      qtyInput.addEventListener("input", () => {
        state.qtyTouched = true;
        renderQuantityValidation(false);
        renderInlineSummary();
      });

      qtyInput.addEventListener("blur", () => {
        state.qtyTouched = true;
        renderQuantityValidation(true);
        renderInlineSummary();
      });
    }

    if (presetsWrap && qtyInput) {
      presetsWrap.addEventListener("click", (event) => {
        const btn = event.target.closest("[data-qty-preset]");
        if (!btn || btn.disabled) return;
        const val = Number.parseInt(btn.getAttribute("data-qty-preset") || "0", 10);
        if (!PRESET_VALUES.includes(val)) return;

        qtyInput.value = String(val);
        state.qtyTouched = true;
        renderQuantityValidation(true);
        renderInlineSummary();
      });
    }

    // 5. Place Order Form Submit -> Validate -> Open Confirmation Modal
    if (form) {
      form.addEventListener("submit", (event) => {
        event.preventDefault();

        state.linkTouched = true;
        state.qtyTouched = true;

        const linkResult = renderTargetLinkValidation(true);
        const qtyResult = renderQuantityValidation(true);
        renderInlineSummary();

        if (!linkResult.valid) {
          if (linkInput) linkInput.focus();
          notify("error", linkResult.message, "Invalid Target Link");
          return;
        }

        if (!qtyResult.valid) {
          if (qtyInput) qtyInput.focus();
          notify("error", qtyResult.message, "Invalid Quantity");
          return;
        }

        const svc = getSelectedService();
        const platform = getPlatform(svc.platform);
        const total = (qtyResult.value / 1000) * svc.ratePer1k;

        openConfirmModal({
          platformName: platform.name,
          service: svc,
          link: linkResult.value,
          quantity: qtyResult.value,
          total,
        });
      });
    }

    // 6. Confirmation Modal Controls
    if (modalClose) modalClose.addEventListener("click", closeConfirmModal);
    if (modalCancel) modalCancel.addEventListener("click", closeConfirmModal);
    if (modalConfirm) modalConfirm.addEventListener("click", handleConfirmOrder);

    if (modalBackdrop) {
      modalBackdrop.addEventListener("click", (event) => {
        if (event.target === modalBackdrop) {
          closeConfirmModal();
        }
      });
    }

    if (bannerDismiss) {
      bannerDismiss.addEventListener("click", () => {
        const banner = document.getElementById("order-success-banner");
        if (banner) banner.hidden = true;
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") {
        if (state.dropdownOpen) {
          setDropdownOpen(false);
        }
        closeConfirmModal();
      }
    });
  }

  /* ------------------------------------------------------------------------
     BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initPlatformCounts();
    renderPlatformSelection();
    renderSelectedServiceUI();
    renderServiceDropdownList();
    renderTargetLinkValidation(false);
    renderQuantityValidation(false);
    renderInlineSummary();
    bindEvents();
    refreshIcons();
  });
})();
