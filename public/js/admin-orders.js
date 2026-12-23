/**
 * RG Boosting — Admin Orders Management Controller
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 * Integrates with /js/admin-orders-sync.js (simulated provider sync engine).
 */

(() => {
  "use strict";

  const DATA = window.RG_ADMIN_ORDERS_DATA || {};
  const SYNC_ENGINE = window.RGAdminOrdersSync;

  const ORDER_STATUS_META = {
    pending: { label: "Pending", rank: 1 },
    processing: { label: "Processing", rank: 2 },
    completed: { label: "Completed", rank: 3 },
    partial: { label: "Partial", rank: 4 },
    canceled: { label: "Canceled", rank: 5 },
  };

  const SYNC_STATUS_META = {
    synced: { label: "Synced", icon: "check-circle-2" },
    sync_pending: { label: "Sync Pending", icon: "clock" },
    sync_failed: { label: "Sync Failed", icon: "alert-triangle" },
  };

  const RESULT_META = {
    completed: { label: "Completed" },
    partially_failed: { label: "Partially Failed" },
    failed: { label: "Failed" },
  };

  const state = {
    view: DATA.initialView === "sync-history" ? "sync-history" : "orders",
    orders: Array.isArray(DATA.orders) ? DATA.orders.map((o) => ({ ...o, timeline: Array.isArray(o.timeline) ? [...o.timeline] : [] })) : [],
    syncHistory: Array.isArray(DATA.syncHistory) ? DATA.syncHistory.map((s) => ({ ...s })) : [],
    providers: Array.isArray(DATA.providers) ? DATA.providers : [],

    // Orders table state
    orderStatus: typeof DATA.initialStatus === "string" ? DATA.initialStatus : "all",
    orderSearch: "",
    orderFilters: {
      provider: "",
      service: "",
      dateFrom: "",
      dateTo: "",
      amountMin: "",
      amountMax: "",
      qtyMin: "",
      qtyMax: "",
    },
    orderSort: { key: "date", dir: "desc" },
    orderPage: 1,
    orderPerPage: 10,

    // Persistent bulk selection (preserved across pages, filters, tabs)
    selectedOrderIds: new Set(),
    syncingOrderIds: new Set(),

    // Sync History table state
    historySearch: "",
    historyFilters: {
      provider: "",
      result: "",
      dateFrom: "",
      dateTo: "",
    },
    historySort: { key: "date", dir: "desc" },
    historyPage: 1,
    historyPerPage: 10,

    // Active UI / Modal state
    activeRowMenuOrderId: null,
    activeRowMenuTrigger: null,
    activeOrderModalId: null,
    activeSessionModal: null,
    activeSessionFilter: "all",
    lastBulkResult: null,
    isBulkSyncRunning: false,
    openModalName: null,
    lastModalTrigger: null,
  };

  /* ------------------------------------------------------------------------
     DOM & FORMATTING HELPERS (XSS-safe)
     ------------------------------------------------------------------------ */
  function $(id) {
    return document.getElementById(id);
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function icon(name, extraClass = "") {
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

  function formatCurrency(val) {
    const num = Number(val) || 0;
    return `₱${num.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function formatNumber(val) {
    return (Number(val) || 0).toLocaleString("en-US");
  }

  function formatDateTime(iso) {
    if (!iso) return "Never";
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return String(iso);
    return dt.toLocaleString("en-US", {
      month: "short",
      day: "numeric",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  function isoDateOnly(iso) {
    if (!iso) return "";
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return "";
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, "0");
    const d = String(dt.getDate()).padStart(2, "0");
    return `${y}-${m}-${d}`;
  }

  function createOrderStatusBadge(status) {
    const meta = ORDER_STATUS_META[status] || { label: status };
    return el("span", `ao-order-badge is-${status}`, meta.label);
  }

  function createSyncStatusBadge(syncStatus, isSyncing = false) {
    if (isSyncing) {
      const badge = el("span", "ao-sync-badge is-syncing");
      badge.append(icon("loader-2", "ao-spin"), document.createTextNode("Syncing…"));
      return badge;
    }
    const meta = SYNC_STATUS_META[syncStatus] || { label: syncStatus, icon: "help-circle" };
    const badge = el("span", `ao-sync-badge is-${syncStatus}`);
    badge.append(icon(meta.icon), document.createTextNode(meta.label));
    return badge;
  }

  function createResultBadge(result) {
    const meta = RESULT_META[result] || { label: result };
    return el("span", `ao-result-badge is-${result}`, meta.label);
  }

  function createOutcomeBadge(outcome) {
    const labels = { updated: "Updated", unchanged: "Unchanged", failed: "Failed" };
    return el("span", `ao-outcome-badge is-${outcome}`, labels[outcome] || outcome);
  }

  function createCheckbox(checked, ariaLabel, onChange) {
    const wrap = el("label", "ao-checkbox-wrap");
    const input = document.createElement("input");
    input.type = "checkbox";
    input.className = "ao-checkbox";
    input.checked = Boolean(checked);
    input.setAttribute("aria-label", ariaLabel);
    input.addEventListener("change", (e) => onChange(e.target.checked));
    const ui = el("span", "ao-checkbox-ui");
    ui.setAttribute("aria-hidden", "true");
    wrap.append(input, ui);
    return wrap;
  }

  function getOrderById(orderId) {
    return state.orders.find((o) => o.id === orderId) || null;
  }

  function applySingleSyncResult(order, res) {
    order.lastSyncAttempt = res.attemptAt;
    order.syncStatus = res.syncStatus;

    if (res.outcome === "failed") {
      order.lastSyncError = res.error;
      order.retryCount = (Number(order.retryCount) || 0) + 1;
      // CRITICAL: Customer orderStatus is NEVER changed to Failed/Canceled on sync failure
      return;
    }

    order.lastSyncError = null;
    if (res.outcome === "updated" && res.newStatus !== order.orderStatus) {
      order.orderStatus = res.newStatus;
      if (res.timelineEvent) {
        order.timeline.push(res.timelineEvent);
      }
    }
  }

  /* ------------------------------------------------------------------------
     VIEW SWITCHING (Orders / Sync History)
     ------------------------------------------------------------------------ */
  function syncUrlState() {
    try {
      const url = new URL(window.location.href);
      if (state.view === "sync-history") {
        url.searchParams.set("view", "sync-history");
        url.searchParams.delete("status");
      } else {
        url.searchParams.delete("view");
        if (state.orderStatus && state.orderStatus !== "all") {
          url.searchParams.set("status", state.orderStatus);
        } else {
          url.searchParams.delete("status");
        }
      }
      window.history.replaceState({}, "", url.toString());
    } catch {
      // Ignore history API issues
    }
  }

  function switchView(nextView) {
    if (nextView !== "orders" && nextView !== "sync-history") return;
    closeRowMenu();
    state.view = nextView;

    const ordersTab = $("ao-view-tab-orders");
    const historyTab = $("ao-view-tab-history");
    const ordersSec = $("ao-section-orders");
    const historySec = $("ao-section-history");

    if (ordersTab) {
      ordersTab.classList.toggle("is-active", nextView === "orders");
      ordersTab.setAttribute("aria-selected", nextView === "orders" ? "true" : "false");
    }
    if (historyTab) {
      historyTab.classList.toggle("is-active", nextView === "sync-history");
      historyTab.setAttribute("aria-selected", nextView === "sync-history" ? "true" : "false");
    }
    if (ordersSec) ordersSec.hidden = nextView !== "orders";
    if (historySec) historySec.hidden = nextView !== "sync-history";

    syncUrlState();
    if (nextView === "orders") {
      renderOrders();
    } else {
      renderSyncHistory();
    }
  }

  /* ------------------------------------------------------------------------
     MODAL MANAGER (Accessible, Blocks Closing During Bulk Progress)
     ------------------------------------------------------------------------ */
  const MODAL_MAP = {
    order: { backdrop: "ao-order-modal-backdrop", dialog: "ao-order-modal" },
    confirm: { backdrop: "ao-confirm-modal-backdrop", dialog: "ao-confirm-modal" },
    progress: { backdrop: "ao-progress-modal-backdrop", dialog: "ao-progress-modal" },
    results: { backdrop: "ao-results-modal-backdrop", dialog: "ao-results-modal" },
    session: { backdrop: "ao-session-modal-backdrop", dialog: "ao-session-modal" },
  };

  function openModal(name, triggerEl) {
    closeRowMenu();
    if (state.openModalName && state.openModalName !== name) {
      const prev = MODAL_MAP[state.openModalName];
      if (prev) {
        const prevBd = $(prev.backdrop);
        if (prevBd) {
          prevBd.classList.remove("is-open");
          prevBd.setAttribute("aria-hidden", "true");
        }
      }
    }

    const entry = MODAL_MAP[name];
    if (!entry) return;
    const backdrop = $(entry.backdrop);
    const dialog = $(entry.dialog);
    if (!backdrop || !dialog) return;

    state.openModalName = name;
    state.lastModalTrigger = triggerEl || document.activeElement;
    document.body.classList.add("ao-modal-open");
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    refreshIcons(dialog);
    window.setTimeout(() => dialog.focus(), 40);
  }

  function closeModal(name, force = false) {
    if (name === "progress" && state.isBulkSyncRunning && !force) return;
    const targetName = name || state.openModalName;
    if (!targetName) return;

    const entry = MODAL_MAP[targetName];
    if (!entry) return;
    const backdrop = $(entry.backdrop);
    if (backdrop) {
      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
    }

    if (state.openModalName === targetName) {
      state.openModalName = null;
      document.body.classList.remove("ao-modal-open");
      if (targetName === "order") state.activeOrderModalId = null;
      if (targetName === "session") state.activeSessionModal = null;
      if (state.lastModalTrigger && typeof state.lastModalTrigger.focus === "function") {
        state.lastModalTrigger.focus();
      }
      state.lastModalTrigger = null;
    }
  }

  /* ------------------------------------------------------------------------
     ORDERS FILTERING, SORTING, PAGINATION
     ------------------------------------------------------------------------ */
  function matchesOrderNonStatusFilters(order) {
    const q = state.orderSearch.trim().toLowerCase();
    if (q) {
      const idMatch = order.id.toLowerCase().includes(q) || String(order.numericId).includes(q);
      const userMatch = order.username.toLowerCase().includes(q);
      const provIdMatch = (order.providerOrderId || "").toLowerCase().includes(q);
      if (!idMatch && !userMatch && !provIdMatch) return false;
    }

    const f = state.orderFilters;
    if (f.provider && order.provider !== f.provider) return false;
    if (f.service && order.service !== f.service) return false;

    const oDate = isoDateOnly(order.createdAt);
    if (f.dateFrom && oDate && oDate < f.dateFrom) return false;
    if (f.dateTo && oDate && oDate > f.dateTo) return false;

    if (f.amountMin !== "" && order.amount < Number(f.amountMin)) return false;
    if (f.amountMax !== "" && order.amount > Number(f.amountMax)) return false;

    if (f.qtyMin !== "" && order.quantity < Number(f.qtyMin)) return false;
    if (f.qtyMax !== "" && order.quantity > Number(f.qtyMax)) return false;

    return true;
  }

  function getFilteredOrders() {
    return state.orders.filter((order) => {
      if (state.orderStatus !== "all" && order.orderStatus !== state.orderStatus) {
        return false;
      }
      return matchesOrderNonStatusFilters(order);
    });
  }

  function sortOrders(list) {
    const { key, dir } = state.orderSort;
    const factor = dir === "asc" ? 1 : -1;

    return [...list].sort((a, b) => {
      let cmp = 0;
      switch (key) {
        case "id":
          cmp = a.numericId - b.numericId;
          break;
        case "username":
          cmp = a.username.localeCompare(b.username);
          break;
        case "service":
          cmp = a.service.localeCompare(b.service);
          break;
        case "provider":
          cmp = a.provider.localeCompare(b.provider);
          break;
        case "quantity":
          cmp = a.quantity - b.quantity;
          break;
        case "amount":
          cmp = a.amount - b.amount;
          break;
        case "status":
          cmp = (ORDER_STATUS_META[a.orderStatus]?.rank || 99) - (ORDER_STATUS_META[b.orderStatus]?.rank || 99);
          break;
        case "date":
        default:
          cmp = Date.parse(a.createdAt) - Date.parse(b.createdAt);
          break;
      }
      if (cmp === 0) cmp = a.numericId - b.numericId;
      return cmp * factor;
    });
  }

  function getActiveOrderFilterEntries() {
    const f = state.orderFilters;
    const entries = [];
    if (state.orderSearch.trim()) {
      entries.push({ key: "search", label: `Search: "${state.orderSearch.trim()}"` });
    }
    if (f.provider) entries.push({ key: "provider", label: `Provider: ${f.provider}` });
    if (f.service) entries.push({ key: "service", label: `Service: ${f.service}` });
    if (f.dateFrom) entries.push({ key: "dateFrom", label: `From: ${f.dateFrom}` });
    if (f.dateTo) entries.push({ key: "dateTo", label: `To: ${f.dateTo}` });
    if (f.amountMin !== "") entries.push({ key: "amountMin", label: `Min ₱${f.amountMin}` });
    if (f.amountMax !== "") entries.push({ key: "amountMax", label: `Max ₱${f.amountMax}` });
    if (f.qtyMin !== "") entries.push({ key: "qtyMin", label: `Min Qty: ${formatNumber(f.qtyMin)}` });
    if (f.qtyMax !== "") entries.push({ key: "qtyMax", label: `Max Qty: ${formatNumber(f.qtyMax)}` });
    return entries;
  }

  function renderOrderFilterChips() {
    const entries = getActiveOrderFilterEntries();
    const advancedCount = entries.filter((e) => e.key !== "search").length;

    const badge = $("ao-active-filter-badge");
    if (badge) {
      badge.textContent = String(advancedCount);
      badge.hidden = advancedCount === 0;
    }

    const clearBtn = $("ao-orders-clear-filters");
    if (clearBtn) {
      clearBtn.hidden = entries.length === 0;
    }

    const chipsWrap = $("ao-orders-active-chips");
    if (!chipsWrap) return;
    chipsWrap.textContent = "";
    chipsWrap.hidden = entries.length === 0;

    entries.forEach((entry) => {
      const chip = el("span", "ao-chip");
      chip.append(document.createTextNode(entry.label));
      const rm = el("button", "ao-chip-remove");
      rm.type = "button";
      rm.setAttribute("aria-label", `Remove filter ${entry.label}`);
      rm.append(icon("x"));
      rm.addEventListener("click", () => {
        if (entry.key === "search") {
          state.orderSearch = "";
          if ($("ao-order-search")) $("ao-order-search").value = "";
          if ($("ao-order-search-clear")) $("ao-order-search-clear").hidden = true;
        } else {
          state.orderFilters[entry.key] = "";
          syncOrderFilterInputs();
        }
        state.orderPage = 1;
        renderOrders();
      });
      chip.append(rm);
      chipsWrap.append(chip);
    });

    if (entries.length > 0) refreshIcons(chipsWrap);
  }

  function syncOrderFilterInputs() {
    const f = state.orderFilters;
    if ($("ao-filter-provider")) $("ao-filter-provider").value = f.provider;
    if ($("ao-filter-service")) $("ao-filter-service").value = f.service;
    if ($("ao-filter-date-from")) $("ao-filter-date-from").value = f.dateFrom;
    if ($("ao-filter-date-to")) $("ao-filter-date-to").value = f.dateTo;
    if ($("ao-filter-amount-min")) $("ao-filter-amount-min").value = f.amountMin;
    if ($("ao-filter-amount-max")) $("ao-filter-amount-max").value = f.amountMax;
    if ($("ao-filter-qty-min")) $("ao-filter-qty-min").value = f.qtyMin;
    if ($("ao-filter-qty-max")) $("ao-filter-qty-max").value = f.qtyMax;
  }

  function resetOrderFilters() {
    state.orderSearch = "";
    state.orderFilters = {
      provider: "",
      service: "",
      dateFrom: "",
      dateTo: "",
      amountMin: "",
      amountMax: "",
      qtyMin: "",
      qtyMax: "",
    };
    if ($("ao-order-search")) $("ao-order-search").value = "";
    if ($("ao-order-search-clear")) $("ao-order-search-clear").hidden = true;
    syncOrderFilterInputs();
    state.orderPage = 1;
    renderOrders();
  }

  function renderOrderStatusCounts() {
    const counts = {
      all: 0,
      pending: 0,
      processing: 0,
      completed: 0,
      partial: 0,
      canceled: 0,
    };

    state.orders.forEach((order) => {
      if (!matchesOrderNonStatusFilters(order)) return;
      counts.all += 1;
      if (Object.prototype.hasOwnProperty.call(counts, order.orderStatus)) {
        counts[order.orderStatus] += 1;
      }
    });

    Object.entries(counts).forEach(([status, count]) => {
      const badge = document.querySelector(`[data-ao-status-count="${status}"]`);
      if (badge) badge.textContent = String(count);
    });

    document.querySelectorAll("[data-ao-status-tab]").forEach((tab) => {
      const isActive = tab.getAttribute("data-ao-status-tab") === state.orderStatus;
      tab.classList.toggle("is-active", isActive);
      tab.setAttribute("aria-selected", isActive ? "true" : "false");
    });

    const totalOrdersBadge = $("ao-view-orders-count");
    if (totalOrdersBadge) totalOrdersBadge.textContent = String(state.orders.length);
  }

  function updateSortHeaders(selector, sortState, attrName) {
    document.querySelectorAll(selector).forEach((th) => {
      const key = th.getAttribute(attrName);
      const btn = th.querySelector(".ao-sort-btn");
      if (!btn) return;
      const isActive = key === sortState.key;
      btn.classList.toggle("is-active", isActive);
      btn.classList.toggle("is-asc", isActive && sortState.dir === "asc");
      btn.classList.toggle("is-desc", isActive && sortState.dir === "desc");
      th.setAttribute(
        "aria-sort",
        isActive ? (sortState.dir === "asc" ? "ascending" : "descending") : "none"
      );
    });
  }

  function updateBulkToolbar(pageOrders) {
    const selectedCount = state.selectedOrderIds.size;
    const bar = $("ao-bulk-bar");
    const countEl = $("ao-bulk-selected-count");
    const hintEl = $("ao-bulk-provider-hint");

    if (countEl) countEl.textContent = String(selectedCount);
    if (bar) bar.hidden = selectedCount === 0;

    if (hintEl && selectedCount > 0) {
      const selectedOrders = state.orders.filter((o) => state.selectedOrderIds.has(o.id));
      const groups = SYNC_ENGINE ? SYNC_ENGINE.groupByProvider(selectedOrders) : [];
      const summary = groups.map((g) => `${g.provider}: ${g.orders.length}`).join(" · ");
      hintEl.textContent = summary ? `Providers — ${summary}` : "Selection persists across pages.";
    }

    // Update Select All checkbox state strictly for the current page
    const pageIds = pageOrders.map((o) => o.id);
    const selectedOnPage = pageIds.filter((id) => state.selectedOrderIds.has(id)).length;
    const allChecked = pageIds.length > 0 && selectedOnPage === pageIds.length;
    const someChecked = selectedOnPage > 0 && selectedOnPage < pageIds.length;

    ["ao-select-all-page", "ao-select-all-mobile"].forEach((id) => {
      const cb = $(id);
      if (!cb) return;
      cb.disabled = pageIds.length === 0;
      cb.checked = allChecked;
      cb.indeterminate = someChecked;
    });
  }

  function renderPagination({
    rangeEl,
    indicatorEl,
    prevBtn,
    nextBtn,
    numbersEl,
    totalItems,
    page,
    perPage,
    noun,
    onPageChange,
  }) {
    const totalPages = Math.max(1, Math.ceil(totalItems / perPage));
    const safePage = Math.min(Math.max(1, page), totalPages);
    const start = totalItems === 0 ? 0 : (safePage - 1) * perPage + 1;
    const end = Math.min(totalItems, safePage * perPage);

    if (rangeEl) {
      rangeEl.textContent = `Showing ${start}–${end} of ${formatNumber(totalItems)} ${noun}`;
    }
    if (indicatorEl) {
      indicatorEl.textContent = `Page ${safePage} of ${totalPages}`;
    }
    if (prevBtn) prevBtn.disabled = safePage <= 1;
    if (nextBtn) nextBtn.disabled = safePage >= totalPages;

    if (!numbersEl) return;
    numbersEl.textContent = "";

    const pagesToShow = new Set([1, totalPages, safePage, safePage - 1, safePage + 1]);
    const sorted = Array.from(pagesToShow)
      .filter((p) => p >= 1 && p <= totalPages)
      .sort((a, b) => a - b);

    let prevNum = 0;
    sorted.forEach((p) => {
      if (prevNum && p - prevNum > 1) {
        numbersEl.append(el("span", "ao-page-ellipsis", "…"));
      }
      const btn = el("button", `ao-page-btn${p === safePage ? " is-active" : ""}`, String(p));
      btn.type = "button";
      btn.setAttribute("aria-label", `Go to page ${p}`);
      if (p === safePage) btn.setAttribute("aria-current", "page");
      btn.addEventListener("click", () => {
        if (p !== safePage) onPageChange(p);
      });
      numbersEl.append(btn);
      prevNum = p;
    });
  }

  function renderOrders() {
    renderOrderStatusCounts();
    renderOrderFilterChips();
    updateSortHeaders("#ao-orders-table thead th[data-ao-sort]", state.orderSort, "data-ao-sort");

    const filtered = sortOrders(getFilteredOrders());
    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / state.orderPerPage));
    if (state.orderPage > totalPages) state.orderPage = totalPages;

    const startIdx = (state.orderPage - 1) * state.orderPerPage;
    const pageOrders = filtered.slice(startIdx, startIdx + state.orderPerPage);

    const tbody = $("ao-orders-tbody");
    const cards = $("ao-orders-cards");
    const emptyEl = $("ao-orders-empty");
    const tableWrap = $("ao-orders-table-wrap");
    const pagEl = $("ao-orders-pagination");

    if (tbody) tbody.textContent = "";
    if (cards) cards.textContent = "";

    const isEmpty = total === 0;
    if (emptyEl) emptyEl.hidden = !isEmpty;
    if (tableWrap) tableWrap.style.display = isEmpty ? "none" : "";
    if (cards) cards.style.display = isEmpty ? "none" : "";
    if (pagEl) pagEl.hidden = isEmpty;

    pageOrders.forEach((order) => {
      const isSelected = state.selectedOrderIds.has(order.id);
      const isSyncing = state.syncingOrderIds.has(order.id);

      // Table Row
      if (tbody) {
        const tr = el("tr", `${isSelected ? "is-selected" : ""}${isSyncing ? " is-syncing" : ""}`.trim());

        const tdCheck = el("td", "ao-col-check");
        tdCheck.append(
          createCheckbox(isSelected, `Select order ${order.id}`, (checked) => {
            if (checked) state.selectedOrderIds.add(order.id);
            else state.selectedOrderIds.delete(order.id);
            renderOrders();
          })
        );

        const tdId = el("td");
        const idWrap = el("div", "ao-cell-id-wrap");
        idWrap.append(
          el("span", "order-id-badge", order.id),
          el("span", "ao-cell-provider-id", order.providerOrderId)
        );
        tdId.append(idWrap);

        const tdUser = el("td", "ao-cell-user", `@${order.username}`);
        const tdService = el("td", "ao-cell-service", order.service);

        const tdProvider = el("td");
        tdProvider.append(el("span", "ao-provider-pill", order.provider));

        const tdQty = el("td", "ao-col-num ao-cell-qty", formatNumber(order.quantity));
        const tdAmount = el("td", "ao-col-num ao-cell-amount", formatCurrency(order.amount));

        const tdStatus = el("td");
        tdStatus.append(createOrderStatusBadge(order.orderStatus));

        const tdSync = el("td");
        tdSync.append(createSyncStatusBadge(order.syncStatus, isSyncing));

        const tdDate = el("td", "ao-cell-date", formatDateTime(order.createdAt));

        const tdAct = el("td", "ao-col-actions");
        const kebab = el("button", "ao-kebab-btn");
        kebab.type = "button";
        kebab.disabled = isSyncing;
        kebab.setAttribute("aria-label", `Actions for order ${order.id}`);
        kebab.setAttribute("aria-haspopup", "menu");
        kebab.setAttribute("aria-expanded", state.activeRowMenuOrderId === order.id ? "true" : "false");
        kebab.append(icon(isSyncing ? "loader-2" : "more-vertical", isSyncing ? "ao-spin" : ""));
        kebab.addEventListener("click", (e) => {
          e.stopPropagation();
          toggleRowMenu(order.id, kebab);
        });
        tdAct.append(kebab);

        tr.append(tdCheck, tdId, tdUser, tdService, tdProvider, tdQty, tdAmount, tdStatus, tdSync, tdDate, tdAct);
        tbody.append(tr);
      }

      // Mobile Card
      if (cards) {
        const card = el("article", `ao-mcard${isSelected ? " is-selected" : ""}`);

        const top = el("div", "ao-mcard-top");
        const idGroup = el("div", "ao-mcard-id-group");
        idGroup.append(
          createCheckbox(isSelected, `Select order ${order.id}`, (checked) => {
            if (checked) state.selectedOrderIds.add(order.id);
            else state.selectedOrderIds.delete(order.id);
            renderOrders();
          }),
          el("span", "order-id-badge", order.id)
        );
        const kebab = el("button", "ao-kebab-btn");
        kebab.type = "button";
        kebab.disabled = isSyncing;
        kebab.setAttribute("aria-label", `Actions for order ${order.id}`);
        kebab.append(icon(isSyncing ? "loader-2" : "more-vertical", isSyncing ? "ao-spin" : ""));
        kebab.addEventListener("click", (e) => {
          e.stopPropagation();
          toggleRowMenu(order.id, kebab);
        });
        top.append(idGroup, kebab);

        const svc = el("p", "ao-mcard-service", order.service);

        const badges = el("div", "ao-mcard-badges");
        badges.append(
          createOrderStatusBadge(order.orderStatus),
          createSyncStatusBadge(order.syncStatus, isSyncing),
          el("span", "ao-provider-pill", order.provider)
        );

        const grid = el("div", "ao-mcard-grid");
        const addKv = (label, val, extra = "") => {
          const kv = el("div", `ao-mcard-kv ${extra}`.trim());
          kv.append(el("span", "", label), el("strong", "", val));
          grid.append(kv);
        };
        addKv("Customer", `@${order.username}`);
        addKv("Amount", formatCurrency(order.amount), "is-accent");
        addKv("Quantity", formatNumber(order.quantity));
        addKv("Created", formatDateTime(order.createdAt));

        card.append(top, svc, badges, grid);
        cards.append(card);
      }
    });

    updateBulkToolbar(pageOrders);

    renderPagination({
      rangeEl: $("ao-orders-range-text"),
      indicatorEl: $("ao-orders-page-indicator"),
      prevBtn: $("ao-orders-prev-btn"),
      nextBtn: $("ao-orders-next-btn"),
      numbersEl: $("ao-orders-page-numbers"),
      totalItems: total,
      page: state.orderPage,
      perPage: state.orderPerPage,
      noun: total === 1 ? "order" : "orders",
      onPageChange: (p) => {
        state.orderPage = p;
        renderOrders();
      },
    });

    if (tbody) refreshIcons(tbody);
    if (cards) refreshIcons(cards);
  }

  /* ------------------------------------------------------------------------
     FLOATING THREE-DOT ROW ACTION MENU
     ------------------------------------------------------------------------ */
  function closeRowMenu() {
    const menu = $("ao-row-menu");
    if (!menu || menu.hidden) return;
    menu.hidden = true;
    if (state.activeRowMenuTrigger) {
      state.activeRowMenuTrigger.setAttribute("aria-expanded", "false");
    }
    state.activeRowMenuOrderId = null;
    state.activeRowMenuTrigger = null;
  }

  function toggleRowMenu(orderId, triggerEl) {
    const menu = $("ao-row-menu");
    if (!menu) return;

    if (state.activeRowMenuOrderId === orderId && !menu.hidden) {
      closeRowMenu();
      return;
    }

    closeRowMenu();
    state.activeRowMenuOrderId = orderId;
    state.activeRowMenuTrigger = triggerEl;
    triggerEl.setAttribute("aria-expanded", "true");
    menu.hidden = false;

    const rect = triggerEl.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 170;
    const menuHeight = menu.offsetHeight || 88;
    const pad = 8;

    let left = rect.right - menuWidth;
    if (left < pad) left = pad;
    if (left + menuWidth > window.innerWidth - pad) left = window.innerWidth - menuWidth - pad;

    let top = rect.bottom + 6;
    if (top + menuHeight > window.innerHeight - pad) {
      top = Math.max(pad, rect.top - menuHeight - 6);
    }

    menu.style.left = `${left}px`;
    menu.style.top = `${top}px`;
    refreshIcons(menu);
  }

  /* ------------------------------------------------------------------------
     INDIVIDUAL ORDER SYNC & ORDER DETAILS MODAL
     ------------------------------------------------------------------------ */
  async function runSingleOrderSync(orderId, { fromModal = false } = {}) {
    const order = getOrderById(orderId);
    if (!order || !SYNC_ENGINE || state.syncingOrderIds.has(orderId)) return;

    state.syncingOrderIds.add(orderId);
    renderOrders();

    const modalBtn = $("ao-om-sync-btn");
    const feedbackEl = $("ao-om-sync-feedback");

    if (fromModal && state.activeOrderModalId === orderId) {
      if (modalBtn) {
        modalBtn.disabled = true;
        modalBtn.textContent = "";
        modalBtn.append(icon("loader-2", "ao-spin"), el("span", "", "Syncing…"));
        refreshIcons(modalBtn);
      }
      if (feedbackEl) {
        feedbackEl.className = "ao-sync-feedback is-loading";
        feedbackEl.textContent = `Checking latest status with ${order.provider}…`;
        feedbackEl.hidden = false;
      }
    }

    const res = await SYNC_ENGINE.syncSingleOrder(order, {
      isRetry: order.syncStatus === "sync_failed",
    });

    applySingleSyncResult(order, res);
    state.syncingOrderIds.delete(orderId);
    renderOrders();

    if (res.outcome === "updated") {
      notify("success", `${order.id}: ${res.message}`, "Status Updated");
    } else if (res.outcome === "unchanged") {
      notify("info", `${order.id}: ${res.message}`, "Sync Complete");
    } else {
      notify("error", `${order.id}: ${res.error}`, "Sync Failed");
    }

    if (state.activeOrderModalId === orderId) {
      populateOrderModal(order);
      if (feedbackEl) {
        feedbackEl.hidden = false;
        if (res.outcome === "updated") {
          feedbackEl.className = "ao-sync-feedback is-success";
          feedbackEl.textContent = `Success: ${res.message}`;
        } else if (res.outcome === "unchanged") {
          feedbackEl.className = "ao-sync-feedback is-unchanged";
          feedbackEl.textContent = `Synced: ${res.message}`;
        } else {
          feedbackEl.className = "ao-sync-feedback is-error";
          feedbackEl.textContent = `Sync failed: ${res.error} Order status remains ${ORDER_STATUS_META[order.orderStatus]?.label || order.orderStatus}.`;
        }
      }
    }
  }

  function populateOrderModal(order) {
    state.activeOrderModalId = order.id;

    if ($("ao-om-title")) $("ao-om-title").textContent = order.id;

    const headBadge = $("ao-om-order-badge");
    if (headBadge) {
      headBadge.className = `ao-order-badge is-${order.orderStatus}`;
      headBadge.textContent = ORDER_STATUS_META[order.orderStatus]?.label || order.orderStatus;
    }

    const statusSlot = $("ao-om-status-slot");
    if (statusSlot) {
      statusSlot.textContent = "";
      statusSlot.append(createOrderStatusBadge(order.orderStatus));
    }

    const syncSlot = $("ao-om-sync-slot");
    if (syncSlot) {
      syncSlot.textContent = "";
      syncSlot.append(createSyncStatusBadge(order.syncStatus, state.syncingOrderIds.has(order.id)));
      refreshIcons(syncSlot);
    }

    // Order Information
    const infoGrid = $("ao-om-info-grid");
    if (infoGrid) {
      infoGrid.textContent = "";
      const addInfo = (label, value, { mono = false, accent = false, full = false, isLink = false } = {}) => {
        const item = el("div", `ao-info-item${full ? " is-full" : ""}`);
        item.append(el("dt", "", label));
        const dd = el("dd", `${mono ? "is-mono" : ""} ${accent ? "is-accent" : ""}`.trim());
        if (isLink && value) {
          const a = el("a", "ao-info-link", value);
          a.href = value;
          a.target = "_blank";
          a.rel = "noopener noreferrer";
          dd.append(a);
        } else {
          dd.textContent = value;
        }
        item.append(dd);
        infoGrid.append(item);
      };

      addInfo("RGBoosting Order ID", order.id, { mono: true, accent: true });
      addInfo("Customer Username", `@${order.username}`, { mono: true });
      addInfo("Service Name", order.service, { full: true });
      addInfo("Provider Name", order.provider);
      addInfo("Provider Order ID", order.providerOrderId, { mono: true });
      if (order.targetUrl) {
        addInfo("Link / Target URL", order.targetUrl, { full: true, isLink: true });
      }
      addInfo("Quantity", formatNumber(order.quantity), { mono: true });
      addInfo("Amount", formatCurrency(order.amount), { mono: true, accent: true });
      addInfo("Creation Date", formatDateTime(order.createdAt), { full: true });
    }

    // Synchronization Information (kept strictly separate from timeline)
    const syncGrid = $("ao-om-sync-grid");
    if (syncGrid) {
      syncGrid.textContent = "";
      const addSyncItem = (label, value, isMono = false) => {
        const item = el("div", "ao-info-item");
        item.append(el("dt", "", label), el("dd", isMono ? "is-mono" : "", value));
        syncGrid.append(item);
      };
      addSyncItem("Current Sync Status", SYNC_STATUS_META[order.syncStatus]?.label || order.syncStatus);
      addSyncItem("Last Sync Attempt", order.lastSyncAttempt ? formatDateTime(order.lastSyncAttempt) : "Not yet synced");
      addSyncItem("Retry Count", String(order.retryCount || 0), true);
      addSyncItem("Assigned Provider", order.provider);
    }

    const errBox = $("ao-om-sync-error-box");
    const errText = $("ao-om-sync-error-text");
    if (errBox && errText) {
      if (order.lastSyncError) {
        errText.textContent = order.lastSyncError;
        errBox.hidden = false;
      } else {
        errBox.hidden = true;
      }
    }

    const syncBtn = $("ao-om-sync-btn");
    if (syncBtn) {
      const busy = state.syncingOrderIds.has(order.id);
      syncBtn.disabled = busy;
      syncBtn.textContent = "";
      syncBtn.append(icon(busy ? "loader-2" : "refresh-cw", busy ? "ao-spin" : ""), el("span", "", busy ? "Syncing…" : "Sync Status"));
      refreshIcons(syncBtn);
    }

    const feedbackEl = $("ao-om-sync-feedback");
    if (feedbackEl) feedbackEl.hidden = true;

    // Order Status Timeline (chronological vertical timeline)
    const timelineEl = $("ao-om-timeline");
    if (timelineEl) {
      timelineEl.textContent = "";
      const entries = Array.isArray(order.timeline) ? order.timeline : [];
      if (entries.length === 0) {
        timelineEl.append(el("li", "ao-inline-empty", "No status events recorded yet."));
      } else {
        entries.forEach((ev, idx) => {
          const isLatest = idx === entries.length - 1;
          const li = el("li", `ao-tl-item${isLatest ? " is-latest" : ""}`);

          const rail = el("div", "ao-tl-rail");
          const node = el("span", "ao-tl-node");
          node.append(icon(isLatest ? "check" : "circle-dot"));
          rail.append(node, el("span", "ao-tl-line"));

          const content = el("div", "ao-tl-content");
          const head = el("div", "ao-tl-head");
          head.append(el("span", "ao-tl-title", ev.title), el("span", "ao-tl-time", formatDateTime(ev.timestamp)));
          content.append(head, el("p", "ao-tl-desc", ev.description));

          li.append(rail, content);
          timelineEl.append(li);
        });
        refreshIcons(timelineEl);
      }
    }
  }

  function openOrderDetailsModal(orderId, triggerEl) {
    const order = getOrderById(orderId);
    if (!order) return;
    populateOrderModal(order);
    openModal("order", triggerEl);
  }

  /* ------------------------------------------------------------------------
     BULK SYNCHRONIZATION WORKFLOW (Confirm -> Progress -> Results -> Retry)
     ------------------------------------------------------------------------ */
  function openBulkConfirmModal(triggerEl) {
    if (state.selectedOrderIds.size === 0 || !SYNC_ENGINE) return;
    const selectedOrders = state.orders.filter((o) => state.selectedOrderIds.has(o.id));
    const groups = SYNC_ENGINE.groupByProvider(selectedOrders);

    if ($("ao-cm-count")) $("ao-cm-count").textContent = String(selectedOrders.length);

    const listEl = $("ao-cm-provider-list");
    if (listEl) {
      listEl.textContent = "";
      groups.forEach((g) => {
        const card = el("div", "ao-prov-card");
        const top = el("div", "ao-prov-card-top");
        top.append(
          el("span", "ao-prov-name", g.provider),
          el("span", "ao-prov-count", `${g.orders.length} ${g.orders.length === 1 ? "order" : "orders"}`)
        );
        card.append(top);
        listEl.append(card);
      });
    }

    openModal("confirm", triggerEl);
  }

  async function executeBulkSync(ordersToSync, { isRetry = false } = {}) {
    if (!ordersToSync.length || !SYNC_ENGINE || state.isBulkSyncRunning) return;

    state.isBulkSyncRunning = true;
    const total = ordersToSync.length;
    const groups = SYNC_ENGINE.groupByProvider(ordersToSync);

    // Initialize Progress Modal UI (NO Cancel button)
    if ($("ao-pm-title")) {
      $("ao-pm-title").textContent = isRetry
        ? "Retrying Failed Orders…"
        : "Checking Order Statuses…";
    }
    if ($("ao-pm-processed-label")) $("ao-pm-processed-label").textContent = `0 of ${total} orders processed`;
    if ($("ao-pm-percent")) $("ao-pm-percent").textContent = "0%";
    if ($("ao-pm-progress-fill")) $("ao-pm-progress-fill").style.width = "0%";
    if ($("ao-pm-progressbar")) $("ao-pm-progressbar").setAttribute("aria-valuenow", "0");
    if ($("ao-pm-updated")) $("ao-pm-updated").textContent = "0";
    if ($("ao-pm-unchanged")) $("ao-pm-unchanged").textContent = "0";
    if ($("ao-pm-failed")) $("ao-pm-failed").textContent = "0";

    const provList = $("ao-pm-provider-list");
    const provCardMap = new Map();
    if (provList) {
      provList.textContent = "";
      groups.forEach((g) => {
        const card = el("div", "ao-prov-card");
        const top = el("div", "ao-prov-card-top");
        const countSpan = el("span", "ao-prov-count", `0 / ${g.orders.length}`);
        top.append(el("span", "ao-prov-name", g.provider), countSpan);

        const track = el("div", "ao-prov-track");
        const fill = el("div", "ao-prov-fill");
        track.append(fill);

        const metrics = el("div", "ao-prov-metrics");
        const uSpan = el("span", "ao-num-success", "0 updated");
        const nSpan = el("span", "ao-num-neutral", "0 unchanged");
        const fSpan = el("span", "ao-num-danger", "0 failed");
        metrics.append(uSpan, nSpan, fSpan);

        const errP = el("p", "ao-prov-error");
        errP.hidden = true;

        card.append(top, track, metrics, errP);
        provList.append(card);
        provCardMap.set(g.provider, { countSpan, fill, uSpan, nSpan, fSpan, errP });
      });
    }

    openModal("progress");

    const session = await SYNC_ENGINE.runBulkSync({
      orders: ordersToSync,
      isRetry,
      onOrderResult: (result) => {
        const order = getOrderById(result.orderId);
        if (order) applySingleSyncResult(order, result);
      },
      onProviderProgress: (ps) => {
        const refs = provCardMap.get(ps.provider);
        if (!refs) return;
        const pct = ps.total > 0 ? Math.round((ps.processed / ps.total) * 100) : 100;
        refs.countSpan.textContent = `${ps.processed} / ${ps.total}`;
        refs.fill.style.width = `${pct}%`;
        refs.uSpan.textContent = `${ps.updated} updated`;
        refs.nSpan.textContent = `${ps.unchanged} unchanged`;
        refs.fSpan.textContent = `${ps.failed} failed`;
        if (ps.error) {
          refs.errP.textContent = ps.error;
          refs.errP.hidden = false;
        }
      },
      onProgress: (overall) => {
        const pct = overall.total > 0 ? Math.round((overall.processed / overall.total) * 100) : 100;
        if ($("ao-pm-processed-label")) {
          $("ao-pm-processed-label").textContent = `${overall.processed} of ${overall.total} orders processed`;
        }
        if ($("ao-pm-percent")) $("ao-pm-percent").textContent = `${pct}%`;
        if ($("ao-pm-progress-fill")) $("ao-pm-progress-fill").style.width = `${pct}%`;
        if ($("ao-pm-progressbar")) $("ao-pm-progressbar").setAttribute("aria-valuenow", String(pct));
        if ($("ao-pm-updated")) $("ao-pm-updated").textContent = String(overall.updated);
        if ($("ao-pm-unchanged")) $("ao-pm-unchanged").textContent = String(overall.unchanged);
        if ($("ao-pm-failed")) $("ao-pm-failed").textContent = String(overall.failed);
      },
    });

    // Save permanently to Sync History (prepend newest first)
    state.syncHistory.unshift(session);
    state.lastBulkResult = session;
    state.isBulkSyncRunning = false;

    const historyCountBadge = $("ao-view-history-count");
    if (historyCountBadge) historyCountBadge.textContent = String(state.syncHistory.length);

    // Clear selection only after a fresh non-retry bulk sync finishes (keep failed visible via Retry button)
    if (!isRetry) {
      state.selectedOrderIds.clear();
    }

    renderOrders();
    renderSyncHistory();
    showBulkResultsModal(session);

    if (session.failedCount === 0) {
      notify("success", `All ${session.totalOrders} orders synced (${session.successCount} updated, ${session.unchangedCount} unchanged).`, "Bulk Sync Completed");
    } else if (session.successCount + session.unchangedCount > 0) {
      notify("warning", `${session.failedCount} of ${session.totalOrders} orders failed to sync. You can retry failed orders only.`, "Partially Failed");
    } else {
      notify("error", `All ${session.totalOrders} orders failed to sync.`, "Bulk Sync Failed");
    }
  }

  function renderProviderBreakdownCards(container, breakdown) {
    if (!container) return;
    container.textContent = "";
    (breakdown || []).forEach((p) => {
      const card = el("div", "ao-prov-card");
      const top = el("div", "ao-prov-card-top");
      top.append(
        el("span", "ao-prov-name", p.provider),
        el("span", "ao-prov-count", `${p.total} ${p.total === 1 ? "order" : "orders"}`)
      );
      const metrics = el("div", "ao-prov-metrics");
      metrics.append(
        el("span", "ao-num-success", `${p.updated} updated`),
        el("span", "ao-num-neutral", `${p.unchanged} unchanged`),
        el("span", p.failed > 0 ? "ao-num-danger" : "ao-num-muted", `${p.failed} failed`)
      );
      card.append(top, metrics);
      if (p.error) {
        card.append(el("p", "ao-prov-error", p.error));
      }
      container.append(card);
    });
  }

  function renderSessionItemCards(container, items, emptyMessage = "No orders match this filter.") {
    if (!container) return;
    container.textContent = "";
    if (!items || items.length === 0) {
      container.append(el("div", "ao-inline-empty", emptyMessage));
      return;
    }

    items.forEach((item) => {
      const row = el("div", `ao-session-item${item.outcome === "failed" ? " is-failed" : ""}`);
      const top = el("div", "ao-session-item-top");

      const ids = el("div", "ao-session-item-ids");
      ids.append(
        el("span", "order-id-badge", item.orderId),
        el("span", "ao-cell-provider-id", item.providerOrderId || ""),
        el("span", "ao-provider-pill", item.provider)
      );
      top.append(ids, createOutcomeBadge(item.outcome));
      row.append(top, el("p", "ao-session-item-msg", item.message || ""));

      if (item.error) {
        row.append(el("p", "ao-session-item-err", item.error));
      }
      container.append(row);
    });
  }

  function showBulkResultsModal(session) {
    if ($("ao-rm-session-id")) $("ao-rm-session-id").textContent = `Session ${session.sessionId}`;
    const resBadge = $("ao-rm-result-badge");
    if (resBadge) {
      resBadge.className = `ao-result-badge is-${session.result}`;
      resBadge.textContent = RESULT_META[session.result]?.label || session.result;
    }

    if ($("ao-rm-total")) $("ao-rm-total").textContent = String(session.totalOrders);
    if ($("ao-rm-updated")) $("ao-rm-updated").textContent = String(session.successCount);
    if ($("ao-rm-unchanged")) $("ao-rm-unchanged").textContent = String(session.unchangedCount);
    if ($("ao-rm-failed")) $("ao-rm-failed").textContent = String(session.failedCount);

    renderProviderBreakdownCards($("ao-rm-provider-list"), session.providerBreakdown);

    const failedItems = session.items.filter((i) => i.outcome === "failed");
    const failedSection = $("ao-rm-failed-section");
    if (failedSection) failedSection.hidden = failedItems.length === 0;
    renderSessionItemCards($("ao-rm-failed-list"), failedItems);
    renderSessionItemCards($("ao-rm-all-list"), session.items);

    const retryBtn = $("ao-rm-retry-failed-btn");
    if (retryBtn) {
      retryBtn.hidden = failedItems.length === 0;
      retryBtn.textContent = "";
      retryBtn.append(
        icon("rotate-cw"),
        el("span", "", `Retry Failed Orders Only (${failedItems.length})`)
      );
      refreshIcons(retryBtn);
    }

    openModal("results");
  }

  /* ------------------------------------------------------------------------
     SYNC HISTORY SECTION (Permanent Archive — No Delete Controls)
     ------------------------------------------------------------------------ */
  function getFilteredSessions() {
    const q = state.historySearch.trim().toLowerCase();
    const f = state.historyFilters;

    return state.syncHistory.filter((s) => {
      if (q && !s.sessionId.toLowerCase().includes(q)) return false;
      if (f.provider && !s.providers.includes(f.provider)) return false;
      if (f.result && s.result !== f.result) return false;
      const d = isoDateOnly(s.date);
      if (f.dateFrom && d && d < f.dateFrom) return false;
      if (f.dateTo && d && d > f.dateTo) return false;
      return true;
    });
  }

  function sortSessions(list) {
    const { key, dir } = state.historySort;
    const factor = dir === "asc" ? 1 : -1;

    return [...list].sort((a, b) => {
      let cmp = 0;
      switch (key) {
        case "sessionId":
          cmp = a.sessionId.localeCompare(b.sessionId);
          break;
        case "totalOrders":
          cmp = a.totalOrders - b.totalOrders;
          break;
        case "failedCount":
          cmp = a.failedCount - b.failedCount;
          break;
        case "date":
        default:
          cmp = Date.parse(a.date) - Date.parse(b.date);
          break;
      }
      if (cmp === 0) cmp = a.sessionId.localeCompare(b.sessionId);
      return cmp * factor;
    });
  }

  function hasActiveHistoryFilters() {
    const f = state.historyFilters;
    return Boolean(
      state.historySearch.trim() || f.provider || f.result || f.dateFrom || f.dateTo
    );
  }

  function resetHistoryFilters() {
    state.historySearch = "";
    state.historyFilters = { provider: "", result: "", dateFrom: "", dateTo: "" };
    if ($("ao-history-search")) $("ao-history-search").value = "";
    if ($("ao-history-search-clear")) $("ao-history-search-clear").hidden = true;
    if ($("ao-history-provider")) $("ao-history-provider").value = "";
    if ($("ao-history-result")) $("ao-history-result").value = "";
    if ($("ao-history-date-from")) $("ao-history-date-from").value = "";
    if ($("ao-history-date-to")) $("ao-history-date-to").value = "";
    state.historyPage = 1;
    renderSyncHistory();
  }

  function openSessionDetailsModal(session, triggerEl) {
    state.activeSessionModal = session;
    state.activeSessionFilter = "all";

    if ($("ao-sm-title")) $("ao-sm-title").textContent = session.sessionId;
    if ($("ao-sm-date")) $("ao-sm-date").textContent = formatDateTime(session.date);

    const badge = $("ao-sm-result-badge");
    if (badge) {
      badge.className = `ao-result-badge is-${session.result}`;
      badge.textContent = RESULT_META[session.result]?.label || session.result;
    }

    if ($("ao-sm-total")) $("ao-sm-total").textContent = String(session.totalOrders);
    if ($("ao-sm-updated")) $("ao-sm-updated").textContent = String(session.successCount);
    if ($("ao-sm-unchanged")) $("ao-sm-unchanged").textContent = String(session.unchangedCount);
    if ($("ao-sm-failed")) $("ao-sm-failed").textContent = String(session.failedCount);

    renderProviderBreakdownCards($("ao-sm-provider-list"), session.providerBreakdown);
    renderSessionModalItems();
    openModal("session", triggerEl);
  }

  function renderSessionModalItems() {
    const session = state.activeSessionModal;
    if (!session) return;

    document.querySelectorAll("[data-ao-sm-filter]").forEach((btn) => {
      btn.classList.toggle("is-active", btn.getAttribute("data-ao-sm-filter") === state.activeSessionFilter);
    });

    const filtered =
      state.activeSessionFilter === "all"
        ? session.items
        : session.items.filter((i) => i.outcome === state.activeSessionFilter);

    renderSessionItemCards($("ao-sm-items-list"), filtered);
  }

  function renderSyncHistory() {
    updateSortHeaders("#ao-history-table thead th[data-ao-hsort]", state.historySort, "data-ao-hsort");

    const clearBtn = $("ao-history-clear-filters");
    if (clearBtn) clearBtn.hidden = !hasActiveHistoryFilters();

    const filtered = sortSessions(getFilteredSessions());
    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / state.historyPerPage));
    if (state.historyPage > totalPages) state.historyPage = totalPages;

    const startIdx = (state.historyPage - 1) * state.historyPerPage;
    const pageSessions = filtered.slice(startIdx, startIdx + state.historyPerPage);

    const tbody = $("ao-history-tbody");
    const cards = $("ao-history-cards");
    const emptyEl = $("ao-history-empty");
    const tableWrap = $("ao-history-table-wrap");
    const pagEl = $("ao-history-pagination");

    if (tbody) tbody.textContent = "";
    if (cards) cards.textContent = "";

    const isEmpty = total === 0;
    if (emptyEl) emptyEl.hidden = !isEmpty;
    if (tableWrap) tableWrap.style.display = isEmpty ? "none" : "";
    if (cards) cards.style.display = isEmpty ? "none" : "";
    if (pagEl) pagEl.hidden = isEmpty;

    pageSessions.forEach((session) => {
      // Table row
      if (tbody) {
        const tr = el("tr");

        const tdId = el("td");
        tdId.append(el("span", "order-id-badge", session.sessionId));

        const tdDate = el("td", "ao-cell-date", formatDateTime(session.date));

        const tdRes = el("td");
        tdRes.append(createResultBadge(session.result));

        const tdOk = el("td", "ao-col-num ao-num-success", String(session.successCount));
        const tdUn = el("td", "ao-col-num ao-num-neutral", String(session.unchangedCount));
        const tdFail = el("td", `ao-col-num ${session.failedCount > 0 ? "ao-num-danger" : "ao-num-muted"}`, String(session.failedCount));
        const tdTot = el("td", "ao-col-num ao-mono", String(session.totalOrders));

        const tdProv = el("td");
        const pills = el("div", "ao-provider-pills");
        session.providers.forEach((p) => pills.append(el("span", "ao-provider-pill", p)));
        tdProv.append(pills);

        const tdAct = el("td", "ao-col-actions");
        const viewBtn = el("button", "btn btn-glass ao-btn-sm", "View Details");
        viewBtn.type = "button";
        viewBtn.addEventListener("click", () => openSessionDetailsModal(session, viewBtn));
        tdAct.append(viewBtn);

        tr.append(tdId, tdDate, tdRes, tdOk, tdUn, tdFail, tdTot, tdProv, tdAct);
        tbody.append(tr);
      }

      // Mobile card
      if (cards) {
        const card = el("article", "ao-mcard");
        const top = el("div", "ao-mcard-top");
        top.append(el("span", "order-id-badge", session.sessionId), createResultBadge(session.result));

        const pills = el("div", "ao-provider-pills");
        session.providers.forEach((p) => pills.append(el("span", "ao-provider-pill", p)));

        const grid = el("div", "ao-mcard-grid");
        const addKv = (label, val) => {
          const kv = el("div", "ao-mcard-kv");
          kv.append(el("span", "", label), el("strong", "ao-mono", val));
          grid.append(kv);
        };
        addKv("Total Orders", String(session.totalOrders));
        addKv("Successful", String(session.successCount));
        addKv("Unchanged", String(session.unchangedCount));
        addKv("Failed", String(session.failedCount));

        const foot = el("div", "ao-mcard-top");
        const viewBtn = el("button", "btn btn-glass ao-btn-sm", "View Details");
        viewBtn.type = "button";
        viewBtn.addEventListener("click", () => openSessionDetailsModal(session, viewBtn));
        foot.append(el("span", "ao-cell-date", formatDateTime(session.date)), viewBtn);

        card.append(top, pills, grid, foot);
        cards.append(card);
      }
    });

    renderPagination({
      rangeEl: $("ao-history-range-text"),
      indicatorEl: $("ao-history-page-indicator"),
      prevBtn: $("ao-history-prev-btn"),
      nextBtn: $("ao-history-next-btn"),
      numbersEl: $("ao-history-page-numbers"),
      totalItems: total,
      page: state.historyPage,
      perPage: state.historyPerPage,
      noun: total === 1 ? "session" : "sessions",
      onPageChange: (p) => {
        state.historyPage = p;
        renderSyncHistory();
      },
    });
  }

  /* ------------------------------------------------------------------------
     EVENT BINDING & BOOTSTRAP
     ------------------------------------------------------------------------ */
  function bindEvents() {
    // View switcher
    document.querySelectorAll("[data-ao-view]").forEach((btn) => {
      btn.addEventListener("click", () => switchView(btn.getAttribute("data-ao-view")));
    });

    // Order status tabs
    document.querySelectorAll("[data-ao-status-tab]").forEach((tab) => {
      tab.addEventListener("click", () => {
        state.orderStatus = tab.getAttribute("data-ao-status-tab") || "all";
        state.orderPage = 1;
        syncUrlState();
        renderOrders();
      });
    });

    // Orders search
    const orderSearch = $("ao-order-search");
    const orderSearchClear = $("ao-order-search-clear");
    if (orderSearch) {
      orderSearch.addEventListener("input", () => {
        state.orderSearch = orderSearch.value;
        if (orderSearchClear) orderSearchClear.hidden = !orderSearch.value;
        state.orderPage = 1;
        renderOrders();
      });
    }
    if (orderSearchClear) {
      orderSearchClear.addEventListener("click", () => {
        state.orderSearch = "";
        if (orderSearch) {
          orderSearch.value = "";
          orderSearch.focus();
        }
        orderSearchClear.hidden = true;
        state.orderPage = 1;
        renderOrders();
      });
    }

    // Filter panel toggle
    const filterToggle = $("ao-filter-toggle-btn");
    const filtersPanel = $("ao-filters-panel");
    if (filterToggle && filtersPanel) {
      filterToggle.addEventListener("click", () => {
        const nextOpen = filtersPanel.hidden;
        filtersPanel.hidden = !nextOpen;
        filterToggle.setAttribute("aria-expanded", nextOpen ? "true" : "false");
      });
    }

    // Order filters
    const filterMap = [
      ["ao-filter-provider", "provider", "change"],
      ["ao-filter-service", "service", "change"],
      ["ao-filter-date-from", "dateFrom", "change"],
      ["ao-filter-date-to", "dateTo", "change"],
      ["ao-filter-amount-min", "amountMin", "input"],
      ["ao-filter-amount-max", "amountMax", "input"],
      ["ao-filter-qty-min", "qtyMin", "input"],
      ["ao-filter-qty-max", "qtyMax", "input"],
    ];
    filterMap.forEach(([id, key, evName]) => {
      const input = $(id);
      if (!input) return;
      input.addEventListener(evName, () => {
        state.orderFilters[key] = input.value;
        state.orderPage = 1;
        renderOrders();
      });
    });

    if ($("ao-orders-clear-filters")) {
      $("ao-orders-clear-filters").addEventListener("click", resetOrderFilters);
    }
    if ($("ao-orders-empty-reset")) {
      $("ao-orders-empty-reset").addEventListener("click", resetOrderFilters);
    }

    // Orders table sorting
    document.querySelectorAll("#ao-orders-table thead th[data-ao-sort]").forEach((th) => {
      const btn = th.querySelector(".ao-sort-btn");
      if (!btn) return;
      btn.addEventListener("click", () => {
        const key = th.getAttribute("data-ao-sort");
        if (state.orderSort.key === key) {
          state.orderSort.dir = state.orderSort.dir === "asc" ? "desc" : "asc";
        } else {
          state.orderSort.key = key;
          state.orderSort.dir = key === "date" || key === "id" || key === "amount" || key === "quantity" ? "desc" : "asc";
        }
        state.orderPage = 1;
        renderOrders();
      });
    });

    if ($("ao-mobile-sort-select")) {
      $("ao-mobile-sort-select").addEventListener("change", (e) => {
        const [key, dir] = String(e.target.value).split(":");
        state.orderSort = { key: key || "date", dir: dir || "desc" };
        state.orderPage = 1;
        renderOrders();
      });
    }

    // Select All on current page (desktop & mobile)
    const handleSelectAllPage = (checked) => {
      const pageOrders = sortOrders(getFilteredOrders()).slice(
        (state.orderPage - 1) * state.orderPerPage,
        state.orderPage * state.orderPerPage
      );
      pageOrders.forEach((o) => {
        if (checked) state.selectedOrderIds.add(o.id);
        else state.selectedOrderIds.delete(o.id);
      });
      renderOrders();
    };
    if ($("ao-select-all-page")) {
      $("ao-select-all-page").addEventListener("change", (e) => handleSelectAllPage(e.target.checked));
    }
    if ($("ao-select-all-mobile")) {
      $("ao-select-all-mobile").addEventListener("change", (e) => handleSelectAllPage(e.target.checked));
    }

    // Bulk toolbar actions
    if ($("ao-bulk-clear-btn")) {
      $("ao-bulk-clear-btn").addEventListener("click", () => {
        state.selectedOrderIds.clear();
        renderOrders();
      });
    }
    if ($("ao-bulk-sync-btn")) {
      $("ao-bulk-sync-btn").addEventListener("click", (e) => openBulkConfirmModal(e.currentTarget));
    }
    if ($("ao-cm-confirm-btn")) {
      $("ao-cm-confirm-btn").addEventListener("click", () => {
        const selected = state.orders.filter((o) => state.selectedOrderIds.has(o.id));
        executeBulkSync(selected, { isRetry: false });
      });
    }
    if ($("ao-rm-retry-failed-btn")) {
      $("ao-rm-retry-failed-btn").addEventListener("click", () => {
        if (!state.lastBulkResult) return;
        const failedIds = new Set(
          state.lastBulkResult.items.filter((i) => i.outcome === "failed").map((i) => i.orderId)
        );
        const failedOrders = state.orders.filter((o) => failedIds.has(o.id));
        if (failedOrders.length > 0) {
          executeBulkSync(failedOrders, { isRetry: true });
        }
      });
    }

    // Orders pagination
    if ($("ao-orders-per-page")) {
      $("ao-orders-per-page").addEventListener("change", (e) => {
        state.orderPerPage = Number(e.target.value) || 10;
        state.orderPage = 1;
        renderOrders();
      });
    }
    if ($("ao-orders-prev-btn")) {
      $("ao-orders-prev-btn").addEventListener("click", () => {
        if (state.orderPage > 1) {
          state.orderPage -= 1;
          renderOrders();
        }
      });
    }
    if ($("ao-orders-next-btn")) {
      $("ao-orders-next-btn").addEventListener("click", () => {
        state.orderPage += 1;
        renderOrders();
      });
    }

    // Floating Row Action Menu clicks
    document.querySelectorAll("[data-ao-menu-action]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const action = btn.getAttribute("data-ao-menu-action");
        const orderId = state.activeRowMenuOrderId;
        const trigger = state.activeRowMenuTrigger;
        closeRowMenu();
        if (!orderId) return;
        if (action === "details") {
          openOrderDetailsModal(orderId, trigger);
        } else if (action === "sync") {
          runSingleOrderSync(orderId, { fromModal: false });
        }
      });
    });

    // Order Details Modal manual Sync button
    if ($("ao-om-sync-btn")) {
      $("ao-om-sync-btn").addEventListener("click", () => {
        if (state.activeOrderModalId) {
          runSingleOrderSync(state.activeOrderModalId, { fromModal: true });
        }
      });
    }

    // Sync History controls
    const hSearch = $("ao-history-search");
    const hSearchClear = $("ao-history-search-clear");
    if (hSearch) {
      hSearch.addEventListener("input", () => {
        state.historySearch = hSearch.value;
        if (hSearchClear) hSearchClear.hidden = !hSearch.value;
        state.historyPage = 1;
        renderSyncHistory();
      });
    }
    if (hSearchClear) {
      hSearchClear.addEventListener("click", () => {
        state.historySearch = "";
        if (hSearch) {
          hSearch.value = "";
          hSearch.focus();
        }
        hSearchClear.hidden = true;
        state.historyPage = 1;
        renderSyncHistory();
      });
    }

    [
      ["ao-history-provider", "provider"],
      ["ao-history-result", "result"],
      ["ao-history-date-from", "dateFrom"],
      ["ao-history-date-to", "dateTo"],
    ].forEach(([id, key]) => {
      const node = $(id);
      if (!node) return;
      node.addEventListener("change", () => {
        state.historyFilters[key] = node.value;
        state.historyPage = 1;
        renderSyncHistory();
      });
    });

    if ($("ao-history-clear-filters")) {
      $("ao-history-clear-filters").addEventListener("click", resetHistoryFilters);
    }
    if ($("ao-history-empty-reset")) {
      $("ao-history-empty-reset").addEventListener("click", resetHistoryFilters);
    }

    document.querySelectorAll("#ao-history-table thead th[data-ao-hsort]").forEach((th) => {
      const btn = th.querySelector(".ao-sort-btn");
      if (!btn) return;
      btn.addEventListener("click", () => {
        const key = th.getAttribute("data-ao-hsort");
        if (state.historySort.key === key) {
          state.historySort.dir = state.historySort.dir === "asc" ? "desc" : "asc";
        } else {
          state.historySort.key = key;
          state.historySort.dir = "desc";
        }
        state.historyPage = 1;
        renderSyncHistory();
      });
    });

    if ($("ao-history-mobile-sort-select")) {
      $("ao-history-mobile-sort-select").addEventListener("change", (e) => {
        const [key, dir] = String(e.target.value).split(":");
        state.historySort = { key: key || "date", dir: dir || "desc" };
        state.historyPage = 1;
        renderSyncHistory();
      });
    }

    if ($("ao-history-per-page")) {
      $("ao-history-per-page").addEventListener("change", (e) => {
        state.historyPerPage = Number(e.target.value) || 10;
        state.historyPage = 1;
        renderSyncHistory();
      });
    }
    if ($("ao-history-prev-btn")) {
      $("ao-history-prev-btn").addEventListener("click", () => {
        if (state.historyPage > 1) {
          state.historyPage -= 1;
          renderSyncHistory();
        }
      });
    }
    if ($("ao-history-next-btn")) {
      $("ao-history-next-btn").addEventListener("click", () => {
        state.historyPage += 1;
        renderSyncHistory();
      });
    }

    // Session modal outcome filter buttons
    document.querySelectorAll("[data-ao-sm-filter]").forEach((btn) => {
      btn.addEventListener("click", () => {
        state.activeSessionFilter = btn.getAttribute("data-ao-sm-filter") || "all";
        renderSessionModalItems();
      });
    });

    // Modal close buttons
    document.querySelectorAll("[data-ao-close-modal]").forEach((btn) => {
      btn.addEventListener("click", () => closeModal(btn.getAttribute("data-ao-close-modal")));
    });

    // Backdrop clicks close modal (blocked for progress while running)
    Object.entries(MODAL_MAP).forEach(([name, entry]) => {
      const bd = $(entry.backdrop);
      if (!bd) return;
      bd.addEventListener("click", (e) => {
        if (e.target === bd) closeModal(name);
      });
    });

    // Global click & scroll close row menu
    document.addEventListener("click", (e) => {
      const menu = $("ao-row-menu");
      if (menu && !menu.hidden && !menu.contains(e.target) && !e.target.closest(".ao-kebab-btn")) {
        closeRowMenu();
      }
    });
    window.addEventListener("scroll", closeRowMenu, true);
    window.addEventListener("resize", closeRowMenu);

    // Escape closes row menu or active modal (except running bulk progress)
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        if (state.activeRowMenuOrderId) {
          closeRowMenu();
        } else if (state.openModalName) {
          closeModal(state.openModalName);
        }
      }
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    refreshIcons();
    bindEvents();
    renderOrders();
    renderSyncHistory();
  });
})();
