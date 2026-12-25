/**
 * RG Boosting — User Details -> Account Activity & Account Management Controller
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 *
 * Consumes:
 *   - window.RGAdminUsersSource (centralized customer status & suspension reason)
 *   - window.RGAdminUserActivitySource (centralized activity log store)
 *   - window.RGNotifications (existing toast notification helper)
 */
(() => {
  "use strict";

  const PAGE_SIZE = 10;

  const STATUS_META = Object.freeze({
    active: Object.freeze({ label: "Active", tone: "completed" }),
    suspended: Object.freeze({ label: "Suspended", tone: "cancelled" }),
  });

  const state = {
    userId: null,
    type: "all",
    search: "",
    page: 1,
    activeModal: null, // null | "details" | "suspend" | "reactivate"
    selectedActivityKey: null,
    lastTriggerEl: null,
    unsubscribeUsers: null,
    unsubscribeActivity: null,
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
    const icon = document.createElement("i");
    icon.setAttribute("data-lucide", name);
    icon.setAttribute("aria-hidden", "true");
    return icon;
  }

  function refreshIcons(root) {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      if (root) window.lucide.createIcons({ nodes: [root] });
      else window.lucide.createIcons();
    }
  }

  function formatDateTimeNode(iso) {
    if (!iso) return el("span", "", "\u2014");
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return el("span", "", String(iso));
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

  function activityBadge(type, label) {
    const node = el("span", `adm-status-badge aua-type-badge aua-type-${type}`);
    node.append(el("span", "adm-status-dot"), label);
    return node;
  }

  function accountStatusBadge(status) {
    const meta = STATUS_META[status] || STATUS_META.active;
    const node = el("span", `adm-status-badge adm-status-${meta.tone}`);
    node.append(el("span", "adm-status-dot"), meta.label);
    return node;
  }

  function setEmptyIcon(name) {
    const wrap = $("aua-empty-icon-wrap");
    if (!wrap) return;
    wrap.replaceChildren(lucideIcon(name));
    refreshIcons(wrap);
  }

  function renderEmptyState(totalForUser) {
    const titleEl = $("aua-empty-title");
    const descEl = $("aua-empty-desc");
    const actionBtn = $("aua-empty-action");
    const hasSearch = state.search.trim().length > 0;
    const hasTypeFilter = state.type !== "all";

    if (totalForUser === 0) {
      setEmptyIcon("history");
      titleEl.textContent = "No activity yet";
      descEl.textContent = "Important account activities for this customer will appear here.";
      actionBtn.textContent = "";
      delete actionBtn.dataset.emptyAction;
      actionBtn.hidden = true;
      return;
    }

    if (hasSearch) {
      setEmptyIcon("search-x");
      titleEl.textContent = "No matching activities";
      descEl.textContent = "No activities match your current search. Try a different term or clear the search.";
      actionBtn.textContent = "Clear Search";
      actionBtn.dataset.emptyAction = "clear-search";
      actionBtn.hidden = false;
      return;
    }

    if (hasTypeFilter) {
      setEmptyIcon("filter-x");
      titleEl.textContent = "No activities found";
      descEl.textContent = "There are no records for the selected activity type.";
      actionBtn.textContent = "View All Activities";
      actionBtn.dataset.emptyAction = "view-all";
      actionBtn.hidden = false;
      return;
    }

    setEmptyIcon("history");
    titleEl.textContent = "No activity yet";
    descEl.textContent = "Important account activities for this customer will appear here.";
    actionBtn.textContent = "";
    delete actionBtn.dataset.emptyAction;
    actionBtn.hidden = true;
  }

  function renderPagination(page, pages, start, itemsLength, total) {
    const rangeEl = $("aua-range");
    const prevBtn = $("aua-prev");
    const nextBtn = $("aua-next");
    const numbersEl = $("aua-numbers");

    const noun = total === 1 ? "activity" : "activities";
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
    const tbody = $("aua-rows");
    tbody.replaceChildren();

    for (const item of items) {
      const tr = el("tr");

      const tdActivity = el("td", "aua-cell-activity");
      tdActivity.append(activityBadge(item.type, item.activity));

      const tdDesc = el("td", "aua-cell-desc", item.description);

      const tdDate = el("td", "aua-cell-date");
      tdDate.append(formatDateTimeNode(item.createdAt));

      const tdActions = el("td", "aua-col-actions");
      const viewBtn = el("button", "btn-row-details", "View");
      viewBtn.type = "button";
      viewBtn.setAttribute("aria-label", `View details for ${item.activity}`);
      viewBtn.addEventListener("click", () => openDetailsModal(item._key, viewBtn));
      tdActions.append(viewBtn);

      tr.append(tdActivity, tdDesc, tdDate, tdActions);
      tbody.append(tr);
    }
  }

  function renderLogs() {
    const emptyEl = $("aua-empty");
    const tableWrap = $("aua-table-wrap");
    const paginationEl = $("aua-pagination");
    const clearBtn = $("aua-search-clear");

    if (clearBtn) clearBtn.hidden = state.search.length === 0;

    const activitySource = window.RGAdminUserActivitySource;
    if (!activitySource || typeof activitySource.query !== "function") {
      emptyEl.hidden = false;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      setEmptyIcon("alert-circle");
      $("aua-empty-title").textContent = "Unable to load activities";
      $("aua-empty-desc").textContent = "Activity data source is unavailable.";
      $("aua-empty-action").hidden = true;
      return;
    }

    const result = activitySource.query({
      userId: state.userId,
      type: state.type,
      search: state.search,
      page: state.page,
      pageSize: PAGE_SIZE,
    });

    state.page = result.page;

    if (result.total === 0) {
      emptyEl.hidden = false;
      tableWrap.hidden = true;
      paginationEl.hidden = true;
      renderEmptyState(result.totalForUser);
      return;
    }

    emptyEl.hidden = true;
    tableWrap.hidden = false;
    paginationEl.hidden = false;
    renderTableRows(result.items);
    renderPagination(result.page, result.pages, result.start, result.items.length, result.total);
  }

  function renderAccountManagement() {
    const usersSource = window.RGAdminUsersSource;
    const user = usersSource && state.userId ? usersSource.get(state.userId) : null;
    if (!user) return;

    const isSuspended = user.accountStatus === "suspended";
    const statusWrap = $("aua-manage-status");
    const descEl = $("aua-manage-desc");
    const suspendBtn = $("aua-suspend-btn");
    const reactivateBtn = $("aua-reactivate-btn");

    if (statusWrap) {
      statusWrap.replaceChildren(accountStatusBadge(user.accountStatus));
    }
    if (descEl) {
      descEl.textContent = isSuspended
        ? "This customer's account is currently suspended and cannot access their account."
        : "This customer's account is currently active with full access.";
    }
    if (suspendBtn) suspendBtn.hidden = isSuspended;
    if (reactivateBtn) reactivateBtn.hidden = !isSuspended;
  }

  function getModalElements(name) {
    if (name === "details") {
      return { backdrop: $("aua-details-backdrop"), dialog: $("aua-details-modal") };
    }
    if (name === "suspend") {
      return { backdrop: $("aua-suspend-backdrop"), dialog: $("aua-suspend-modal") };
    }
    if (name === "reactivate") {
      return { backdrop: $("aua-reactivate-backdrop"), dialog: $("aua-reactivate-modal") };
    }
    return { backdrop: null, dialog: null };
  }

  function openModal(name, triggerEl) {
    closeActiveModal({ restoreFocus: false });
    const { backdrop, dialog } = getModalElements(name);
    if (!backdrop || !dialog) return;

    state.activeModal = name;
    state.lastTriggerEl = triggerEl || document.activeElement;
    document.body.classList.add("an-modal-open");
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    refreshIcons(dialog);
  }

  function closeActiveModal({ restoreFocus = true } = {}) {
    if (!state.activeModal) return;
    const closingName = state.activeModal;
    const { backdrop } = getModalElements(closingName);
    if (backdrop) {
      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
    }

    if (closingName === "details") {
      state.selectedActivityKey = null;
    } else if (closingName === "suspend") {
      clearSuspensionValidation();
    }

    const triggerToRestore = state.lastTriggerEl;
    state.activeModal = null;
    state.lastTriggerEl = null;
    document.body.classList.remove("an-modal-open");

    if (restoreFocus && triggerToRestore && typeof triggerToRestore.focus === "function") {
      triggerToRestore.focus();
    }
  }

  function openDetailsModal(activityKey, triggerEl) {
    const activitySource = window.RGAdminUserActivitySource;
    if (!activitySource || typeof activitySource.getByKey !== "function") return;
    const item = activitySource.getByKey(state.userId, activityKey);
    if (!item) return;

    state.selectedActivityKey = item._key;

    $("aua-dm-activity").replaceChildren(activityBadge(item.type, item.activity));
    $("aua-dm-description").textContent = item.description;
    $("aua-dm-date").textContent = formatDateTimeText(item.createdAt);

    const reasonWrap = $("aua-dm-reason-wrap");
    const reasonEl = $("aua-dm-reason");
    if (item.type === "account_suspended") {
      reasonEl.textContent = item.suspensionReason || "No reason provided.";
      reasonWrap.hidden = false;
    } else {
      reasonEl.textContent = "";
      reasonWrap.hidden = true;
    }

    openModal("details", triggerEl);
    window.setTimeout(() => {
      const dialog = $("aua-details-modal");
      if (dialog) dialog.focus();
    }, 30);
  }

  function clearSuspensionValidation() {
    const input = $("aua-suspension-reason");
    const errorEl = $("aua-suspension-error");
    if (input) input.setAttribute("aria-invalid", "false");
    if (errorEl) {
      errorEl.textContent = "";
      errorEl.hidden = true;
    }
  }

  function showSuspensionValidation(message) {
    const input = $("aua-suspension-reason");
    const errorEl = $("aua-suspension-error");
    if (input) {
      input.setAttribute("aria-invalid", "true");
      input.focus();
    }
    if (errorEl) {
      errorEl.textContent = message;
      errorEl.hidden = false;
    }
  }

  function openSuspendModal(triggerEl) {
    const input = $("aua-suspension-reason");
    if (input) input.value = "";
    clearSuspensionValidation();
    openModal("suspend", triggerEl);
    window.setTimeout(() => {
      if (input) input.focus();
    }, 30);
  }

  function openReactivateModal(triggerEl) {
    openModal("reactivate", triggerEl);
    window.setTimeout(() => {
      const confirmBtn = $("aua-reactivate-confirm");
      if (confirmBtn) confirmBtn.focus();
    }, 30);
  }

  function notifySuccess(message, title) {
    if (window.RGNotifications && typeof window.RGNotifications.success === "function") {
      window.RGNotifications.success(message, title);
    }
  }

  function handleSuspendSubmit(event) {
    event.preventDefault();
    const input = $("aua-suspension-reason");
    const rawValue = input ? input.value : "";
    const reason = rawValue.trim();

    if (!reason) {
      showSuspensionValidation("Please enter a suspension reason.");
      return;
    }

    const usersSource = window.RGAdminUsersSource;
    const activitySource = window.RGAdminUserActivitySource;
    if (!usersSource || !activitySource || !state.userId) return;

    const updated = usersSource.setAccountStatus(state.userId, "suspended", reason);
    if (!updated) return;

    activitySource.addActivity({
      userId: state.userId,
      type: "account_suspended",
      createdAt: new Date().toISOString(),
      suspensionReason: reason,
    });

    if (input) input.value = "";
    clearSuspensionValidation();
    closeActiveModal({ restoreFocus: false });

    state.page = 1;
    renderAccountManagement();
    renderLogs();

    const reactivateBtn = $("aua-reactivate-btn");
    if (reactivateBtn && !reactivateBtn.hidden) reactivateBtn.focus();

    notifySuccess("Customer account suspended successfully.", "Account Suspended");
  }

  function handleReactivateConfirm() {
    const usersSource = window.RGAdminUsersSource;
    const activitySource = window.RGAdminUserActivitySource;
    if (!usersSource || !activitySource || !state.userId) return;

    const updated = usersSource.setAccountStatus(state.userId, "active");
    if (!updated) return;

    activitySource.addActivity({
      userId: state.userId,
      type: "account_reactivated",
      createdAt: new Date().toISOString(),
    });

    closeActiveModal({ restoreFocus: false });

    state.page = 1;
    renderAccountManagement();
    renderLogs();

    const suspendBtn = $("aua-suspend-btn");
    if (suspendBtn && !suspendBtn.hidden) suspendBtn.focus();

    notifySuccess("Customer account reactivated successfully.", "Account Reactivated");
  }

  function bindEvents() {
    const searchInput = $("aua-search");
    const clearSearchBtn = $("aua-search-clear");
    const typeSelect = $("aua-type-filter");
    const emptyAction = $("aua-empty-action");
    const pagesWrap = $("aua-pages");
    const suspendBtn = $("aua-suspend-btn");
    const reactivateBtn = $("aua-reactivate-btn");
    const suspendForm = $("aua-suspend-form");
    const reasonInput = $("aua-suspension-reason");
    const reactivateConfirm = $("aua-reactivate-confirm");

    if (searchInput) {
      searchInput.addEventListener("input", () => {
        state.search = searchInput.value;
        state.page = 1;
        renderLogs();
      });
    }

    if (clearSearchBtn && searchInput) {
      clearSearchBtn.addEventListener("click", () => {
        searchInput.value = "";
        state.search = "";
        state.page = 1;
        renderLogs();
        searchInput.focus();
      });
    }

    if (typeSelect) {
      typeSelect.addEventListener("change", () => {
        state.type = typeSelect.value || "all";
        state.page = 1;
        renderLogs();
      });
    }

    if (emptyAction) {
      emptyAction.addEventListener("click", () => {
        const action = emptyAction.dataset.emptyAction;
        if (action === "clear-search") {
          if (searchInput) searchInput.value = "";
          state.search = "";
          state.page = 1;
          renderLogs();
          if (searchInput) searchInput.focus();
        } else if (action === "view-all") {
          if (typeSelect) typeSelect.value = "all";
          state.type = "all";
          state.page = 1;
          renderLogs();
          if (typeSelect) typeSelect.focus();
        }
      });
    }

    if (pagesWrap) {
      pagesWrap.addEventListener("click", (event) => {
        const btn = event.target.closest("button[data-page]");
        if (!btn || btn.disabled) return;
        state.page = Number(btn.dataset.page) || 1;
        renderLogs();
        const tableWrap = $("aua-table-wrap");
        if (tableWrap) tableWrap.scrollTop = 0;
      });
    }

    if (suspendBtn) {
      suspendBtn.addEventListener("click", () => openSuspendModal(suspendBtn));
    }
    if (reactivateBtn) {
      reactivateBtn.addEventListener("click", () => openReactivateModal(reactivateBtn));
    }
    if (suspendForm) {
      suspendForm.addEventListener("submit", handleSuspendSubmit);
    }
    if (reasonInput) {
      reasonInput.addEventListener("input", () => {
        if (reasonInput.getAttribute("aria-invalid") === "true" && reasonInput.value.trim()) {
          clearSuspensionValidation();
        }
      });
    }
    if (reactivateConfirm) {
      reactivateConfirm.addEventListener("click", handleReactivateConfirm);
    }

    document.querySelectorAll("[data-aua-close-modal]").forEach((btn) => {
      btn.addEventListener("click", () => closeActiveModal());
    });

    ["aua-details-backdrop", "aua-suspend-backdrop", "aua-reactivate-backdrop"].forEach((id) => {
      const backdrop = $(id);
      if (backdrop) {
        backdrop.addEventListener("click", (event) => {
          if (event.target === backdrop) closeActiveModal();
        });
      }
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && state.activeModal) {
        closeActiveModal();
      }
    });
  }

  function resetForUser(userId) {
    closeActiveModal({ restoreFocus: false });
    state.userId = userId;
    state.type = "all";
    state.search = "";
    state.page = 1;
    state.selectedActivityKey = null;

    const searchInput = $("aua-search");
    const typeSelect = $("aua-type-filter");
    const reasonInput = $("aua-suspension-reason");
    if (searchInput) searchInput.value = "";
    if (typeSelect) typeSelect.value = "all";
    if (reasonInput) reasonInput.value = "";
    clearSuspensionValidation();

    renderLogs();
    renderAccountManagement();
  }

  function init() {
    if (!$("au-activity")) return;

    const params = new URLSearchParams(location.search);
    const userId = params.get("id");
    const usersSource = window.RGAdminUsersSource;
    const activitySource = window.RGAdminUserActivitySource;
    if (!userId || !usersSource || !usersSource.get(userId)) {
      return;
    }

    bindEvents();
    resetForUser(userId);

    if (typeof usersSource.subscribe === "function") {
      state.unsubscribeUsers = usersSource.subscribe((changedUserId) => {
        if (!changedUserId || changedUserId === state.userId) {
          renderAccountManagement();
        }
      });
    }
    if (activitySource && typeof activitySource.subscribe === "function") {
      state.unsubscribeActivity = activitySource.subscribe((changedUserId) => {
        if (!changedUserId || changedUserId === state.userId) {
          renderLogs();
        }
      });
    }
  }

  document.addEventListener("DOMContentLoaded", init);
})();
