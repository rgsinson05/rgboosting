/**
 * RG Boosting — Global Admin Header Notification Bell & Preview Dropdown
 *
 * Uses the shared notification store (window.RGAdminNotificationsStore) and
 * reusable Details Modal (window.RGAdminNotificationDetails). Never creates
 * duplicate notification state, separate unread counts, or independent polling.
 *
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  const PREVIEW_LIMIT = 5;
  const TIMESTAMP_REFRESH_MS = 60000;

  let isOpen = false;
  let timestampTimer = null;
  let unsubscribeStore = null;

  function $(id) {
    return document.getElementById(id);
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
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

  function getStore() {
    return window.RGAdminNotificationsStore || null;
  }

  function getDetails() {
    return window.RGAdminNotificationDetails || null;
  }

  function formatRelative(isoString) {
    const details = getDetails();
    if (details && typeof details.formatRelativeTime === "function") {
      return details.formatRelativeTime(isoString);
    }
    return isoString || "—";
  }

  function formatFull(isoString) {
    const details = getDetails();
    if (details && typeof details.formatFullDateTime === "function") {
      return details.formatFullDateTime(isoString);
    }
    return isoString || "—";
  }

  function buildPriorityBadge(priority) {
    const details = getDetails();
    if (details && typeof details.createPriorityBadge === "function") {
      return details.createPriorityBadge(priority);
    }
    const labels = { critical: "Critical", warning: "Warning", info: "Info" };
    const safeKey = labels[priority] ? priority : "info";
    const badge = el("span", `an-priority-badge is-${safeKey}`);
    badge.append(el("span", "an-priority-dot"), document.createTextNode(labels[safeKey]));
    return badge;
  }

  function updateBellAria(unreadCount) {
    const bellBtn = $("adm-notif-bell-btn");
    if (!bellBtn) return;
    const label =
      unreadCount > 0
        ? `Notifications, ${unreadCount} unread`
        : "Notifications";
    bellBtn.setAttribute("aria-label", label);
    bellBtn.setAttribute("title", label);
  }

  function updateDropdownUnread(unreadCount) {
    const pill = $("adm-notif-dropdown-unread");
    if (!pill) return;
    pill.hidden = unreadCount === 0;
    pill.textContent =
      unreadCount > 99 ? "99+ unread" : `${unreadCount} unread`;
  }

  function createPreviewItem(notification) {
    const isUnread = notification.status === "unread";
    const li = el("li", `adm-notif-item ${isUnread ? "is-unread" : "is-read"}`);
    li.dataset.notificationId = notification.id;

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "adm-notif-item-btn";
    btn.setAttribute(
      "aria-label",
      `${isUnread ? "Unread " : ""}${notification.priority} notification: ${notification.title}${
        notification.providerName ? ` from ${notification.providerName}` : ""
      }. Open details.`
    );

    const top = el("span", "adm-notif-item-top");
    const badges = el("span", "adm-notif-item-badges");
    if (isUnread) {
      const dot = el("span", "an-unread-dot");
      dot.setAttribute("aria-hidden", "true");
      badges.append(dot);
    }
    badges.append(buildPriorityBadge(notification.priority));

    const timeEl = el("time", "adm-notif-item-time", formatRelative(notification.createdAt));
    timeEl.setAttribute("datetime", notification.createdAt || "");
    timeEl.setAttribute("title", formatFull(notification.createdAt));
    top.append(badges, timeEl);

    const titleEl = el("span", "adm-notif-item-title", notification.title);
    btn.append(top, titleEl);

    if (notification.providerName) {
      const providerEl = el("span", "adm-notif-item-provider", notification.providerName);
      btn.append(providerEl);
    }

    if (notification.description) {
      const descEl = el("span", "adm-notif-item-desc", notification.description);
      btn.append(descEl);
    }

    btn.addEventListener("click", () => {
      const details = getDetails();
      const bellBtn = $("adm-notif-bell-btn");
      closeDropdown(false);
      if (details && typeof details.open === "function") {
        // Opens existing Details Modal and marks unread notification as read via shared store.
        details.open(notification.id, bellBtn);
      }
    });

    li.append(btn);
    return li;
  }

  function renderPreview() {
    const store = getStore();
    if (!store) return;

    const unreadCount = store.getUnreadCount();
    updateBellAria(unreadCount);
    updateDropdownUnread(unreadCount);

    const listEl = $("adm-notif-dropdown-list");
    const emptyEl = $("adm-notif-dropdown-empty");
    if (!listEl || !emptyEl) return;

    const latest = store.getLatest(PREVIEW_LIMIT);

    if (latest.length === 0) {
      listEl.textContent = "";
      listEl.hidden = true;
      emptyEl.hidden = false;
      refreshIcons(emptyEl);
      return;
    }

    emptyEl.hidden = true;
    listEl.hidden = false;
    listEl.textContent = "";

    const frag = document.createDocumentFragment();
    latest.forEach((item) => frag.append(createPreviewItem(item)));
    listEl.append(frag);
  }

  function stopTimestampRefresh() {
    if (timestampTimer !== null) {
      window.clearInterval(timestampTimer);
      timestampTimer = null;
    }
  }

  function startTimestampRefresh() {
    stopTimestampRefresh();
    timestampTimer = window.setInterval(() => {
      if (!isOpen) {
        stopTimestampRefresh();
        return;
      }
      const listEl = $("adm-notif-dropdown-list");
      if (!listEl) return;
      listEl.querySelectorAll(".adm-notif-item-time").forEach((timeEl) => {
        const iso = timeEl.getAttribute("datetime");
        if (iso) {
          timeEl.textContent = formatRelative(iso);
        }
      });
    }, TIMESTAMP_REFRESH_MS);
  }

  function openDropdown() {
    const bellBtn = $("adm-notif-bell-btn");
    const dropdown = $("adm-notif-dropdown");
    if (!bellBtn || !dropdown) return;

    // Close the Overview date range menu if it is open to avoid overlapping popovers.
    const dateMenu = $("adm-date-menu");
    const dateTrigger = $("adm-date-trigger");
    if (dateMenu && !dateMenu.hidden) {
      dateMenu.hidden = true;
      if (dateTrigger) dateTrigger.setAttribute("aria-expanded", "false");
    }

    renderPreview();
    dropdown.hidden = false;
    bellBtn.setAttribute("aria-expanded", "true");
    isOpen = true;
    startTimestampRefresh();
  }

  function closeDropdown(restoreFocus = false) {
    const bellBtn = $("adm-notif-bell-btn");
    const dropdown = $("adm-notif-dropdown");
    if (!bellBtn || !dropdown || !isOpen) return;

    dropdown.hidden = true;
    bellBtn.setAttribute("aria-expanded", "false");
    isOpen = false;
    stopTimestampRefresh();

    if (restoreFocus) {
      bellBtn.focus();
    }
  }

  function bindEvents() {
    const wrap = $("adm-notif-bell-wrap");
    const bellBtn = $("adm-notif-bell-btn");
    const dropdown = $("adm-notif-dropdown");
    const viewAllLink = $("adm-notif-view-all");
    const menuToggle = $("adm-menu-toggle");

    if (!wrap || !bellBtn || !dropdown) return;

    const onBellClick = (event) => {
      event.stopPropagation();
      if (isOpen) {
        closeDropdown(false);
      } else {
        openDropdown();
      }
    };

    const onDocClick = (event) => {
      if (isOpen && !wrap.contains(event.target)) {
        closeDropdown(false);
      }
    };

    const onKeyDown = (event) => {
      if (event.key !== "Escape" || !isOpen) return;
      const details = getDetails();
      if (details && typeof details.isOpen === "function" && details.isOpen()) {
        return;
      }
      closeDropdown(true);
    };

    const onViewAllClick = () => {
      closeDropdown(false);
    };

    const onDrawerToggle = () => {
      if (isOpen) closeDropdown(false);
    };

    bellBtn.addEventListener("click", onBellClick);
    document.addEventListener("click", onDocClick);
    document.addEventListener("keydown", onKeyDown);
    if (viewAllLink) viewAllLink.addEventListener("click", onViewAllClick);
    if (menuToggle) menuToggle.addEventListener("click", onDrawerToggle);

    window.addEventListener("pagehide", () => {
      stopTimestampRefresh();
      if (typeof unsubscribeStore === "function") {
        unsubscribeStore();
        unsubscribeStore = null;
      }
      document.removeEventListener("click", onDocClick);
      document.removeEventListener("keydown", onKeyDown);
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    const store = getStore();
    if (!store) return;

    // Ensure shared store is bootstrapped if a page provided seed data.
    if (!store.getState().initialized && window.RG_ADMIN_NOTIFICATIONS_DATA) {
      store.init(window.RG_ADMIN_NOTIFICATIONS_DATA);
    } else {
      store.syncGlobalUnreadBadges();
    }

    bindEvents();

    // Update badge aria-label and dropdown immediately whenever shared state changes.
    unsubscribeStore = store.subscribe(() => {
      const unread = store.getUnreadCount();
      updateBellAria(unread);
      updateDropdownUnread(unread);
      if (isOpen) {
        renderPreview();
      }
    });

    // Initial sync for bell accessible label & dropdown state.
    updateBellAria(store.getUnreadCount());
    updateDropdownUnread(store.getUnreadCount());

    // Start single shared polling loop only when a backend dataLoader is configured.
    if (typeof store.startPolling === "function") {
      store.startPolling();
    }
  });
})();
