/**
 * RG Boosting — User Details -> Transactions Tab Controller
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 * Consumes window.RGAdminUserTransactionsSource (centralized mock dataset).
 */
(() => {
  "use strict";

  const PAGE_SIZE = 10;
  const MINUS_SIGN = "\u2212";

  const TYPE_META = {
    deposit: { label: "Deposit", tone: "deposit" },
    order_payment: { label: "Order Payment", tone: "order_payment" },
    refund: { label: "Refund", tone: "refund" },
    admin_credit: { label: "Admin Credit", tone: "admin_credit" },
    admin_debit: { label: "Admin Debit", tone: "admin_debit" },
  };

  const EMPTY_FILTER_MESSAGES = {
    credits: "No credit transactions",
    debits: "No debit transactions",
    refunds: "No refund transactions",
  };

  const state = {
    userId: null,
    filter: "all",
    search: "",
    page: 1,
    loading: false,
    error: null,
    selectedTransaction: null,
    modalOpen: false,
    lastTriggerEl: null,
  };

  const currencyFormatter = new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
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

  function formatPeso(amount) {
    const num = Math.abs(Number(amount) || 0);
    return currencyFormatter.format(num);
  }

  function formatSignedAmount(txn) {
    const isCredit = txn.direction === "credit";
    const sign = isCredit ? "+" : MINUS_SIGN;
    return `${sign}${formatPeso(txn.amount)}`;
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

  function typeBadge(type) {
    const meta = TYPE_META[type] || { label: String(type || "Unknown"), tone: "deposit" };
    const node = el("span", `adm-status-badge aut-type-badge aut-type-${meta.tone}`);
    node.append(el("span", "adm-status-dot"), meta.label);
    return node;
  }

  function buildPaymentMethodNode(paymentMethod) {
    if (paymentMethod === "GCash") {
      const wrap = el("span", "aut-pm-gcash");
      const iconBox = el("span", "aut-pm-gcash-icon");
      iconBox.setAttribute("aria-hidden", "true");
      iconBox.append(lucideIcon("wallet"));
      wrap.append(iconBox, el("span", "aut-pm-gcash-label", "GCash"));
      return wrap;
    }
    return el("span", "aut-pm-none", "\u2014");
  }

  function setEmptyIcon(name) {
    const wrap = $("aut-empty-icon-wrap");
    if (!wrap) return;
    wrap.replaceChildren(lucideIcon(name));
    refreshIcons(wrap);
  }

  function renderStats(stats) {
    document.querySelectorAll("[data-aut-filter]").forEach((btn) => {
      const key = btn.dataset.autFilter;
      btn.setAttribute("aria-pressed", String(key === state.filter));
      const val = btn.querySelector("[data-aut-stat]");
      if (!val) return;
      if (key === "all") {
        val.textContent = numberFormatter.format(stats.totalTransactions || 0);
      } else if (key === "credits") {
        val.textContent = formatPeso(stats.totalCredits || 0);
      } else if (key === "debits") {
        val.textContent = formatPeso(stats.totalDebits || 0);
      } else if (key === "refunds") {
        val.textContent = formatPeso(stats.totalRefunds || 0);
      }
    });
  }

  function renderEmptyState(stats) {
    const titleEl = $("aut-empty-title");
    const descEl = $("aut-empty-desc");
    const actionBtn = $("aut-empty-action");
    const hasQuery = state.search.trim().length > 0;

    if (hasQuery) {
      setEmptyIcon("search-x");
      titleEl.textContent = "No matching transactions";
      descEl.textContent = "We couldn't find any transactions matching that Transaction ID.";
      actionBtn.textContent = "Clear Search";
      actionBtn.dataset.emptyAction = "clear-search";
      actionBtn.hidden = false;
      return;
    }

    if (stats.totalTransactions > 0 && state.filter !== "all") {
      setEmptyIcon("receipt");
      titleEl.textContent = EMPTY_FILTER_MESSAGES[state.filter] || "No transactions found";
      descEl.textContent = "Try viewing all transactions to see this customer's complete wallet history.";
      actionBtn.textContent = "View All Transactions";
      actionBtn.dataset.emptyAction = "view-all";
      actionBtn.hidden = false;
      return;
    }

    setEmptyIcon("receipt");
    titleEl.textContent = "No transactions yet";
    descEl.textContent = "Completed wallet transactions for this customer will appear here.";
    actionBtn.textContent = "";
    delete actionBtn.dataset.emptyAction;
    actionBtn.hidden = true;
  }

  function renderPagination(page, pages, start, itemsLength, total) {
    const rangeEl = $("aut-range");
    const prevBtn = $("aut-prev");
    const nextBtn = $("aut-next");
    const numbersEl = $("aut-numbers");

    const noun = total === 1 ? "transaction" : "transactions";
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
    const tbody = $("aut-rows");
    tbody.replaceChildren();

    for (const txn of items) {
      const tr = el("tr");

      const tdId = el("td", "adm-cell-id");
      tdId.append(el("span", "order-id-badge", txn.transactionId));

      const tdType = el("td");
      tdType.append(typeBadge(txn.type));

      const amountClass = txn.direction === "credit" ? "aut-amount-credit" : "aut-amount-debit";
      const tdAmount = el("td", `adm-cell-amount aut-cell-amount ${amountClass}`, formatSignedAmount(txn));

      const tdDate = el("td", "aut-cell-date");
      tdDate.append(formatDateTime(txn.createdAt));

      const tdActions = el("td", "aut-col-actions");
      const viewBtn = el("button", "btn-row-details", "View");
      viewBtn.type = "button";
      viewBtn.setAttribute("aria-label", `View details for transaction ${txn.transactionId}`);
      viewBtn.addEventListener("click", () => openTransactionModal(txn.transactionId, viewBtn));
      tdActions.append(viewBtn);

      tr.append(tdId, tdType, tdAmount, tdDate, tdActions);
      tbody.append(tr);
    }
  }

  function render() {
    const loadingEl = $("aut-loading");
    const emptyEl = $("aut-empty");
    const tableWrap = $("aut-table-wrap");
    const paginationEl = $("aut-pagination");
    const clearBtn = $("aut-search-clear");

    if (clearBtn) clearBtn.hidden = state.search.length === 0;

    if (state.loading) {
      loadingEl.hidden = false;
      emptyEl.hidden = true;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      return;
    }

    loadingEl.hidden = true;

    const txSource = window.RGAdminUserTransactionsSource;
    if (!txSource || typeof txSource.query !== "function") {
      emptyEl.hidden = false;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      setEmptyIcon("alert-circle");
      $("aut-empty-title").textContent = "Unable to load transactions";
      $("aut-empty-desc").textContent = "Transaction data source is unavailable.";
      $("aut-empty-action").hidden = true;
      return;
    }

    const result = txSource.query({
      userId: state.userId,
      filter: state.filter,
      search: state.search,
      page: state.page,
      pageSize: PAGE_SIZE,
    });

    state.page = result.page;
    renderStats(result.stats);

    if (result.total === 0) {
      emptyEl.hidden = false;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      renderEmptyState(result.stats);
      return;
    }

    emptyEl.hidden = true;
    tableWrap.hidden = false;
    paginationEl.hidden = false;
    renderTableRows(result.items);
    renderPagination(result.page, result.pages, result.start, result.items.length, result.total);
  }

  function populateTransactionModal(txn) {
    const txSource = window.RGAdminUserTransactionsSource;
    const description = txSource && typeof txSource.getDescription === "function"
      ? txSource.getDescription(txn)
      : txn.description;

    $("aut-dm-title").textContent = txn.transactionId;
    $("aut-dm-head-type").replaceChildren(typeBadge(txn.type));

    // A. Transaction Information
    $("aut-dm-txn-id").textContent = txn.transactionId;
    $("aut-dm-type").replaceChildren(typeBadge(txn.type));

    // B. Transaction Details
    $("aut-dm-description").textContent = description || "\u2014";
    const amountEl = $("aut-dm-amount");
    amountEl.textContent = formatSignedAmount(txn);
    amountEl.classList.toggle("aut-amount-credit", txn.direction === "credit");
    amountEl.classList.toggle("aut-amount-debit", txn.direction !== "credit");

    $("aut-dm-payment-method").replaceChildren(buildPaymentMethodNode(txn.paymentMethod));

    // C. Wallet Information
    $("aut-dm-balance-before").textContent = formatPeso(txn.balanceBefore);
    $("aut-dm-balance-after").textContent = formatPeso(txn.balanceAfter);

    // D. Date Information
    $("aut-dm-date").textContent = formatDateTimeText(txn.createdAt);
  }

  function openTransactionModal(transactionId, triggerEl) {
    const txSource = window.RGAdminUserTransactionsSource;
    if (!txSource || typeof txSource.getTransactionById !== "function") return;

    const txn = txSource.getTransactionById(state.userId, transactionId);
    if (!txn) return;

    state.selectedTransaction = txn;
    state.modalOpen = true;
    state.lastTriggerEl = triggerEl || document.activeElement;

    populateTransactionModal(txn);

    const backdrop = $("aut-details-backdrop");
    const dialog = $("aut-details-modal");
    if (!backdrop || !dialog) return;

    document.body.classList.add("an-modal-open");
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    refreshIcons(dialog);
    window.setTimeout(() => dialog.focus(), 30);
  }

  function closeTransactionModal() {
    if (!state.modalOpen) return;
    const backdrop = $("aut-details-backdrop");
    if (backdrop) {
      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
    }

    state.modalOpen = false;
    state.selectedTransaction = null;
    document.body.classList.remove("an-modal-open");

    if (state.lastTriggerEl && typeof state.lastTriggerEl.focus === "function") {
      state.lastTriggerEl.focus();
    }
    state.lastTriggerEl = null;
  }

  function bindEvents() {
    // 4 clickable statistics cards
    document.querySelectorAll("[data-aut-filter]").forEach((btn) => {
      btn.addEventListener("click", () => {
        state.filter = btn.dataset.autFilter || "all";
        state.page = 1;
        render();
      });
    });

    // Live search (Transaction ID only)
    const searchInput = $("aut-search");
    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.search = searchInput.value;
        state.page = 1;
        render();
      });
    }

    const clearSearchBtn = $("aut-search-clear");
    if (clearSearchBtn && searchInput) {
      clearSearchBtn.addEventListener("click", () => {
        searchInput.value = "";
        state.search = "";
        state.page = 1;
        render();
        searchInput.focus();
      });
    }

    // Empty state contextual actions
    const emptyAction = $("aut-empty-action");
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
          state.filter = "all";
          state.page = 1;
          render();
        }
      });
    }

    // Pagination controls (preserves current search & selected card filter)
    const pagesWrap = $("aut-pages");
    if (pagesWrap) {
      pagesWrap.addEventListener("click", (event) => {
        const btn = event.target.closest("button[data-page]");
        if (!btn || btn.disabled) return;
        state.page = Number(btn.dataset.page) || 1;
        render();
        const tableWrap = $("aut-table-wrap");
        if (tableWrap) tableWrap.scrollTop = 0;
      });
    }

    // Modal close buttons & backdrop click
    document.querySelectorAll("[data-aut-close-modal]").forEach((btn) => {
      btn.addEventListener("click", closeTransactionModal);
    });

    const backdrop = $("aut-details-backdrop");
    if (backdrop) {
      backdrop.addEventListener("click", (event) => {
        if (event.target === backdrop) closeTransactionModal();
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && state.modalOpen) {
        closeTransactionModal();
      }
    });
  }

  function resetForUser(userId) {
    closeTransactionModal();
    state.userId = userId;
    state.filter = "all";
    state.search = "";
    state.page = 1;
    state.loading = false;
    state.error = null;
    const searchInput = $("aut-search");
    if (searchInput) searchInput.value = "";
    render();
  }

  function init() {
    if (!$("au-transactions")) return;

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
