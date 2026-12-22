/**
 * RG Boosting — My Orders Page Interactions
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  const DATA = window.RG_ORDERS_DATA || {};
  const RAW_ORDERS = Array.isArray(DATA.orders) ? DATA.orders : [];
  const HAS_NEW_ORDER_ROUTE = Boolean(DATA.hasNewOrderRoute);
  const NEW_ORDER_URL = typeof DATA.newOrderUrl === "string" ? DATA.newOrderUrl : "/new-order.php";

  // Sort strictly Newest First based on ISO order creation date
  const ORDERS = [...RAW_ORDERS].sort((a, b) => {
    const tA = Date.parse(a.createdAt || "") || 0;
    const tB = Date.parse(b.createdAt || "") || 0;
    return tB - tA;
  });

  const ORDER_MAP = new Map(ORDERS.map((order) => [String(order.id), order]));

  const STATUS_CLASSES = [
    "ord-status-pending",
    "ord-status-in_progress",
    "ord-status-completed",
    "ord-status-partial",
    "ord-status-cancelled",
  ];

  const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    "input:not([disabled])",
    "select:not([disabled])",
    "textarea:not([disabled])",
    "[tabindex]:not([tabindex='-1'])",
  ].join(", ");

  const state = {
    statusFilter: "all",
    searchQuery: "",
    currentPage: 1,
    rowsPerPage: 10,
    activeOrder: null,
    lastFocused: null,
    modalOpen: false,
  };

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  function createIcon(name, className) {
    const el = document.createElement("i");
    el.setAttribute("data-lucide", name);
    el.setAttribute("aria-hidden", "true");
    if (className) {
      el.className = className;
    }
    return el;
  }

  function formatNumber(val) {
    const num = Number(val);
    return Number.isFinite(num) ? num.toLocaleString("en-US") : "0";
  }

  function safeExternalUrl(rawUrl) {
    try {
      const parsed = new URL(String(rawUrl || "").trim());
      if (parsed.protocol === "https:" || parsed.protocol === "http:") {
        return parsed.href;
      }
      return null;
    } catch {
      return null;
    }
  }

  function shortenLink(url, maxLen = 34) {
    const clean = String(url || "")
      .trim()
      .replace(/^https?:\/\/(www\.)?/i, "")
      .replace(/\/+$/, "");

    if (clean.length <= maxLen) return clean;
    const head = Math.floor((maxLen - 1) * 0.68);
    const tail = maxLen - 1 - head;
    return `${clean.slice(0, head)}…${clean.slice(-tail)}`;
  }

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

  /* ------------------------------------------------------------------------
     1. FILTERING & PAGINATION HELPERS
     ------------------------------------------------------------------------ */
  function getFilteredOrders() {
    const query = state.searchQuery.trim().toLowerCase();
    const status = state.statusFilter;

    return ORDERS.filter((order) => {
      const matchesStatus = status === "all" || order.status === status;
      if (!matchesStatus) return false;

      if (query === "") return true;

      const id = String(order.id || "").toLowerCase();
      const service = String(order.service || "").toLowerCase();
      const link = String(order.link || "").toLowerCase();
      return id.includes(query) || service.includes(query) || link.includes(query);
    });
  }

  function buildPageList(current, total) {
    if (total <= 7) {
      return Array.from({ length: total }, (_, idx) => idx + 1);
    }

    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);

    if (start > 2) pages.push("...");
    for (let i = start; i <= end; i += 1) {
      pages.push(i);
    }
    if (end < total - 1) pages.push("...");
    pages.push(total);
    return pages;
  }

  /* ------------------------------------------------------------------------
     2. RENDERING — TABLE, MOBILE CARDS, EMPTY STATES & PAGINATION
     ------------------------------------------------------------------------ */
  function createStatusBadge(order) {
    const badge = document.createElement("span");
    badge.className = `ord-status-badge ord-status-${order.status}`;
    const dot = document.createElement("span");
    dot.className = "ord-status-dot";
    dot.setAttribute("aria-hidden", "true");
    badge.append(dot, document.createTextNode(order.statusLabel));
    return badge;
  }

  function createViewDetailsButton(order, label) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "ord-view-btn";
    btn.setAttribute("data-ord-details", order.id);
    btn.setAttribute("aria-label", `View details for order ${order.id}`);

    const text = document.createElement("span");
    text.textContent = label;
    btn.append(text, createIcon("chevron-right"));
    return btn;
  }

  function renderTableRows(tbody, pageItems) {
    tbody.textContent = "";
    const frag = document.createDocumentFragment();

    pageItems.forEach((order) => {
      const tr = document.createElement("tr");
      tr.className = "ord-row";

      // Order ID
      const tdId = document.createElement("td");
      const idBadge = document.createElement("span");
      idBadge.className = "order-id-badge";
      idBadge.textContent = order.id;
      tdId.appendChild(idBadge);

      // Service Name
      const tdService = document.createElement("td");
      tdService.className = "ord-cell-service";
      const svcWrap = document.createElement("div");
      svcWrap.className = "ord-service-wrap";
      const svcName = document.createElement("span");
      svcName.className = "ord-service-name";
      svcName.textContent = order.service;
      const svcPlatform = document.createElement("span");
      svcPlatform.className = "ord-service-platform";
      svcPlatform.textContent = order.platform;
      svcWrap.append(svcName, svcPlatform);
      tdService.appendChild(svcWrap);

      // Target Link (shortened)
      const tdLink = document.createElement("td");
      tdLink.className = "ord-cell-link";
      const linkSpan = document.createElement("span");
      linkSpan.className = "ord-link-short";
      linkSpan.textContent = order.linkShort || shortenLink(order.link);
      linkSpan.title = order.link;
      tdLink.appendChild(linkSpan);

      // Quantity
      const tdQty = document.createElement("td");
      tdQty.className = "ord-cell-qty";
      tdQty.textContent = formatNumber(order.quantity);

      // Charge
      const tdCharge = document.createElement("td");
      tdCharge.className = "ord-cell-charge";
      tdCharge.textContent = order.chargeFormatted;

      // Status
      const tdStatus = document.createElement("td");
      tdStatus.appendChild(createStatusBadge(order));

      // Date
      const tdDate = document.createElement("td");
      tdDate.className = "ord-cell-date";
      tdDate.textContent = order.dateFormatted;

      // View Details
      const tdAction = document.createElement("td");
      tdAction.className = "ord-cell-action";
      tdAction.appendChild(createViewDetailsButton(order, "View Details"));

      tr.append(tdId, tdService, tdLink, tdQty, tdCharge, tdStatus, tdDate, tdAction);
      frag.appendChild(tr);
    });

    tbody.appendChild(frag);
  }

  function renderMobileCards(container, pageItems) {
    container.textContent = "";
    const frag = document.createDocumentFragment();

    pageItems.forEach((order) => {
      const card = document.createElement("article");
      card.className = "ord-card";

      const top = document.createElement("div");
      top.className = "ord-card-top";
      const idBadge = document.createElement("span");
      idBadge.className = "order-id-badge";
      idBadge.textContent = order.id;
      top.append(idBadge, createStatusBadge(order));

      const svc = document.createElement("div");
      svc.className = "ord-card-service";
      const title = document.createElement("h3");
      title.className = "ord-card-service-name";
      title.textContent = order.service;
      const linkLine = document.createElement("div");
      linkLine.className = "ord-card-link";
      const linkText = document.createElement("span");
      linkText.className = "ord-card-link-text";
      linkText.textContent = order.linkShort || shortenLink(order.link, 38);
      linkText.title = order.link;
      linkLine.append(createIcon("link-2"), linkText);
      svc.append(title, linkLine);

      const metrics = document.createElement("div");
      metrics.className = "ord-card-metrics";

      const qtyMetric = document.createElement("div");
      qtyMetric.className = "ord-card-metric";
      const qtyLabel = document.createElement("span");
      qtyLabel.className = "ord-card-metric-label";
      qtyLabel.textContent = "Quantity";
      const qtyVal = document.createElement("span");
      qtyVal.className = "ord-card-metric-value";
      qtyVal.textContent = formatNumber(order.quantity);
      qtyMetric.append(qtyLabel, qtyVal);

      const chgMetric = document.createElement("div");
      chgMetric.className = "ord-card-metric";
      const chgLabel = document.createElement("span");
      chgLabel.className = "ord-card-metric-label";
      chgLabel.textContent = "Charge";
      const chgVal = document.createElement("span");
      chgVal.className = "ord-card-metric-value ord-card-charge";
      chgVal.textContent = order.chargeFormatted;
      chgMetric.append(chgLabel, chgVal);

      metrics.append(qtyMetric, chgMetric);

      const foot = document.createElement("div");
      foot.className = "ord-card-foot";
      const dateSpan = document.createElement("span");
      dateSpan.className = "ord-card-date";
      dateSpan.textContent = order.dateFormatted;
      foot.append(dateSpan, createViewDetailsButton(order, "View Details"));

      card.append(top, svc, metrics, foot);
      frag.appendChild(card);
    });

    container.appendChild(frag);
  }

  function renderEmptyState(emptyWrap) {
    const iconBox = document.getElementById("ord-empty-icon");
    const titleEl = document.getElementById("ord-empty-title");
    const descEl = document.getElementById("ord-empty-desc");
    const actionBox = document.getElementById("ord-empty-action");
    if (!iconBox || !titleEl || !descEl || !actionBox) return;

    const hasQuery = state.searchQuery.trim() !== "";
    const hasStatus = state.statusFilter !== "all";

    let iconName = "inbox";
    let title = "";
    let desc = "";
    let actionEl = null;

    if (ORDERS.length === 0) {
      iconName = "shopping-bag";
      title = "You haven't placed any orders yet.";
      desc = "Start your first boosting campaign and track every update right here.";
      if (HAS_NEW_ORDER_ROUTE) {
        const a = document.createElement("a");
        a.href = NEW_ORDER_URL;
        a.className = "btn btn-primary";
        a.append(createIcon("plus-circle"), document.createTextNode("Create New Order"));
        actionEl = a;
      } else {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn-primary";
        btn.setAttribute("data-coming-soon", "New Order page is coming soon.");
        btn.append(createIcon("plus-circle"), document.createTextNode("Create New Order"));
        actionEl = btn;
      }
    } else if (hasQuery && hasStatus) {
      iconName = "filter-x";
      title = "No orders match your filters.";
      desc = "Try broadening your search term or resetting the active status filter.";
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "btn btn-glass";
      btn.id = "ord-empty-clear-all";
      btn.append(createIcon("rotate-ccw"), document.createTextNode("Clear Filters"));
      btn.addEventListener("click", clearAllFilters);
      actionEl = btn;
    } else if (hasQuery) {
      iconName = "search-x";
      title = "No matching orders found.";
      desc = `No orders matched "${state.searchQuery.trim()}". Check the ID, service name, or link.`;
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "btn btn-glass";
      btn.id = "ord-empty-clear-search";
      btn.append(createIcon("x"), document.createTextNode("Clear Search"));
      btn.addEventListener("click", clearSearch);
      actionEl = btn;
    } else {
      iconName = "layers";
      title = "No orders under this status.";
      desc = "There are currently no orders with the selected status.";
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "btn btn-glass";
      btn.id = "ord-empty-view-all";
      btn.append(createIcon("list"), document.createTextNode("View All Orders"));
      btn.addEventListener("click", () => setStatusFilter("all"));
      actionEl = btn;
    }

    iconBox.textContent = "";
    iconBox.appendChild(createIcon(iconName));
    titleEl.textContent = title;
    descEl.textContent = desc;
    actionBox.textContent = "";
    if (actionEl) actionBox.appendChild(actionEl);

    emptyWrap.hidden = false;
  }

  function renderPagination(totalFiltered, totalPages) {
    const nav = document.getElementById("ord-pagination");
    const rangeEl = document.getElementById("ord-range-text");
    const numbersEl = document.getElementById("ord-page-numbers");
    const prevBtn = document.getElementById("ord-prev-btn");
    const nextBtn = document.getElementById("ord-next-btn");
    if (!nav || !rangeEl || !numbersEl || !prevBtn || !nextBtn) return;

    if (totalFiltered === 0) {
      nav.hidden = true;
      return;
    }

    nav.hidden = false;
    const startIdx = (state.currentPage - 1) * state.rowsPerPage;
    const endIdx = Math.min(totalFiltered, startIdx + state.rowsPerPage);
    rangeEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${totalFiltered} order${totalFiltered === 1 ? "" : "s"}`;

    prevBtn.disabled = state.currentPage <= 1;
    nextBtn.disabled = state.currentPage >= totalPages;

    numbersEl.textContent = "";
    const list = buildPageList(state.currentPage, totalPages);
    list.forEach((entry) => {
      if (entry === "...") {
        const span = document.createElement("span");
        span.className = "ord-page-ellipsis";
        span.setAttribute("aria-hidden", "true");
        span.textContent = "…";
        numbersEl.appendChild(span);
        return;
      }

      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = `ord-page-btn${entry === state.currentPage ? " is-active" : ""}`;
      btn.textContent = String(entry);
      btn.setAttribute("aria-label", `Page ${entry}`);
      if (entry === state.currentPage) {
        btn.setAttribute("aria-current", "page");
      }
      btn.addEventListener("click", () => goToPage(entry));
      numbersEl.appendChild(btn);
    });
  }

  function render() {
    const tbody = document.getElementById("ord-table-body");
    const tableWrap = document.getElementById("ord-table-wrap");
    const cardsGrid = document.getElementById("ord-cards-grid");
    const emptyState = document.getElementById("ord-empty-state");
    const countPill = document.getElementById("ord-count-pill");
    if (!tbody || !tableWrap || !cardsGrid || !emptyState) return;

    const filtered = getFilteredOrders();
    const totalFiltered = filtered.length;
    const totalPages = Math.max(1, Math.ceil(totalFiltered / state.rowsPerPage));

    if (state.currentPage > totalPages) {
      state.currentPage = totalPages;
    }

    if (countPill) {
      countPill.textContent = `${totalFiltered} order${totalFiltered === 1 ? "" : "s"}`;
    }

    if (totalFiltered === 0) {
      tbody.textContent = "";
      cardsGrid.textContent = "";
      tableWrap.classList.add("is-empty");
      cardsGrid.classList.add("is-empty");
      renderEmptyState(emptyState);
      renderPagination(0, 1);
      refreshIcons();
      return;
    }

    const start = (state.currentPage - 1) * state.rowsPerPage;
    const pageItems = filtered.slice(start, start + state.rowsPerPage);

    emptyState.hidden = true;
    tableWrap.classList.remove("is-empty");
    cardsGrid.classList.remove("is-empty");

    renderTableRows(tbody, pageItems);
    renderMobileCards(cardsGrid, pageItems);
    renderPagination(totalFiltered, totalPages);
    refreshIcons();
  }

  /* ------------------------------------------------------------------------
     3. STATE UPDATES (FILTERS, SEARCH, PAGINATION)
     ------------------------------------------------------------------------ */
  function syncFilterUI() {
    document.querySelectorAll("[data-ord-status-tab]").forEach((tab) => {
      const isMatch = tab.getAttribute("data-ord-status-tab") === state.statusFilter;
      tab.classList.toggle("is-active", isMatch);
      tab.setAttribute("aria-selected", isMatch ? "true" : "false");
    });

    document.querySelectorAll("[data-ord-stat-filter]").forEach((card) => {
      const isMatch = card.getAttribute("data-ord-stat-filter") === state.statusFilter;
      card.classList.toggle("is-selected", isMatch);
      card.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });
  }

  function setStatusFilter(statusKey, options = {}) {
    state.statusFilter = statusKey;
    state.currentPage = 1;
    syncFilterUI();
    render();

    if (options.scrollToList) {
      const section = document.getElementById("ord-list-section");
      if (section) {
        section.scrollIntoView({ behavior: "smooth", block: "nearest" });
      }
    }
  }

  function clearSearch() {
    const input = document.getElementById("ord-search-input");
    const clearBtn = document.getElementById("ord-search-clear");
    state.searchQuery = "";
    state.currentPage = 1;
    if (input) {
      input.value = "";
      input.focus();
    }
    if (clearBtn) {
      clearBtn.hidden = true;
    }
    render();
  }

  function clearAllFilters() {
    const input = document.getElementById("ord-search-input");
    const clearBtn = document.getElementById("ord-search-clear");
    state.searchQuery = "";
    state.statusFilter = "all";
    state.currentPage = 1;
    if (input) input.value = "";
    if (clearBtn) clearBtn.hidden = true;
    syncFilterUI();
    render();
  }

  function goToPage(page) {
    const filtered = getFilteredOrders();
    const totalPages = Math.max(1, Math.ceil(filtered.length / state.rowsPerPage));
    const clamped = Math.min(Math.max(1, page), totalPages);
    if (clamped === state.currentPage) return;
    state.currentPage = clamped;
    render();

    const section = document.getElementById("ord-list-section");
    if (section) {
      section.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  /* ------------------------------------------------------------------------
     4. ORDER DETAILS MODAL (OVERVIEW, INFO, TIMELINE, ALLOWED ACTIONS)
     ------------------------------------------------------------------------ */
  function buildInfoItem(label, value, highlight = false) {
    const item = document.createElement("div");
    item.className = `ord-info-item${highlight ? " is-highlight" : ""}`;
    const dt = document.createElement("dt");
    dt.textContent = label;
    const dd = document.createElement("dd");
    dd.textContent = value;
    item.append(dt, dd);
    return item;
  }

  function getTimelineIcon(step) {
    if (step.state === "completed") return "check";
    if (step.stage === "cancelled") return "x";
    if (step.stage === "partial") return "alert-triangle";
    if (step.stage === "completed" && step.state === "current") return "check";
    if (step.stage === "in_progress" && step.state === "current") return "loader";
    if (step.stage === "pending" && step.state === "current") return "clock";
    return "circle";
  }

  function renderModalContent(order) {
    const orderIdTitle = document.getElementById("ord-modal-order-id");
    const statusBadge = document.getElementById("ord-modal-status-badge");
    const statusText = document.getElementById("ord-modal-status-text");
    const platformEl = document.getElementById("ord-modal-platform");
    const overviewIdEl = document.getElementById("ord-modal-overview-id");
    const serviceEl = document.getElementById("ord-modal-service");
    const linkEl = document.getElementById("ord-modal-link");
    const openLinkBtn = document.getElementById("ord-open-link-btn");
    const infoGrid = document.getElementById("ord-modal-info-grid");
    const timelineEl = document.getElementById("ord-modal-timeline");

    if (orderIdTitle) orderIdTitle.textContent = order.id;
    if (overviewIdEl) overviewIdEl.textContent = order.id;
    if (statusText) statusText.textContent = order.statusLabel;
    if (statusBadge) {
      STATUS_CLASSES.forEach((cls) => statusBadge.classList.remove(cls));
      statusBadge.classList.add(`ord-status-${order.status}`);
    }
    if (platformEl) platformEl.textContent = order.platform;
    if (serviceEl) serviceEl.textContent = order.service;
    if (linkEl) linkEl.textContent = order.link;

    if (openLinkBtn) {
      const validUrl = safeExternalUrl(order.link);
      if (validUrl) {
        openLinkBtn.href = validUrl;
        openLinkBtn.classList.remove("is-disabled");
        openLinkBtn.removeAttribute("aria-disabled");
        openLinkBtn.setAttribute("tabindex", "0");
      } else {
        openLinkBtn.href = "#";
        openLinkBtn.classList.add("is-disabled");
        openLinkBtn.setAttribute("aria-disabled", "true");
        openLinkBtn.setAttribute("tabindex", "-1");
      }
    }

    // Section B: Order Information (Start Count & Remains rendered only when available)
    if (infoGrid) {
      infoGrid.textContent = "";
      infoGrid.appendChild(buildInfoItem("Quantity", formatNumber(order.quantity)));
      if (order.startCount !== null && order.startCount !== undefined) {
        infoGrid.appendChild(buildInfoItem("Start Count", formatNumber(order.startCount)));
      }
      if (order.remains !== null && order.remains !== undefined) {
        infoGrid.appendChild(buildInfoItem("Remains", formatNumber(order.remains)));
      }
      infoGrid.appendChild(buildInfoItem("Rate per 1,000", order.rateFormatted));
      infoGrid.appendChild(buildInfoItem("Total Charge", order.chargeFormatted, true));
      infoGrid.appendChild(buildInfoItem("Order Date", order.dateFormatted));
      infoGrid.appendChild(buildInfoItem("Last Update", order.updatedFormatted));
    }

    // Section C: Vertical Timeline (strictly real event timestamps & descriptions)
    if (timelineEl) {
      timelineEl.textContent = "";
      const steps = Array.isArray(order.timeline) ? order.timeline : [];

      steps.forEach((step) => {
        const li = document.createElement("li");
        li.className = `ord-tl-item is-${step.state} stage-${step.stage}`;

        const rail = document.createElement("div");
        rail.className = "ord-tl-rail";
        rail.setAttribute("aria-hidden", "true");
        const node = document.createElement("span");
        node.className = "ord-tl-node";
        node.appendChild(createIcon(getTimelineIcon(step)));
        const line = document.createElement("span");
        line.className = "ord-tl-line";
        rail.append(node, line);

        const content = document.createElement("div");
        content.className = "ord-tl-content";

        const head = document.createElement("div");
        head.className = "ord-tl-head";
        const label = document.createElement("span");
        label.className = "ord-tl-label";
        label.textContent = step.label;
        head.appendChild(label);

        if (step.state === "current") {
          const tag = document.createElement("span");
          tag.className = "ord-tl-state-tag";
          tag.textContent = "Current";
          head.appendChild(tag);
        }

        content.appendChild(head);

        if (step.timestamp) {
          const time = document.createElement("span");
          time.className = "ord-tl-time";
          time.textContent = step.timestamp;
          content.appendChild(time);
        }

        if (step.description) {
          const desc = document.createElement("p");
          desc.className = "ord-tl-desc";
          desc.textContent = step.description;
          content.appendChild(desc);
        }

        li.append(rail, content);
        timelineEl.appendChild(li);
      });
    }

    refreshIcons();
  }

  function openModal(orderId, triggerEl) {
    const order = ORDER_MAP.get(String(orderId));
    const backdrop = document.getElementById("ord-modal-backdrop");
    const closeBtn = document.getElementById("ord-modal-close-btn");
    if (!order || !backdrop) return;

    state.activeOrder = order;
    state.lastFocused = triggerEl || document.activeElement;
    state.modalOpen = true;

    renderModalContent(order);

    if ("inert" in backdrop) backdrop.inert = false;
    backdrop.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");

    window.requestAnimationFrame(() => {
      backdrop.classList.add("is-open");
      if (closeBtn) closeBtn.focus({ preventScroll: true });
    });
  }

  function closeModal() {
    const backdrop = document.getElementById("ord-modal-backdrop");
    if (!backdrop || !state.modalOpen) return;

    state.modalOpen = false;
    backdrop.classList.remove("is-open");
    backdrop.setAttribute("aria-hidden", "true");
    document.body.classList.remove("modal-open");
    if ("inert" in backdrop) backdrop.inert = true;

    if (state.lastFocused && typeof state.lastFocused.focus === "function") {
      state.lastFocused.focus({ preventScroll: true });
    }
    state.lastFocused = null;
    state.activeOrder = null;
  }

  function initEvents() {
    // Status tabs
    document.querySelectorAll("[data-ord-status-tab]").forEach((tab) => {
      tab.addEventListener("click", () => {
        const key = tab.getAttribute("data-ord-status-tab") || "all";
        setStatusFilter(key);
      });
    });

    // Clickable stat cards
    document.querySelectorAll("[data-ord-stat-filter]").forEach((card) => {
      card.addEventListener("click", () => {
        const key = card.getAttribute("data-ord-stat-filter") || "all";
        setStatusFilter(key, { scrollToList: true });
      });
    });

    // Live search + clear
    const searchInput = document.getElementById("ord-search-input");
    const clearBtn = document.getElementById("ord-search-clear");
    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.searchQuery = searchInput.value;
        state.currentPage = 1;
        if (clearBtn) clearBtn.hidden = searchInput.value.trim() === "";
        render();
      });
    }
    if (clearBtn) {
      clearBtn.addEventListener("click", clearSearch);
    }

    // Rows per page
    const perPageSelect = document.getElementById("ord-per-page-select");
    if (perPageSelect) {
      perPageSelect.addEventListener("change", () => {
        const nextSize = parseInt(perPageSelect.value, 10);
        if ([10, 25, 50].includes(nextSize)) {
          state.rowsPerPage = nextSize;
          state.currentPage = 1;
          render();
        }
      });
    }

    // Prev / Next buttons
    const prevBtn = document.getElementById("ord-prev-btn");
    const nextBtn = document.getElementById("ord-next-btn");
    if (prevBtn) prevBtn.addEventListener("click", () => goToPage(state.currentPage - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => goToPage(state.currentPage + 1));

    // Delegated View Details trigger
    document.addEventListener("click", (event) => {
      const btn = event.target.closest("[data-ord-details]");
      if (!btn) return;
      const orderId = btn.getAttribute("data-ord-details");
      if (orderId) openModal(orderId, btn);
    });

    // Modal close handlers
    const backdrop = document.getElementById("ord-modal-backdrop");
    const modal = document.getElementById("ord-details-modal");
    const closeBtn = document.getElementById("ord-modal-close-btn");

    if (backdrop && "inert" in backdrop) {
      backdrop.inert = true;
    }

    if (closeBtn) closeBtn.addEventListener("click", closeModal);
    if (backdrop) {
      backdrop.addEventListener("click", (event) => {
        if (event.target === backdrop) closeModal();
      });
    }

    // Modal allowed actions: Copy Order ID & Copy Target Link
    const copyIdBtn = document.getElementById("ord-copy-id-btn");
    const copyLinkBtn = document.getElementById("ord-copy-link-btn");

    if (copyIdBtn) {
      copyIdBtn.addEventListener("click", async () => {
        if (!state.activeOrder) return;
        const val = state.activeOrder.id;
        try {
          await writeToClipboard(val);
          notify("success", `Copied ${val} to clipboard.`, "Order ID Copied");
        } catch {
          notify("error", `Could not copy Order ID (${val}).`, "Copy Failed");
        }
      });
    }

    if (copyLinkBtn) {
      copyLinkBtn.addEventListener("click", async () => {
        if (!state.activeOrder) return;
        const val = state.activeOrder.link;
        try {
          await writeToClipboard(val);
          notify("success", "Target link copied to clipboard.", "Link Copied");
        } catch {
          notify("error", "Could not copy the target link.", "Copy Failed");
        }
      });
    }

    // Keyboard handling: Escape + Focus Trap
    document.addEventListener("keydown", (event) => {
      if (!state.modalOpen || !modal) return;

      if (event.key === "Escape") {
        event.preventDefault();
        closeModal();
        return;
      }

      if (event.key === "Tab") {
        const focusable = Array.from(modal.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
          (el) => el.offsetParent !== null && el.getAttribute("aria-disabled") !== "true"
        );
        if (focusable.length === 0) {
          event.preventDefault();
          modal.focus();
          return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === modal)) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    initEvents();
    render();
  });
})();
