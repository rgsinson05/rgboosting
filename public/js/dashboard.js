/**
 * RG Boosting — Client Dashboard Overview Interactions
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  const SIDEBAR_STORAGE_KEY = "rg_dash_sidebar_collapsed";
  const DATA = window.RG_DASHBOARD_DATA || {};
  const ORDERS = Array.isArray(DATA.orders) ? DATA.orders : [];
  const ORDER_MAP = new Map(ORDERS.map((order) => [String(order.id), order]));

  const STATUS_CLASSES = [
    "status-pending",
    "status-processing",
    "status-completed",
    "status-cancelled",
  ];

  const MOBILE_NAV_PARENT = {
    "add-funds": "funds",
    transactions: "funds",
    services: "more",
    support: "more",
    account: "more",
    settings: "more",
  };

  const state = {
    activeFilter: "all",
    searchQuery: "",
    activeNav: "dashboard",
    lastFocusedBeforeModal: null,
    currentModalOrderId: null,
    activeSheetId: null,
    lastSheetTrigger: null,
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
     1. FLOATING SIDEBAR COLLAPSE & ACTIVE NAVIGATION
     ------------------------------------------------------------------------ */
  function initSidebar() {
    const app = document.getElementById("dash-app");
    const collapseBtn = document.getElementById("sidebar-collapse-btn");
    if (!app || !collapseBtn) return;

    const applyCollapsed = (collapsed) => {
      app.classList.toggle("is-sidebar-collapsed", collapsed);
      collapseBtn.setAttribute("aria-expanded", collapsed ? "false" : "true");
      collapseBtn.setAttribute("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
    };

    try {
      const saved = window.localStorage.getItem(SIDEBAR_STORAGE_KEY);
      if (saved === "1") {
        applyCollapsed(true);
      }
    } catch {
      // Ignore storage access restrictions
    }

    collapseBtn.addEventListener("click", () => {
      const next = !app.classList.contains("is-sidebar-collapsed");
      applyCollapsed(next);
      try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, next ? "1" : "0");
      } catch {
        // Ignore storage access restrictions
      }
    });
  }

  function setActiveNav(navKey) {
    state.activeNav = navKey;
    const mobileActiveKey = MOBILE_NAV_PARENT[navKey] || navKey;
    const navButtons = document.querySelectorAll("[data-nav-key]");
    navButtons.forEach((btn) => {
      const btnKey = btn.getAttribute("data-nav-key");
      const isMobileBarBtn = Boolean(btn.closest("#mobile-bottom-nav"));
      const isMatch = isMobileBarBtn ? btnKey === mobileActiveKey : btnKey === navKey;
      btn.classList.toggle("is-active", isMatch);
      if (isMatch) {
        btn.setAttribute("aria-current", "page");
      } else {
        btn.removeAttribute("aria-current");
      }
    });
  }

  function closeMobileSheet(options = {}) {
    const { restoreFocus = false } = options;
    const backdrop = document.getElementById("mobile-sheet-backdrop");
    const activeId = state.activeSheetId;

    document.querySelectorAll(".mobile-sheet.is-open").forEach((sheet) => {
      sheet.classList.remove("is-open");
      sheet.setAttribute("aria-hidden", "true");
    });

    document.querySelectorAll("[data-sheet-toggle]").forEach((btn) => {
      btn.setAttribute("aria-expanded", "false");
    });

    if (backdrop) {
      backdrop.classList.remove("is-open");
    }

    document.body.classList.remove("sheet-open");

    const triggerToFocus = state.lastSheetTrigger;
    state.activeSheetId = null;
    state.lastSheetTrigger = null;

    if (restoreFocus && activeId && triggerToFocus && typeof triggerToFocus.focus === "function") {
      triggerToFocus.focus();
    }
  }

  function openMobileSheet(sheetId, triggerEl) {
    const sheet = document.getElementById(sheetId);
    const backdrop = document.getElementById("mobile-sheet-backdrop");
    if (!sheet || !backdrop) return;

    closeAllDropdowns();

    // If switching from another sheet, close the previous one without restoring focus
    if (state.activeSheetId && state.activeSheetId !== sheetId) {
      closeMobileSheet({ restoreFocus: false });
    }

    state.activeSheetId = sheetId;
    state.lastSheetTrigger = triggerEl || document.activeElement;

    document.querySelectorAll("[data-sheet-toggle]").forEach((btn) => {
      const matches = btn.getAttribute("data-sheet-toggle") === sheetId;
      btn.setAttribute("aria-expanded", matches ? "true" : "false");
    });

    backdrop.classList.add("is-open");
    sheet.classList.add("is-open");
    sheet.setAttribute("aria-hidden", "false");
    document.body.classList.add("sheet-open");
    sheet.focus();
  }

  function initMobileSheets() {
    const backdrop = document.getElementById("mobile-sheet-backdrop");
    if (backdrop) {
      backdrop.addEventListener("click", () => {
        closeMobileSheet({ restoreFocus: true });
      });
    }

    document.querySelectorAll("[data-sheet-close]").forEach((btn) => {
      btn.addEventListener("click", () => {
        closeMobileSheet({ restoreFocus: true });
      });
    });

    window.addEventListener("resize", () => {
      if (window.innerWidth >= 768 && state.activeSheetId) {
        closeMobileSheet({ restoreFocus: false });
      }
    });
  }

  function initNavigationAndComingSoon() {
    document.addEventListener("click", (event) => {
      const sheetTrigger = event.target.closest("[data-sheet-toggle]");
      if (sheetTrigger) {
        const targetSheetId = sheetTrigger.getAttribute("data-sheet-toggle");
        if (!targetSheetId) return;
        if (state.activeSheetId === targetSheetId) {
          closeMobileSheet({ restoreFocus: true });
        } else {
          openMobileSheet(targetSheetId, sheetTrigger);
        }
        return;
      }

      const navTrigger = event.target.closest("[data-nav-key]");
      if (navTrigger) {
        if (navTrigger.tagName === "A") {
          return;
        }
        const key = navTrigger.getAttribute("data-nav-key") || "dashboard";
        const comingSoonMsg = navTrigger.getAttribute("data-coming-soon");
        closeMobileSheet({ restoreFocus: false });
        setActiveNav(key);

        if (navTrigger.tagName === "A" && navTrigger.getAttribute("href")) {
          const targetHref = navTrigger.getAttribute("href");
          if (targetHref === window.location.pathname) {
            event.preventDefault();
            window.scrollTo({ top: 0, behavior: "smooth" });
          }
          return;
        }

        if (comingSoonMsg) {
          notify("info", comingSoonMsg, "Coming Soon");
          return;
        }

        setActiveNav(key);
        return;
      }

      const comingSoonTrigger = event.target.closest("[data-coming-soon]");
      if (comingSoonTrigger) {
        const message = comingSoonTrigger.getAttribute("data-coming-soon") || "This feature is coming soon.";
        closeAllDropdowns();
        closeMobileSheet({ restoreFocus: false });
        notify("info", message, "Coming Soon");
      }
    });
  }

  /* ------------------------------------------------------------------------
     2. DROPDOWNS (NOTIFICATIONS & PROFILE)
     ------------------------------------------------------------------------ */
  function setDropdownOpen(toggleBtn, menuEl, open) {
    if (!toggleBtn || !menuEl) return;
    toggleBtn.setAttribute("aria-expanded", open ? "true" : "false");
    menuEl.hidden = !open;
  }

  function closeAllDropdowns() {
    setDropdownOpen(
      document.getElementById("notif-toggle-btn"),
      document.getElementById("notif-dropdown-menu"),
      false
    );
    setDropdownOpen(
      document.getElementById("profile-toggle-btn"),
      document.getElementById("profile-dropdown-menu"),
      false
    );
  }

  function initDropdowns() {
    const notifBtn = document.getElementById("notif-toggle-btn");
    const notifMenu = document.getElementById("notif-dropdown-menu");
    const profileBtn = document.getElementById("profile-toggle-btn");
    const profileMenu = document.getElementById("profile-dropdown-menu");
    const markAllBtn = document.getElementById("notif-mark-all-btn");
    const notifList = document.getElementById("notif-list");
    const unreadBadge = document.getElementById("notif-unread-badge");
    const notifSubtitle = document.getElementById("notif-subtitle");

    const syncUnreadCount = () => {
      if (!notifList) return;
      const remaining = notifList.querySelectorAll(".notif-item.is-unread").length;
      if (unreadBadge) {
        unreadBadge.textContent = String(remaining);
        unreadBadge.hidden = remaining === 0;
      }
      if (notifSubtitle) {
        notifSubtitle.textContent =
          remaining > 0 ? `${remaining} unread update${remaining === 1 ? "" : "s"}` : "All caught up";
      }
    };

    if (notifBtn && notifMenu) {
      notifBtn.addEventListener("click", (event) => {
        event.stopPropagation();
        const willOpen = notifMenu.hidden;
        closeMobileSheet({ restoreFocus: false });
        closeAllDropdowns();
        setDropdownOpen(notifBtn, notifMenu, willOpen);
      });
    }

    if (profileBtn && profileMenu) {
      profileBtn.addEventListener("click", (event) => {
        event.stopPropagation();
        const willOpen = profileMenu.hidden;
        closeMobileSheet({ restoreFocus: false });
        closeAllDropdowns();
        setDropdownOpen(profileBtn, profileMenu, willOpen);
      });
    }

    if (notifList) {
      notifList.addEventListener("click", (event) => {
        const item = event.target.closest(".notif-item");
        if (!item) return;
        if (item.classList.contains("is-unread")) {
          item.classList.remove("is-unread");
          syncUnreadCount();
        }
      });
    }

    if (markAllBtn && notifList) {
      markAllBtn.addEventListener("click", () => {
        const unreadItems = notifList.querySelectorAll(".notif-item.is-unread");
        if (unreadItems.length === 0) {
          notify("info", "You have no unread notifications.", "Notifications");
          return;
        }
        unreadItems.forEach((item) => item.classList.remove("is-unread"));
        syncUnreadCount();
        notify("success", "All notifications marked as read.", "Notifications");
      });
    }

    document.addEventListener("click", (event) => {
      if (!event.target.closest("#notif-dropdown-wrap") && !event.target.closest("#profile-dropdown-wrap")) {
        closeAllDropdowns();
      }
    });
  }

  /* ------------------------------------------------------------------------
     3. STATISTICS CARD FILTERS & RECENT ORDERS SEARCH/FILTER
     ------------------------------------------------------------------------ */
  function applyOrderFilters() {
    const query = state.searchQuery.trim().toLowerCase();
    const filter = state.activeFilter;

    const tableRows = document.querySelectorAll("#orders-table-body .order-row");
    const mobileCards = document.querySelectorAll("#orders-mobile-list .order-mobile-card");
    const tableWrap = document.getElementById("orders-table-wrap");
    const mobileList = document.getElementById("orders-mobile-list");
    const emptyState = document.getElementById("orders-empty-state");
    const emptyText = document.getElementById("orders-empty-text");
    const countPill = document.getElementById("orders-count-pill");

    let visibleCount = 0;

    ORDERS.forEach((order) => {
      const idText = String(order.id || "").toLowerCase();
      const serviceText = String(order.service || "").toLowerCase();
      const categoryText = String(order.category || "").toLowerCase();
      const status = String(order.status || "").toLowerCase();

      const matchesStatus = filter === "all" || status === filter;
      const matchesQuery =
        query === "" ||
        idText.includes(query) ||
        serviceText.includes(query) ||
        categoryText.includes(query);

      const isVisible = matchesStatus && matchesQuery;
      if (isVisible) {
        visibleCount += 1;
      }

      tableRows.forEach((row) => {
        if (row.getAttribute("data-order-id") === order.id) {
          row.hidden = !isVisible;
        }
      });

      mobileCards.forEach((card) => {
        if (card.getAttribute("data-order-id") === order.id) {
          card.hidden = !isVisible;
        }
      });
    });

    if (countPill) {
      countPill.textContent = `${visibleCount} shown`;
    }

    const hasResults = visibleCount > 0;
    if (tableWrap) {
      tableWrap.classList.toggle("is-empty", !hasResults);
      if (!hasResults) {
        tableWrap.style.display = "none";
      } else {
        tableWrap.style.display = "";
      }
    }
    if (mobileList) {
      mobileList.style.display = hasResults ? "" : "none";
    }
    if (emptyState) {
      emptyState.hidden = hasResults;
    }
    if (emptyText && !hasResults) {
      if (query !== "" && filter !== "all") {
        emptyText.textContent = `No ${filter} orders match "${state.searchQuery.trim()}".`;
      } else if (query !== "") {
        emptyText.textContent = `No orders match "${state.searchQuery.trim()}".`;
      } else {
        emptyText.textContent = `No orders found with status "${filter}".`;
      }
    }
  }

  function setStatusFilter(filterKey, options = {}) {
    state.activeFilter = filterKey;

    document.querySelectorAll("[data-order-filter]").forEach((pill) => {
      const active = pill.getAttribute("data-order-filter") === filterKey;
      pill.classList.toggle("is-active", active);
      pill.setAttribute("aria-selected", active ? "true" : "false");
    });

    document.querySelectorAll("[data-stat-filter]").forEach((card) => {
      const active = card.getAttribute("data-stat-filter") === filterKey;
      card.classList.toggle("is-selected", active);
      card.setAttribute("aria-pressed", active ? "true" : "false");
    });

    applyOrderFilters();

    if (options.scrollToOrders) {
      const section = document.getElementById("recent-orders-section");
      if (section) {
        section.scrollIntoView({ behavior: "smooth", block: "nearest" });
      }
    }
  }

  function initOrdersFiltering() {
    const searchInput = document.getElementById("order-search-input");
    const clearBtn = document.getElementById("order-search-clear");
    const resetBtn = document.getElementById("orders-reset-filters-btn");

    document.querySelectorAll("[data-stat-filter]").forEach((card) => {
      card.addEventListener("click", () => {
        const key = card.getAttribute("data-stat-filter") || "all";
        setStatusFilter(key, { scrollToOrders: true });
      });
    });

    document.querySelectorAll("[data-order-filter]").forEach((pill) => {
      pill.addEventListener("click", () => {
        const key = pill.getAttribute("data-order-filter") || "all";
        setStatusFilter(key);
      });
    });

    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.searchQuery = searchInput.value;
        if (clearBtn) {
          clearBtn.hidden = searchInput.value.trim() === "";
        }
        applyOrderFilters();
      });
    }

    if (clearBtn && searchInput) {
      clearBtn.addEventListener("click", () => {
        searchInput.value = "";
        state.searchQuery = "";
        clearBtn.hidden = true;
        applyOrderFilters();
        searchInput.focus();
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener("click", () => {
        if (searchInput) {
          searchInput.value = "";
        }
        if (clearBtn) {
          clearBtn.hidden = true;
        }
        state.searchQuery = "";
        setStatusFilter("all");
      });
    }
  }

  /* ------------------------------------------------------------------------
     4. ORDER DETAILS MODAL
     ------------------------------------------------------------------------ */
  function openOrderModal(orderId, triggerEl) {
    const order = ORDER_MAP.get(String(orderId));
    const backdrop = document.getElementById("order-modal-backdrop");
    const modal = document.getElementById("order-details-modal");
    if (!order || !backdrop || !modal) return;

    state.lastFocusedBeforeModal = triggerEl || document.activeElement;
    state.currentModalOrderId = order.id;

    const titleEl = document.getElementById("modal-order-title");
    const statusBadge = document.getElementById("modal-order-status");
    const statusText = document.getElementById("modal-order-status-text");
    const serviceEl = document.getElementById("modal-order-service");
    const catEl = document.getElementById("modal-order-category");
    const amountEl = document.getElementById("modal-order-amount");
    const qtyEl = document.getElementById("modal-order-quantity");
    const dateEl = document.getElementById("modal-order-date");
    const startEl = document.getElementById("modal-order-start");
    const remainsEl = document.getElementById("modal-order-remains");
    const linkEl = document.getElementById("modal-order-link");

    if (titleEl) titleEl.textContent = order.id;
    if (statusText) statusText.textContent = order.statusLabel;
    if (statusBadge) {
      STATUS_CLASSES.forEach((cls) => statusBadge.classList.remove(cls));
      statusBadge.classList.add(`status-${order.status}`);
    }
    if (serviceEl) serviceEl.textContent = order.service;
    if (catEl) catEl.textContent = order.category;
    if (amountEl) amountEl.textContent = order.amountFormatted;
    if (qtyEl) qtyEl.textContent = Number(order.quantity).toLocaleString("en-US");
    if (dateEl) dateEl.textContent = order.date;
    if (startEl) startEl.textContent = order.startCount;
    if (remainsEl) remainsEl.textContent = order.remains;
    if (linkEl) linkEl.textContent = order.link;

    backdrop.hidden = false;
    document.body.classList.add("modal-open");
    modal.focus();
  }

  function closeOrderModal() {
    const backdrop = document.getElementById("order-modal-backdrop");
    if (!backdrop || backdrop.hidden) return;

    backdrop.hidden = true;
    document.body.classList.remove("modal-open");

    if (state.lastFocusedBeforeModal && typeof state.lastFocusedBeforeModal.focus === "function") {
      state.lastFocusedBeforeModal.focus();
    }
    state.lastFocusedBeforeModal = null;
    state.currentModalOrderId = null;
  }

  function initOrderModal() {
    const backdrop = document.getElementById("order-modal-backdrop");
    const closeBtn = document.getElementById("order-modal-close");
    const doneBtn = document.getElementById("order-modal-done");
    const copyBtn = document.getElementById("modal-copy-id-btn");

    document.addEventListener("click", (event) => {
      const trigger = event.target.closest("[data-order-details]");
      if (!trigger) return;
      const orderId = trigger.getAttribute("data-order-details");
      if (orderId) {
        openOrderModal(orderId, trigger);
      }
    });

    if (closeBtn) closeBtn.addEventListener("click", closeOrderModal);
    if (doneBtn) doneBtn.addEventListener("click", closeOrderModal);

    if (backdrop) {
      backdrop.addEventListener("click", (event) => {
        if (event.target === backdrop) {
          closeOrderModal();
        }
      });
    }

    if (copyBtn) {
      copyBtn.addEventListener("click", async () => {
        const orderId = state.currentModalOrderId;
        if (!orderId) return;

        try {
          if (navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
            await navigator.clipboard.writeText(orderId);
          } else {
            const temp = document.createElement("textarea");
            temp.value = orderId;
            temp.setAttribute("readonly", "");
            temp.style.position = "fixed";
            temp.style.opacity = "0";
            document.body.appendChild(temp);
            temp.select();
            document.execCommand("copy");
            document.body.removeChild(temp);
          }
          notify("success", `Copied ${orderId} to clipboard.`, "Order ID Copied");
        } catch {
          notify("warning", `Order ID is ${orderId}.`, "Copy Unavailable");
        }
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") {
        closeAllDropdowns();
        closeMobileSheet({ restoreFocus: true });
        closeOrderModal();
      }
    });
  }

  /* ------------------------------------------------------------------------
     5. BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initIcons();
    initSidebar();
    initMobileSheets();
    initNavigationAndComingSoon();
    initDropdowns();
    initOrdersFiltering();
    initOrderModal();
  });
})();
