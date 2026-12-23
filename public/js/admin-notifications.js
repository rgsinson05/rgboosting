/**
 * RG Boosting — Admin Notifications Page Controller
 *
 * Connects the Notifications Page UI to:
 *   - window.RGAdminNotificationsStore   (shared data, read/unread & query layer)
 *   - window.RGAdminNotificationDetails  (reusable category-specific Details Modal)
 *   - window.RGNotifications             (existing toast helper)
 *
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  const STORE = window.RGAdminNotificationsStore;
  const DETAILS = window.RGAdminNotificationDetails;
  if (!STORE || !DETAILS) return;

  const state = {
    search: "",
    status: "all",
    category: "all",
    provider: "all",
    page: 1,
    pageSize: 20,
    confirmOpen: false,
    lastConfirmTrigger: null,
  };

  let searchTimer = null;

  function $(id) {
    return document.getElementById(id);
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function lucideIcon(name, extraClass = "") {
    const i = document.createElement("i");
    i.setAttribute("data-lucide", name);
    i.setAttribute("aria-hidden", "true");
    if (extraClass) i.className = extraClass;
    return i;
  }

  function refreshIcons(root) {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      if (root) {
        window.lucide.createIcons({ nodes: [root] });
      } else {
        window.lucide.createIcons();
      }
    }
  }

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  function hasActiveFilters() {
    return (
      state.search.trim() !== "" ||
      state.status !== "all" ||
      state.category !== "all" ||
      state.provider !== "all"
    );
  }

  function getCategoryMeta(categoryKey) {
    return (
      (STORE.CATEGORY_META && STORE.CATEGORY_META[categoryKey]) || {
        key: categoryKey,
        label: "System",
        icon: "bell",
      }
    );
  }

  function buildSummaryChipText(notification) {
    const d = notification.details || {};
    switch (notification.category) {
      case "price_change": {
        const count = Array.isArray(d.services) ? d.services.length : 0;
        return count > 0 ? `Affected services: ${count}` : "";
      }
      case "availability": {
        const count = Array.isArray(d.services) ? d.services.length : 0;
        return count > 0 ? `Affected services: ${count}` : "";
      }
      case "order_sync": {
        const count = Array.isArray(d.orderIds) ? d.orderIds.length : 0;
        return count > 0 ? `Affected orders: ${count}` : "";
      }
      case "import_activity": {
        const imported = Number(d.importedCount) || 0;
        const skipped = Number(d.skippedCount) || 0;
        const failed = Number(d.failedCount) || 0;
        const parts = [`${imported} imported`, `${skipped} skipped`];
        if (failed > 0) parts.push(`${failed} failed`);
        return parts.join(" · ");
      }
      case "connection": {
        if (d.eventLabel) return String(d.eventLabel);
        return d.eventType === "recovery" ? "Connection Restored" : "Connection Incident";
      }
      default:
        return "";
    }
  }

  /* ------------------------------------------------------------------------
     1. HEADER, PROVIDER DROPDOWN & FILTER CONTROLS
     ------------------------------------------------------------------------ */
  function updateHeaderUnread(unreadCount) {
    const pill = $("an-unread-summary");
    const countEl = $("an-unread-count");
    const labelEl = $("an-unread-label");
    const markAllBtn = $("an-mark-all-btn");

    if (countEl) countEl.textContent = String(unreadCount);
    if (labelEl) {
      labelEl.textContent = unreadCount === 1 ? "unread notification" : "unread notifications";
    }
    if (pill) {
      pill.classList.toggle("has-unread", unreadCount > 0);
    }
    if (markAllBtn) {
      markAllBtn.disabled = unreadCount === 0;
    }
  }

  function syncProviderSelect() {
    const select = $("an-filter-provider");
    if (!select) return;
    const providers = STORE.getProviders();
    const currentValue = state.provider;

    select.textContent = "";
    const allOpt = el("option", "", "All Providers");
    allOpt.value = "all";
    select.append(allOpt);

    providers.forEach((provider) => {
      const opt = el("option", "", provider.name);
      opt.value = provider.id;
      select.append(opt);
    });

    const stillExists =
      currentValue === "all" || providers.some((p) => p.id === currentValue);
    state.provider = stillExists ? currentValue : "all";
    select.value = state.provider;
  }

  function syncClearButtons() {
    const active = hasActiveFilters();
    const clearBtn = $("an-clear-filters-btn");
    const searchClear = $("an-search-clear");
    if (clearBtn) clearBtn.disabled = !active;
    if (searchClear) searchClear.hidden = state.search === "";
  }

  function clearFilters() {
    state.search = "";
    state.status = "all";
    state.category = "all";
    state.provider = "all";
    state.page = 1;

    const searchInput = $("an-search-input");
    const statusSelect = $("an-filter-status");
    const categorySelect = $("an-filter-category");
    const providerSelect = $("an-filter-provider");

    if (searchInput) searchInput.value = "";
    if (statusSelect) statusSelect.value = "all";
    if (categorySelect) categorySelect.value = "all";
    if (providerSelect) providerSelect.value = "all";

    syncClearButtons();
    render();
  }

  /* ------------------------------------------------------------------------
     2. NOTIFICATION LIST & ITEM RENDERING
     ------------------------------------------------------------------------ */
  function createNotificationItem(notification) {
    const isUnread = notification.status === "unread";
    const catMeta = getCategoryMeta(notification.category);
    const summaryText = buildSummaryChipText(notification);

    const li = el("li", `an-item ${isUnread ? "is-unread" : "is-read"}`);
    li.dataset.notificationId = notification.id;

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "an-item-btn";
    btn.setAttribute(
      "aria-label",
      `${isUnread ? "Unread " : ""}${notification.priority} notification: ${notification.title} from ${notification.providerName}. Open details.`
    );

    // Category icon
    const iconBox = el("span", "an-item-cat-icon");
    iconBox.setAttribute("aria-hidden", "true");
    iconBox.append(lucideIcon(catMeta.icon));

    // Main content column (phrasing content only inside <button>)
    const main = el("span", "an-item-main");

    const top = el("span", "an-item-top");
    if (isUnread) {
      const dot = el("span", "an-unread-dot");
      dot.setAttribute("aria-hidden", "true");
      top.append(dot);
    }
    top.append(DETAILS.createPriorityBadge(notification.priority));
    top.append(el("span", "an-item-title", notification.title));

    const meta = el("span", "an-item-meta");
    const providerWrap = el("span", "an-meta-provider");
    providerWrap.append(
      el("span", "an-meta-provider-label", "Provider: "),
      document.createTextNode(notification.providerName)
    );
    const sep = el("span", "an-meta-sep", "·");
    sep.setAttribute("aria-hidden", "true");
    const catWrap = el("span", "an-meta-category", `Category: ${catMeta.label}`);
    meta.append(providerWrap, sep, catWrap);

    const desc = el("span", "an-item-desc", notification.description);

    main.append(top, meta, desc);

    if (summaryText) {
      const foot = el("span", "an-item-foot");
      foot.append(el("span", "an-summary-chip", summaryText));
      main.append(foot);
    }

    // Right column: Relative timestamp + Read/Unread label
    const aside = el("span", "an-item-aside");
    const timeEl = el("time", "an-item-time", DETAILS.formatRelativeTime(notification.createdAt));
    timeEl.setAttribute("datetime", notification.createdAt);
    timeEl.setAttribute("title", DETAILS.formatFullDateTime(notification.createdAt));

    const stateEl = el("span", "an-item-state-text", isUnread ? "Unread" : "Read");
    aside.append(timeEl, stateEl);

    btn.append(iconBox, main, aside);
    btn.addEventListener("click", () => {
      DETAILS.open(notification.id, btn);
    });

    li.append(btn);
    return li;
  }

  /* ------------------------------------------------------------------------
     3. PAGINATION CONTROLS
     ------------------------------------------------------------------------ */
  function buildPageNumbers(current, total) {
    if (total <= 7) {
      return Array.from({ length: total }, (_, idx) => idx + 1);
    }
    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);
    if (start > 2) pages.push("...");
    for (let p = start; p <= end; p += 1) pages.push(p);
    if (end < total - 1) pages.push("...");
    pages.push(total);
    return pages;
  }

  function renderPagination(result) {
    const nav = $("an-pagination");
    const info = $("an-page-info");
    const controls = $("an-pagination-controls");
    const pageSizeSelect = $("an-page-size");

    if (!nav || !info || !controls) return;

    if (result.total === 0) {
      nav.hidden = true;
      return;
    }

    nav.hidden = false;
    info.textContent = `Page ${result.page} of ${result.totalPages}`;
    if (pageSizeSelect) pageSizeSelect.value = String(result.pageSize);

    controls.textContent = "";

    const prevBtn = el("button", "an-page-btn");
    prevBtn.type = "button";
    prevBtn.disabled = result.page <= 1;
    prevBtn.setAttribute("aria-label", "Previous page");
    prevBtn.append(lucideIcon("chevron-left"), el("span", "an-page-btn-label", "Prev"));
    prevBtn.addEventListener("click", () => {
      if (state.page > 1) {
        state.page -= 1;
        render();
        scrollToTopOfPanel();
      }
    });
    controls.append(prevBtn);

    buildPageNumbers(result.page, result.totalPages).forEach((entry) => {
      if (entry === "...") {
        controls.append(el("span", "an-page-ellipsis", "…"));
        return;
      }
      const pBtn = el("button", `an-page-btn${entry === result.page ? " is-active" : ""}`, String(entry));
      pBtn.type = "button";
      if (entry === result.page) pBtn.setAttribute("aria-current", "page");
      pBtn.setAttribute("aria-label", `Go to page ${entry}`);
      pBtn.addEventListener("click", () => {
        if (state.page !== entry) {
          state.page = entry;
          render();
          scrollToTopOfPanel();
        }
      });
      controls.append(pBtn);
    });

    const nextBtn = el("button", "an-page-btn");
    nextBtn.type = "button";
    nextBtn.disabled = result.page >= result.totalPages;
    nextBtn.setAttribute("aria-label", "Next page");
    nextBtn.append(el("span", "an-page-btn-label", "Next"), lucideIcon("chevron-right"));
    nextBtn.addEventListener("click", () => {
      if (state.page < result.totalPages) {
        state.page += 1;
        render();
        scrollToTopOfPanel();
      }
    });
    controls.append(nextBtn);

    refreshIcons(controls);
  }

  function scrollToTopOfPanel() {
    const panel = document.querySelector(".an-panel");
    if (panel && typeof panel.scrollIntoView === "function") {
      panel.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  /* ------------------------------------------------------------------------
     4. MAIN RENDER
     ------------------------------------------------------------------------ */
  function toggleVisibility(id, visible) {
    const node = $(id);
    if (node) node.hidden = !visible;
  }

  function render() {
    const storeState = STORE.getState();
    updateHeaderUnread(storeState.unreadCount);
    syncClearButtons();

    const listEl = $("an-notifications-list");
    const summaryEl = $("an-results-summary");
    const errorMsgEl = $("an-error-message");

    // Loading state
    if (storeState.loadState === "loading") {
      toggleVisibility("an-state-loading", true);
      toggleVisibility("an-state-error", false);
      toggleVisibility("an-state-empty-all", false);
      toggleVisibility("an-state-empty-filtered", false);
      toggleVisibility("an-notifications-list", false);
      toggleVisibility("an-pagination", false);
      if (summaryEl) summaryEl.textContent = "Loading notifications...";
      return;
    }

    // Error state
    if (storeState.loadState === "error") {
      toggleVisibility("an-state-loading", false);
      toggleVisibility("an-state-error", true);
      toggleVisibility("an-state-empty-all", false);
      toggleVisibility("an-state-empty-filtered", false);
      toggleVisibility("an-notifications-list", false);
      toggleVisibility("an-pagination", false);
      if (errorMsgEl) {
        errorMsgEl.textContent =
          storeState.errorMessage || "Unable to load notifications. Please try again.";
      }
      if (summaryEl) summaryEl.textContent = "Failed to load notifications";
      return;
    }

    // Ready state
    toggleVisibility("an-state-loading", false);
    toggleVisibility("an-state-error", false);

    const result = STORE.queryNotifications({
      search: state.search,
      status: state.status,
      category: state.category,
      provider: state.provider,
      page: state.page,
      pageSize: state.pageSize,
    });
    state.page = result.page;

    // Empty: no notifications at all
    if (result.totalAll === 0) {
      toggleVisibility("an-state-empty-all", true);
      toggleVisibility("an-state-empty-filtered", false);
      toggleVisibility("an-notifications-list", false);
      toggleVisibility("an-pagination", false);
      if (summaryEl) summaryEl.textContent = "0 notifications";
      return;
    }

    // Empty: filters/search returned no matches
    if (result.total === 0) {
      toggleVisibility("an-state-empty-all", false);
      toggleVisibility("an-state-empty-filtered", true);
      toggleVisibility("an-notifications-list", false);
      toggleVisibility("an-pagination", false);
      if (summaryEl) summaryEl.textContent = "0 matching notifications";
      return;
    }

    toggleVisibility("an-state-empty-all", false);
    toggleVisibility("an-state-empty-filtered", false);
    toggleVisibility("an-notifications-list", true);

    const startIdx = (result.page - 1) * result.pageSize + 1;
    const endIdx = Math.min(result.total, result.page * result.pageSize);
    if (summaryEl) {
      summaryEl.textContent = hasActiveFilters()
        ? `Showing ${startIdx}–${endIdx} of ${result.total} matching notifications`
        : `Showing ${startIdx}–${endIdx} of ${result.total} notifications`;
    }

    if (listEl) {
      listEl.textContent = "";
      const frag = document.createDocumentFragment();
      result.items.forEach((item) => frag.append(createNotificationItem(item)));
      listEl.append(frag);
      refreshIcons(listEl);
    }

    renderPagination(result);
  }

  /* ------------------------------------------------------------------------
     5. MARK ALL AS READ CONFIRMATION DIALOG
     ------------------------------------------------------------------------ */
  function openConfirmDialog(triggerEl) {
    const unreadCount = STORE.getUnreadCount();
    if (unreadCount === 0) return;

    const backdrop = $("an-mark-all-backdrop");
    const modal = $("an-mark-all-modal");
    const countEl = $("an-ma-count");
    if (!backdrop || !modal) return;

    if (countEl) countEl.textContent = String(unreadCount);

    state.confirmOpen = true;
    state.lastConfirmTrigger = triggerEl || document.activeElement;
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    document.body.classList.add("an-modal-open");

    window.requestAnimationFrame(() => {
      modal.focus({ preventScroll: true });
    });
  }

  function closeConfirmDialog() {
    const backdrop = $("an-mark-all-backdrop");
    if (!backdrop || !state.confirmOpen) return;

    state.confirmOpen = false;
    backdrop.classList.remove("is-open");
    backdrop.setAttribute("aria-hidden", "true");
    if (!DETAILS.isOpen()) {
      document.body.classList.remove("an-modal-open");
    }

    if (state.lastConfirmTrigger && typeof state.lastConfirmTrigger.focus === "function") {
      try {
        state.lastConfirmTrigger.focus();
      } catch {
        // Button may be disabled after marking all as read.
      }
    }
    state.lastConfirmTrigger = null;
  }

  function bindEvents() {
    const searchInput = $("an-search-input");
    const searchClear = $("an-search-clear");
    const statusSelect = $("an-filter-status");
    const categorySelect = $("an-filter-category");
    const providerSelect = $("an-filter-provider");
    const clearBtn = $("an-clear-filters-btn");
    const emptyClearBtn = $("an-empty-clear-btn");
    const pageSizeSelect = $("an-page-size");
    const markAllBtn = $("an-mark-all-btn");
    const confirmBtn = $("an-confirm-mark-all-btn");
    const confirmBackdrop = $("an-mark-all-backdrop");
    const retryBtn = $("an-retry-btn");

    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.search = searchInput.value;
        syncClearButtons();
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => {
          state.page = 1;
          render();
        }, 140);
      });
    }

    if (searchClear) {
      searchClear.addEventListener("click", () => {
        if (searchInput) {
          searchInput.value = "";
          searchInput.focus();
        }
        state.search = "";
        state.page = 1;
        syncClearButtons();
        render();
      });
    }

    if (statusSelect) {
      statusSelect.addEventListener("change", () => {
        state.status = statusSelect.value || "all";
        state.page = 1;
        render();
      });
    }

    if (categorySelect) {
      categorySelect.addEventListener("change", () => {
        state.category = categorySelect.value || "all";
        state.page = 1;
        render();
      });
    }

    if (providerSelect) {
      providerSelect.addEventListener("change", () => {
        state.provider = providerSelect.value || "all";
        state.page = 1;
        render();
      });
    }

    if (clearBtn) clearBtn.addEventListener("click", clearFilters);
    if (emptyClearBtn) emptyClearBtn.addEventListener("click", clearFilters);

    if (pageSizeSelect) {
      pageSizeSelect.addEventListener("change", () => {
        const nextSize = Number(pageSizeSelect.value) || STORE.MIN_PAGE_SIZE;
        state.pageSize = Math.min(STORE.MAX_PAGE_SIZE, Math.max(STORE.MIN_PAGE_SIZE, nextSize));
        state.page = 1;
        render();
      });
    }

    if (markAllBtn) {
      markAllBtn.addEventListener("click", () => openConfirmDialog(markAllBtn));
    }

    if (confirmBtn) {
      confirmBtn.addEventListener("click", () => {
        const { changedCount } = STORE.markAllAsRead();
        closeConfirmDialog();
        if (changedCount > 0) {
          notify(
            "success",
            `Marked ${changedCount} notification${changedCount === 1 ? "" : "s"} as read. All history remains available.`,
            "Notifications Updated"
          );
        }
      });
    }

    if (confirmBackdrop) {
      confirmBackdrop.addEventListener("click", (event) => {
        if (event.target === confirmBackdrop) {
          closeConfirmDialog();
        }
      });
      confirmBackdrop.querySelectorAll("[data-an-close-confirm]").forEach((btn) => {
        btn.addEventListener("click", () => closeConfirmDialog());
      });
    }

    if (retryBtn) {
      retryBtn.addEventListener("click", () => {
        STORE.retryLoad();
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && state.confirmOpen) {
        closeConfirmDialog();
      }
    });
  }

  /* ------------------------------------------------------------------------
     6. BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    if (window.RG_ADMIN_NOTIFICATIONS_DATA && !STORE.getState().initialized) {
      STORE.init(window.RG_ADMIN_NOTIFICATIONS_DATA);
    }

    syncProviderSelect();
    bindEvents();

    STORE.subscribe((_snapshot, reason) => {
      if (reason === "hydrate") {
        syncProviderSelect();
      }
      render();
    });

    render();
    refreshIcons();
  });
})();
