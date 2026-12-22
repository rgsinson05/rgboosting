/**
 * RG Boosting — Admin Dashboard Overview Interactions
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  const SIDEBAR_STORAGE_KEY = "rg_admin_sidebar_collapsed";
  const DESKTOP_BREAKPOINT = 1024;
  const DATA = window.RG_ADMIN_OVERVIEW_DATA || {};
  const DATE_FILTERS = Array.isArray(DATA.dateFilters) ? DATA.dateFilters : [];
  const METRICS_BY_RANGE = DATA.metricsByRange && typeof DATA.metricsByRange === "object" ? DATA.metricsByRange : {};

  const state = {
    activeRange: typeof DATA.defaultRange === "string" ? DATA.defaultRange : "last_30_days",
    drawerOpen: false,
    dateMenuOpen: false,
    lastDrawerTrigger: null,
  };

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  /* ------------------------------------------------------------------------
     1. COLLAPSIBLE DESKTOP SIDEBAR + MOBILE OFF-CANVAS DRAWER
     ------------------------------------------------------------------------ */
  function initSidebar() {
    const app = document.getElementById("adm-app");
    const sidebar = document.getElementById("adm-sidebar");
    const backdrop = document.getElementById("adm-sidebar-backdrop");
    const collapseBtn = document.getElementById("adm-sidebar-collapse-btn");
    const menuToggle = document.getElementById("adm-menu-toggle");
    const closeBtn = document.getElementById("adm-drawer-close-btn");
    if (!app || !sidebar) return;

    const applyCollapsed = (collapsed) => {
      app.classList.toggle("is-sidebar-collapsed", collapsed);
      if (collapseBtn) {
        collapseBtn.setAttribute("aria-expanded", collapsed ? "false" : "true");
        collapseBtn.setAttribute("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
        collapseBtn.setAttribute("title", collapsed ? "Expand sidebar" : "Collapse sidebar");
      }
    };

    try {
      if (window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === "1") {
        applyCollapsed(true);
      }
    } catch {
      // Ignore storage access errors
    }

    if (collapseBtn) {
      collapseBtn.addEventListener("click", () => {
        const next = !app.classList.contains("is-sidebar-collapsed");
        applyCollapsed(next);
        try {
          window.localStorage.setItem(SIDEBAR_STORAGE_KEY, next ? "1" : "0");
        } catch {
          // Ignore storage access errors
        }
      });
    }

    const closeDrawer = (restoreFocus = false) => {
      if (!state.drawerOpen) return;
      state.drawerOpen = false;
      sidebar.classList.remove("is-drawer-open");
      if (backdrop) backdrop.classList.remove("is-open");
      document.body.classList.remove("adm-drawer-open");
      if (menuToggle) menuToggle.setAttribute("aria-expanded", "false");

      if (restoreFocus && state.lastDrawerTrigger && typeof state.lastDrawerTrigger.focus === "function") {
        state.lastDrawerTrigger.focus();
      }
      state.lastDrawerTrigger = null;
    };

    const openDrawer = (triggerEl) => {
      if (window.innerWidth >= DESKTOP_BREAKPOINT) return;
      closeDateMenu();
      state.drawerOpen = true;
      state.lastDrawerTrigger = triggerEl || document.activeElement;
      sidebar.classList.add("is-drawer-open");
      if (backdrop) backdrop.classList.add("is-open");
      document.body.classList.add("adm-drawer-open");
      if (menuToggle) menuToggle.setAttribute("aria-expanded", "true");
      if (closeBtn) closeBtn.focus();
    };

    if (menuToggle) {
      menuToggle.addEventListener("click", () => {
        if (state.drawerOpen) {
          closeDrawer(true);
        } else {
          openDrawer(menuToggle);
        }
      });
    }

    if (closeBtn) {
      closeBtn.addEventListener("click", () => closeDrawer(true));
    }

    if (backdrop) {
      backdrop.addEventListener("click", () => closeDrawer(true));
    }

    window.addEventListener("resize", () => {
      if (window.innerWidth >= DESKTOP_BREAKPOINT && state.drawerOpen) {
        closeDrawer(false);
      }
    });

    // Placeholder toast for unimplemented admin navigation items
    document.addEventListener("click", (event) => {
      const btn = event.target.closest("[data-admin-coming-soon]");
      if (!btn) return;
      const msg = btn.getAttribute("data-admin-coming-soon") || "This section is not yet implemented.";
      closeDrawer(false);
      notify("info", msg, "Planned Section");
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") {
        if (state.drawerOpen) closeDrawer(true);
        if (state.dateMenuOpen) closeDateMenu(true);
      }
    });
  }

  /* ------------------------------------------------------------------------
     2. DATE RANGE FILTER DROPDOWN & MOCK METRIC UPDATES
     ------------------------------------------------------------------------ */
  function formatShortDate(isoDate) {
    const parsed = new Date(`${isoDate}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) return isoDate;
    return parsed.toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
      year: "numeric",
    });
  }

  function buildCustomMetrics(startIso, endIso) {
    const startMs = Date.parse(`${startIso}T00:00:00`);
    const endMs = Date.parse(`${endIso}T00:00:00`);
    const days = Math.max(1, Math.round((endMs - startMs) / 86400000) + 1);

    // Deterministic mock figures scaled smoothly by selected span length
    const pending = Math.max(2, Math.round(days * 0.9));
    const inProgress = Math.max(4, Math.round(days * 2.8));
    const completed = Math.max(10, Math.round(days * 36.5));
    const cancelled = Math.max(1, Math.round(days * 1.7));
    const totalOrders = pending + inProgress + completed + cancelled;
    const revenue = Math.round(totalOrders * 37.6);
    const profit = Math.round(revenue * 0.382);
    const label = `${formatShortDate(startIso)} – ${formatShortDate(endIso)}`;

    return {
      rangeLabel: label,
      subtitle: `Showing ${days} day${days === 1 ? "" : "s"} (${label})`,
      stats: {
        totalOrders: {
          value: totalOrders.toLocaleString("en-US"),
          delta: `${days}d span`,
          trend: "neutral",
          note: "Selected custom range",
        },
        totalRevenue: {
          value: `₱${revenue.toLocaleString("en-US")}`,
          delta: "Mock est.",
          trend: "neutral",
          note: "Selected custom range",
        },
        estimatedProfit: {
          value: `₱${profit.toLocaleString("en-US")}`,
          delta: "38.2%",
          trend: "neutral",
          note: "Est. margin",
        },
        totalUsers: {
          value: "856",
          delta: "Total",
          trend: "neutral",
          note: "Registered accounts",
        },
      },
      orderMonitoring: {
        pending,
        in_progress: inProgress,
        completed,
        cancelled,
      },
    };
  }

  function applyMetrics(rangeKey, metrics, customSubtitle) {
    const activeLabelEl = document.getElementById("adm-date-active-label");
    const subtitleEl = document.getElementById("adm-range-subtitle");
    const periodPillEl = document.getElementById("adm-monitoring-period");

    if (activeLabelEl) {
      activeLabelEl.textContent = metrics.rangeLabel;
    }

    if (periodPillEl) {
      periodPillEl.textContent = metrics.rangeLabel;
    }

    if (subtitleEl) {
      if (customSubtitle) {
        subtitleEl.textContent = customSubtitle;
      } else {
        const meta = DATE_FILTERS.find((item) => item.key === rangeKey);
        subtitleEl.textContent = meta && meta.subtitle ? meta.subtitle : `Showing activity for ${metrics.rangeLabel}`;
      }
    }

    // Highlight active option
    document.querySelectorAll("[data-date-range]").forEach((opt) => {
      const active = opt.getAttribute("data-date-range") === rangeKey;
      opt.classList.toggle("is-active", active);
      opt.setAttribute("aria-checked", active ? "true" : "false");
    });

    // Subtle visual transition for updated figures
    const valueEls = document.querySelectorAll("[data-kpi-value], [data-monitor-count]");
    valueEls.forEach((el) => el.classList.add("is-updating"));

    window.setTimeout(() => {
      Object.entries(metrics.stats || {}).forEach(([key, entry]) => {
        const valueEl = document.querySelector(`[data-kpi-value="${key}"]`);
        const deltaEl = document.querySelector(`[data-kpi-delta="${key}"]`);
        const noteEl = document.querySelector(`[data-kpi-note="${key}"]`);

        if (valueEl) valueEl.textContent = entry.value;
        if (noteEl) noteEl.textContent = entry.note;
        if (deltaEl) {
          deltaEl.textContent = entry.delta;
          deltaEl.classList.remove("is-up", "is-down", "is-neutral");
          deltaEl.classList.add(`is-${entry.trend || "neutral"}`);
        }
      });

      Object.entries(metrics.orderMonitoring || {}).forEach(([key, count]) => {
        const countEl = document.querySelector(`[data-monitor-count="${key}"]`);
        if (countEl) {
          countEl.textContent = Number(count).toLocaleString("en-US");
        }
        const cardLink = countEl ? countEl.closest(".adm-status-card") : null;
        if (cardLink) {
          const nameEl = cardLink.querySelector(".adm-status-name");
          const label = nameEl ? nameEl.textContent.trim() : key;
          cardLink.setAttribute(
            "aria-label",
            `${label} orders: ${Number(count).toLocaleString("en-US")}. View filtered orders.`
          );
        }
      });

      valueEls.forEach((el) => el.classList.remove("is-updating"));
    }, 90);
  }

  function closeDateMenu(restoreFocus = false) {
    const trigger = document.getElementById("adm-date-trigger");
    const menu = document.getElementById("adm-date-menu");
    if (!trigger || !menu || menu.hidden) return;
    menu.hidden = true;
    trigger.setAttribute("aria-expanded", "false");
    state.dateMenuOpen = false;
    if (restoreFocus) trigger.focus();
  }

  function initDateFilter() {
    const wrapper = document.getElementById("adm-date-filter");
    const trigger = document.getElementById("adm-date-trigger");
    const menu = document.getElementById("adm-date-menu");
    const customPanel = document.getElementById("adm-custom-range");
    const startInput = document.getElementById("adm-custom-start");
    const endInput = document.getElementById("adm-custom-end");
    const errorEl = document.getElementById("adm-custom-error");
    const cancelBtn = document.getElementById("adm-custom-cancel");
    const applyBtn = document.getElementById("adm-custom-apply");
    if (!wrapper || !trigger || !menu) return;

    const showError = (msg) => {
      if (!errorEl) return;
      errorEl.textContent = msg;
      errorEl.hidden = !msg;
    };

    trigger.addEventListener("click", (event) => {
      event.stopPropagation();
      const willOpen = menu.hidden;
      if (willOpen) {
        menu.hidden = false;
        trigger.setAttribute("aria-expanded", "true");
        state.dateMenuOpen = true;
        if (customPanel) {
          customPanel.hidden = state.activeRange !== "custom";
        }
      } else {
        closeDateMenu();
      }
    });

    document.querySelectorAll("[data-date-range]").forEach((optionBtn) => {
      optionBtn.addEventListener("click", () => {
        const key = optionBtn.getAttribute("data-date-range");
        if (!key) return;

        showError("");

        if (key === "custom") {
          if (customPanel) {
            customPanel.hidden = false;
          }
          if (startInput) startInput.focus();
          return;
        }

        const metrics = METRICS_BY_RANGE[key];
        if (!metrics) return;

        state.activeRange = key;
        if (customPanel) customPanel.hidden = true;
        applyMetrics(key, metrics);
        closeDateMenu(true);
      });
    });

    if (cancelBtn) {
      cancelBtn.addEventListener("click", () => {
        showError("");
        if (customPanel) customPanel.hidden = true;
        closeDateMenu(true);
      });
    }

    if (applyBtn) {
      applyBtn.addEventListener("click", () => {
        const startVal = startInput ? startInput.value : "";
        const endVal = endInput ? endInput.value : "";
        if (!startVal || !endVal) {
          showError("Please select both a start date and an end date.");
          return;
        }
        if (Date.parse(`${endVal}T00:00:00`) < Date.parse(`${startVal}T00:00:00`)) {
          showError("End date must be on or after the start date.");
          return;
        }

        showError("");
        state.activeRange = "custom";
        const customMetrics = buildCustomMetrics(startVal, endVal);
        applyMetrics("custom", customMetrics, customMetrics.subtitle);
        closeDateMenu(true);
      });
    }

    document.addEventListener("click", (event) => {
      if (state.dateMenuOpen && !wrapper.contains(event.target)) {
        closeDateMenu();
      }
    });
  }

  /* ------------------------------------------------------------------------
     3. BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initIcons();
    initSidebar();
    initDateFilter();
  });
})();
