/**
 * RG Boosting — User Details -> Orders Tab Controller
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 * Consumes window.RGAdminUserOrdersSource (centralized mock dataset).
 */
(() => {
  "use strict";

  const PAGE_SIZE = 10;
  const STATUS_META = {
    completed: { label: "Completed", tone: "completed" },
    pending: { label: "Pending", tone: "pending" },
    processing: { label: "Processing", tone: "in_progress" },
    in_progress: { label: "Processing", tone: "in_progress" },
    cancelled: { label: "Cancelled", tone: "cancelled" },
    canceled: { label: "Cancelled", tone: "cancelled" },
  };
  const EMPTY_STATUS_LABELS = {
    completed: "completed",
    pending: "pending",
    processing: "processing",
    cancelled: "cancelled",
  };

  const state = {
    userId: null,
    status: "all",
    search: "",
    page: 1,
    loading: false,
    error: null,
    selectedOrder: null,
    modalOpen: false,
    lastTriggerEl: null,
  };

  const dateTimeFormatter = new Intl.DateTimeFormat("en-US", {
    dateStyle: "medium",
    timeStyle: "short",
  });
  const numberFormatter = new Intl.NumberFormat("en-US");

  function $(id) {
    return document.getElementById(id);
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function lucideIcon(name) {
    const i = document.createElement("i");
    i.setAttribute("data-lucide", name);
    i.setAttribute("aria-hidden", "true");
    return i;
  }

  function refreshIcons(root) {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      if (root) window.lucide.createIcons({ nodes: [root] });
      else window.lucide.createIcons();
    }
  }

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  function statusBadge(status) {
    const meta = STATUS_META[status] || { label: String(status || "Unknown"), tone: "pending" };
    const node = el("span", `adm-status-badge adm-status-${meta.tone}`);
    node.append(el("span", "adm-status-dot"), meta.label);
    return node;
  }

  function formatDateTime(iso) {
    if (!iso) return "\u2014";
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return String(iso);
    const node = el("time", "", dateTimeFormatter.format(dt));
    node.dateTime = iso;
    return node;
  }

  function formatDateTimeText(iso) {
    if (!iso) return "\u2014";
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return String(iso);
    return dateTimeFormatter.format(dt);
  }

  // Matches the existing clipboard utility pattern from /js/orders.js.
  async function writeToClipboard(text) {
    if (
      navigator.clipboard &&
      typeof navigator.clipboard.writeText === "function" &&
      window.isSecureContext
    ) {
      await navigator.clipboard.writeText(text);
      return;
    }

    const temp = document.createElement("textarea");
    temp.value = text;
    temp.setAttribute("readonly", "");
    temp.style.position = "fixed";
    temp.style.left = "-9999px";
    temp.style.opacity = "0";
    document.body.appendChild(temp);
    temp.select();

    const ok = document.execCommand("copy");
    document.body.removeChild(temp);
    if (!ok) {
      throw new Error("Copy command failed");
    }
  }

  function setEmptyIcon(name) {
    const wrap = $("auo-empty-icon-wrap");
    if (!wrap) return;
    wrap.replaceChildren(lucideIcon(name));
    refreshIcons(wrap);
  }

  function renderStats(counts) {
    document.querySelectorAll("[data-auo-status]").forEach((btn) => {
      const key = btn.dataset.auoStatus;
      btn.setAttribute("aria-pressed", String(key === state.status));
      const val = btn.querySelector("[data-auo-count]");
      if (val) val.textContent = numberFormatter.format(counts[key] || 0);
    });
  }

  function renderEmptyState(counts) {
    const titleEl = $("auo-empty-title");
    const descEl = $("auo-empty-desc");
    const actionBtn = $("auo-empty-action");
    const hasQuery = state.search.trim().length > 0;

    // Option C:
    // A. Non-empty search -> "No matching orders" + Clear Search (retains status filter)
    // B. No orders for selected status -> "No <status> orders" + View All Orders
    // C. Customer has no orders at all -> "No orders yet"
    if (hasQuery) {
      setEmptyIcon("search-x");
      titleEl.textContent = "No matching orders";
      descEl.textContent = "We couldn't find any orders matching your search.";
      actionBtn.textContent = "Clear Search";
      actionBtn.dataset.emptyAction = "clear-search";
      actionBtn.hidden = false;
      return;
    }

    if (counts.all > 0 && state.status !== "all") {
      const label = EMPTY_STATUS_LABELS[state.status] || state.status;
      setEmptyIcon("shopping-bag");
      titleEl.textContent = `No ${label} orders`;
      descEl.textContent = `This user doesn't have any ${label} orders yet.`;
      actionBtn.textContent = "View All Orders";
      actionBtn.dataset.emptyAction = "view-all";
      actionBtn.hidden = false;
      return;
    }

    setEmptyIcon("shopping-bag");
    titleEl.textContent = "No orders yet";
    descEl.textContent = "This user doesn't have any orders yet.";
    actionBtn.textContent = "";
    delete actionBtn.dataset.emptyAction;
    actionBtn.hidden = true;
  }

  function renderPagination(page, pages, start, itemsLength, total) {
    const rangeEl = $("auo-range");
    const prevBtn = $("auo-prev");
    const nextBtn = $("auo-next");
    const numbersEl = $("auo-numbers");

    const noun = total === 1 ? "order" : "orders";
    rangeEl.textContent = `Showing ${numberFormatter.format(start + 1)}\u2013${numberFormatter.format(start + itemsLength)} of ${numberFormatter.format(total)} ${noun}`;

    prevBtn.disabled = page <= 1;
    nextBtn.disabled = page >= pages;
    prevBtn.dataset.page = String(page - 1);
    nextBtn.dataset.page = String(page + 1);

    numbersEl.replaceChildren();
    for (let i = 1; i <= pages; i += 1) {
      const btn = el("button", "an-page-btn", String(i));
      btn.type = "button";
      btn.dataset.page = String(i);
      btn.setAttribute("aria-label", `Page ${i}`);
      if (i === page) {
        btn.classList.add("is-active");
        btn.setAttribute("aria-current", "page");
      }
      numbersEl.append(btn);
    }
  }

  function renderTableRows(items) {
    const tbody = $("auo-rows");
    tbody.replaceChildren();

    for (const order of items) {
      const tr = el("tr");

      const tdId = el("td", "adm-cell-id");
      tdId.append(el("span", "order-id-badge", order.orderId));

      const tdService = el("td", "auo-cell-service", order.serviceName);

      const tdStatus = el("td");
      tdStatus.append(statusBadge(order.status));

      const tdDate = el("td", "auo-cell-date");
      tdDate.append(formatDateTime(order.orderDate));

      const tdActions = el("td", "auo-col-actions");
      const viewBtn = el("button", "btn-row-details", "View");
      viewBtn.type = "button";
      viewBtn.setAttribute("aria-label", `View details for order ${order.orderId}`);
      viewBtn.addEventListener("click", () => openOrderModal(order.orderId, viewBtn));
      tdActions.append(viewBtn);

      tr.append(tdId, tdService, tdStatus, tdDate, tdActions);
      tbody.append(tr);
    }
  }

  function render() {
    const loadingEl = $("auo-loading");
    const errorEl = $("auo-error");
    const emptyEl = $("auo-empty");
    const tableWrap = $("auo-table-wrap");
    const paginationEl = $("auo-pagination");
    const clearBtn = $("auo-search-clear");

    if (clearBtn) clearBtn.hidden = state.search.length === 0;

    if (state.loading) {
      loadingEl.hidden = false;
      errorEl.hidden = true;
      emptyEl.hidden = true;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      return;
    }

    loadingEl.hidden = true;

    if (state.error) {
      errorEl.hidden = false;
      $("auo-error-desc").textContent = state.error;
      emptyEl.hidden = true;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      return;
    }

    errorEl.hidden = true;

    const ordersSource = window.RGAdminUserOrdersSource;
    if (!ordersSource || typeof ordersSource.query !== "function") {
      state.error = "Order data source is unavailable. Please try again.";
      errorEl.hidden = false;
      $("auo-error-desc").textContent = state.error;
      emptyEl.hidden = true;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      return;
    }

    const result = ordersSource.query({
      userId: state.userId,
      status: state.status,
      search: state.search,
      page: state.page,
      pageSize: PAGE_SIZE,
    });

    state.page = result.page;
    renderStats(result.counts);

    if (result.total === 0) {
      emptyEl.hidden = false;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      renderEmptyState(result.counts);
      return;
    }

    emptyEl.hidden = true;
    tableWrap.hidden = false;
    paginationEl.hidden = false;
    renderTableRows(result.items);
    renderPagination(result.page, result.pages, result.start, result.items.length, result.total);
  }

  function populateOrderModal(order) {
    $("auo-dm-title").textContent = order.orderId;
    $("auo-dm-head-status").replaceChildren(statusBadge(order.status));

    // A. Order Information
    $("auo-dm-order-id").textContent = order.orderId;
    $("auo-dm-service-id").textContent = order.serviceId || "\u2014";
    $("auo-dm-service-name").textContent = order.serviceName || "\u2014";
    $("auo-dm-status").replaceChildren(statusBadge(order.status));

    // B. Order Details
    const targetValue = typeof order.targetUrl === "string" ? order.targetUrl.trim() : "";
    const targetEl = $("auo-dm-target");
    const copyBtn = $("auo-dm-copy-target");

    if (targetValue) {
      targetEl.textContent = targetValue;
      targetEl.classList.remove("is-unavailable");
      copyBtn.disabled = false;
      copyBtn.hidden = false;
    } else {
      targetEl.textContent = "Unavailable";
      targetEl.classList.add("is-unavailable");
      copyBtn.disabled = true;
      copyBtn.hidden = true;
    }

    $("auo-dm-quantity").textContent = numberFormatter.format(Number(order.quantity) || 0);

    // C. Dates
    $("auo-dm-order-date").textContent = formatDateTimeText(order.orderDate);
    $("auo-dm-last-updated").textContent = formatDateTimeText(order.lastUpdated);
  }

  function openOrderModal(orderId, triggerEl) {
    const ordersSource = window.RGAdminUserOrdersSource;
    if (!ordersSource || typeof ordersSource.getOrderById !== "function") return;

    const order = ordersSource.getOrderById(state.userId, orderId);
    if (!order) return;

    state.selectedOrder = order;
    state.modalOpen = true;
    state.lastTriggerEl = triggerEl || document.activeElement;

    populateOrderModal(order);

    const backdrop = $("auo-details-backdrop");
    const dialog = $("auo-details-modal");
    if (!backdrop || !dialog) return;

    document.body.classList.add("an-modal-open");
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    refreshIcons(dialog);
    window.setTimeout(() => dialog.focus(), 30);
  }

  function closeOrderModal() {
    if (!state.modalOpen) return;
    const backdrop = $("auo-details-backdrop");
    if (backdrop) {
      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
    }

    state.modalOpen = false;
    state.selectedOrder = null;
    document.body.classList.remove("an-modal-open");

    if (state.lastTriggerEl && typeof state.lastTriggerEl.focus === "function") {
      state.lastTriggerEl.focus();
    }
    state.lastTriggerEl = null;
  }

  function bindEvents() {
    // 5 clickable status cards
    document.querySelectorAll("[data-auo-status]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const nextStatus = btn.dataset.auoStatus || "all";
        if (nextStatus === "all") {
          state.status = "all";
        } else {
          state.status = nextStatus;
        }
        state.page = 1;
        render();
      });
    });

    // Live search (Order ID & Service Name only)
    const searchInput = $("auo-search");
    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.search = searchInput.value;
        state.page = 1;
        render();
      });
    }

    const clearSearchBtn = $("auo-search-clear");
    if (clearSearchBtn && searchInput) {
      clearSearchBtn.addEventListener("click", () => {
        searchInput.value = "";
        state.search = "";
        state.page = 1;
        render();
        searchInput.focus();
      });
    }

    // Empty state contextual action
    const emptyAction = $("auo-empty-action");
    if (emptyAction) {
      emptyAction.addEventListener("click", () => {
        const action = emptyAction.dataset.emptyAction;
        if (action === "clear-search") {
          if (searchInput) searchInput.value = "";
          state.search = "";
          state.page = 1;
          render();
          if (searchInput) searchInput.focus();
        } else if (action === "view-all") {
          state.status = "all";
          state.page = 1;
          render();
        }
      });
    }

    // Error retry action
    const retryBtn = $("auo-retry");
    if (retryBtn) {
      retryBtn.addEventListener("click", () => {
        state.error = null;
        state.loading = false;
        render();
      });
    }

    // Pagination controls (retains current search & status filter)
    const pagesWrap = $("auo-pages");
    if (pagesWrap) {
      pagesWrap.addEventListener("click", (event) => {
        const btn = event.target.closest("button[data-page]");
        if (!btn || btn.disabled) return;
        state.page = Number(btn.dataset.page) || 1;
        render();
        const tableWrap = $("auo-table-wrap");
        if (tableWrap) tableWrap.scrollTop = 0;
      });
    }

    // Modal close buttons & backdrop click
    document.querySelectorAll("[data-auo-close-modal]").forEach((btn) => {
      btn.addEventListener("click", closeOrderModal);
    });

    const backdrop = $("auo-details-backdrop");
    if (backdrop) {
      backdrop.addEventListener("click", (event) => {
        if (event.target === backdrop) closeOrderModal();
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && state.modalOpen) {
        closeOrderModal();
      }
    });

    // Copy Link / Target button inside modal
    const copyBtn = $("auo-dm-copy-target");
    if (copyBtn) {
      copyBtn.addEventListener("click", async () => {
        const target = state.selectedOrder && typeof state.selectedOrder.targetUrl === "string"
          ? state.selectedOrder.targetUrl.trim()
          : "";
        if (!target) return;

        try {
          await writeToClipboard(target);
          notify("success", "Complete target link copied to clipboard.", "Link Copied");
        } catch {
          notify("error", "Unable to copy the link. Please copy it manually.", "Copy Failed");
        }
      });
    }
  }

  function resetForUser(userId) {
    closeOrderModal();
    state.userId = userId;
    state.status = "all";
    state.search = "";
    state.page = 1;
    state.loading = false;
    state.error = null;
    const searchInput = $("auo-search");
    if (searchInput) searchInput.value = "";
    render();
  }

  function init() {
    if (!$("au-orders")) return;

    const params = new URLSearchParams(location.search);
    const userId = params.get("id");
    const usersSource = window.RGAdminUsersSource;
    if (!userId || !usersSource || !usersSource.get(userId)) {
      return;
    }

    bindEvents();
    resetForUser(userId);
  }

  document.addEventListener("DOMContentLoaded", init);
})();
