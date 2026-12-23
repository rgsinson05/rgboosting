/**
 * RG Boosting — Reusable Admin Notification Details Modal
 *
 * Renders category-specific event details for all five notification types:
 *   - price_change     (immutable historical snapshot + separate latest price)
 *   - connection       (incident / recovery + optional error info)
 *   - availability     (grouped affected services + separate recovery records)
 *   - import_activity  (single completed import summary counts)
 *   - order_sync       (affected Order IDs + optional error/recovery details)
 *
 * Compatible with both /admin/notifications.php and a future topbar bell.
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 */

(() => {
  "use strict";

  let activeNotificationId = null;
  let lastTriggerEl = null;
  let isModalOpen = false;
  let initialized = false;

  const MODAL_ID = "an-details-modal";
  const BACKDROP_ID = "an-details-backdrop";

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

  function getStore() {
    return window.RGAdminNotificationsStore || null;
  }

  function getTimezone(fallback = "Asia/Manila") {
    const store = getStore();
    if (store) {
      const st = store.getState();
      if (st && st.timezone) return st.timezone;
    }
    return fallback;
  }

  function formatCurrency(value, currency = "PHP") {
    const num = Number(value);
    if (!Number.isFinite(num)) return "—";
    if (currency === "PHP") {
      return `₱${num.toLocaleString("en-PH", {
        minimumFractionDigits: num % 1 === 0 ? 0 : 2,
        maximumFractionDigits: 2,
      })}`;
    }
    return `${currency} ${num.toLocaleString("en-US", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })}`;
  }

  function formatPriceDiff(prevPrice, nextPrice, currency = "PHP") {
    const prev = Number(prevPrice);
    const next = Number(nextPrice);
    if (!Number.isFinite(prev) || !Number.isFinite(next)) {
      return { text: "—", tone: "neutral" };
    }
    const diff = next - prev;
    if (Math.abs(diff) < 0.0001) {
      return { text: "No change", tone: "neutral" };
    }
    const sign = diff > 0 ? "+" : "−";
    const absText = formatCurrency(Math.abs(diff), currency);
    const pct = prev > 0 ? ` (${sign}${((Math.abs(diff) / prev) * 100).toFixed(1)}%)` : "";
    return {
      text: `${sign}${absText}${pct}`,
      tone: diff > 0 ? "up" : "down",
    };
  }

  function formatRelativeTime(isoString) {
    if (!isoString) return "—";
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return String(isoString);

    const diffMs = Date.now() - date.getTime();
    const diffSec = Math.floor(diffMs / 1000);
    if (diffSec < 45) return "Just now";

    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) {
      return `${diffMin} minute${diffMin === 1 ? "" : "s"} ago`;
    }

    const diffHours = Math.floor(diffMin / 60);
    if (diffHours < 24) {
      return `${diffHours} hour${diffHours === 1 ? "" : "s"} ago`;
    }

    const tz = getTimezone();
    try {
      const nowDay = new Intl.DateTimeFormat("en-CA", {
        timeZone: tz,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
      }).format(new Date());
      const itemDay = new Intl.DateTimeFormat("en-CA", {
        timeZone: tz,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
      }).format(date);

      const yesterdayDate = new Date(Date.now() - 86400000);
      const yesterdayDay = new Intl.DateTimeFormat("en-CA", {
        timeZone: tz,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
      }).format(yesterdayDate);

      if (itemDay === yesterdayDay && nowDay !== itemDay) {
        return "Yesterday";
      }
    } catch {
      // Fallback below
    }

    const diffDays = Math.floor(diffHours / 24);
    if (diffDays === 1) return "Yesterday";
    if (diffDays < 7) {
      return `${diffDays} day${diffDays === 1 ? "" : "s"} ago`;
    }

    try {
      return new Intl.DateTimeFormat("en-US", {
        timeZone: tz,
        month: "short",
        day: "numeric",
        year: "numeric",
      }).format(date);
    } catch {
      return date.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
      });
    }
  }

  function formatFullDateTime(isoString) {
    if (!isoString) return "—";
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return String(isoString);
    const tz = getTimezone();
    try {
      return new Intl.DateTimeFormat("en-US", {
        timeZone: tz,
        month: "short",
        day: "numeric",
        year: "numeric",
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
        timeZoneName: "short",
      }).format(date);
    } catch {
      return date.toLocaleString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
      });
    }
  }

  function createPriorityBadge(priority) {
    const labels = { critical: "Critical", warning: "Warning", info: "Info" };
    const safeKey = labels[priority] ? priority : "info";
    const badge = el("span", `an-priority-badge is-${safeKey}`);
    badge.append(el("span", "an-priority-dot"), document.createTextNode(labels[safeKey]));
    return badge;
  }

  function createCategoryBadge(category) {
    const store = getStore();
    const meta = (store && store.CATEGORY_META && store.CATEGORY_META[category]) || {
      key: category,
      label: "System",
      icon: "bell",
    };
    const badge = el("span", "an-category-badge");
    badge.append(lucideIcon(meta.icon), document.createTextNode(meta.label));
    return badge;
  }

  function createNoteBanner(text, iconName = "info", tone = "info") {
    const box = el("div", `an-detail-note is-${tone}`);
    box.append(lucideIcon(iconName), el("p", "", text));
    return box;
  }

  function createErrorBlock(errorText) {
    const block = el("div", "an-detail-error-box");
    const head = el("div", "an-detail-error-head");
    head.append(lucideIcon("terminal"), el("span", "", "Reported Error Details"));
    const body = el("pre", "an-detail-error-code", errorText);
    block.append(head, body);
    return block;
  }

  function createRecoveryBlock(text) {
    const block = el("div", "an-detail-recovery-box");
    const head = el("div", "an-detail-recovery-head");
    head.append(lucideIcon("check-circle-2"), el("span", "", "Recovery Details"));
    block.append(head, el("p", "", text));
    return block;
  }

  function createKvGrid(pairs) {
    const grid = el("dl", "an-kv-grid");
    pairs.forEach(([label, value, isMono]) => {
      const item = el("div", "an-kv-item");
      item.append(el("dt", "an-kv-label", label));
      item.append(el("dd", isMono ? "an-kv-value an-mono" : "an-kv-value", value));
      grid.append(item);
    });
    return grid;
  }

  function createSection(title, iconName, contentEl, badgeText) {
    const section = el("section", "an-detail-section");
    const head = el("div", "an-detail-section-head");
    const titleWrap = el("h3", "an-detail-section-title");
    titleWrap.append(lucideIcon(iconName), el("span", "", title));
    head.append(titleWrap);
    if (badgeText) {
      head.append(el("span", "an-detail-section-pill", badgeText));
    }
    section.append(head, contentEl);
    return section;
  }

  /* ------------------------------------------------------------------------
     CATEGORY-SPECIFIC DETAIL RENDERERS
     ------------------------------------------------------------------------ */

  function renderPriceChangeSection(notification) {
    const details = notification.details || {};
    const currency = details.currency || "PHP";
    const unitLabel = details.unitLabel ? ` (${details.unitLabel})` : "";
    const services = Array.isArray(details.services) ? details.services : [];

    const hasLatestColumn = services.some(
      (svc) => svc && svc.latestCurrentPrice !== undefined && svc.latestCurrentPrice !== null
    );

    const wrap = el("div", "an-detail-stack");
    wrap.append(
      createKvGrid([
        ["Provider", notification.providerName, false],
        ["Affected Services", String(services.length), true],
        ["Price Snapshot Basis", `Historical provider cost${unitLabel}`, false],
      ])
    );

    if (services.length > 0) {
      const tableWrap = el("div", "an-price-table-wrap");
      const table = el("table", "an-detail-table");

      const thead = document.createElement("thead");
      const headRow = document.createElement("tr");
      ["Service", "Previous Price", "New Price", "Difference"].forEach((col, idx) => {
        const th = el("th", idx > 0 ? "is-num" : "", col);
        th.setAttribute("scope", "col");
        headRow.append(th);
      });
      if (hasLatestColumn) {
        const thLatest = el("th", "is-num", "Latest Current Provider Price");
        thLatest.setAttribute("scope", "col");
        headRow.append(thLatest);
      }
      thead.append(headRow);
      table.append(thead);

      const tbody = document.createElement("tbody");
      services.forEach((svc) => {
        const tr = document.createElement("tr");

        const tdService = document.createElement("td");
        tdService.append(el("span", "an-svc-name", svc.name || "Unnamed Service"));
        if (svc.providerServiceId) {
          tdService.append(el("span", "an-svc-id an-mono", `ID: ${svc.providerServiceId}`));
        }
        tr.append(tdService);

        const tdPrev = el("td", "is-num an-mono an-price-old", formatCurrency(svc.previousPrice, currency));
        const tdNew = el("td", "is-num an-mono an-price-new", formatCurrency(svc.newPrice, currency));

        const diff = formatPriceDiff(svc.previousPrice, svc.newPrice, currency);
        const tdDiff = document.createElement("td");
        tdDiff.className = "is-num";
        tdDiff.append(el("span", `an-diff-pill is-${diff.tone}`, diff.text));

        tr.append(tdPrev, tdNew, tdDiff);

        if (hasLatestColumn) {
          const tdLatest = document.createElement("td");
          tdLatest.className = "is-num";
          if (svc.latestCurrentPrice !== undefined && svc.latestCurrentPrice !== null) {
            const shifted = Math.abs(Number(svc.latestCurrentPrice) - Number(svc.newPrice)) >= 0.0001;
            const latestVal = el(
              "span",
              "an-mono an-price-latest",
              formatCurrency(svc.latestCurrentPrice, currency)
            );
            tdLatest.append(latestVal);
            if (shifted) {
              tdLatest.append(el("span", "an-price-shifted-note", "Updated later"));
            }
          } else {
            tdLatest.append(el("span", "an-muted", "—"));
          }
          tr.append(tdLatest);
        }

        tbody.append(tr);
      });
      table.append(tbody);
      tableWrap.append(table);
      wrap.append(tableWrap);
    }

    wrap.append(
      createNoteBanner(
        "Historical snapshot preserved: Previous and New prices reflect the provider cost recorded at the time of this notification. Latest Current Provider Price is displayed separately when available. RGBoosting selling prices and historical customer order prices are never automatically changed.",
        "shield-check",
        "info"
      )
    );

    return createSection(
      "Service Price Changes",
      "trending-up",
      wrap,
      `${services.length} service${services.length === 1 ? "" : "s"}`
    );
  }

  function renderConnectionSection(notification) {
    const details = notification.details || {};
    const eventType = details.eventType === "recovery" ? "recovery" : "incident";
    const eventLabel =
      details.eventLabel || (eventType === "recovery" ? "Connection Restored" : "Connection Incident");
    const eventTs = details.eventTimestamp || notification.createdAt;

    const wrap = el("div", "an-detail-stack");
    wrap.append(
      createKvGrid([
        ["Provider", notification.providerName, false],
        ["Event Type", eventLabel, false],
        ["Event Timestamp", formatFullDateTime(eventTs), false],
      ])
    );

    if (typeof details.errorInfo === "string" && details.errorInfo.trim() !== "") {
      wrap.append(createErrorBlock(details.errorInfo.trim()));
    }

    if (typeof details.recoveryNote === "string" && details.recoveryNote.trim() !== "") {
      wrap.append(createRecoveryBlock(details.recoveryNote.trim()));
    }

    if (eventType === "incident") {
      wrap.append(
        createNoteBanner(
          "A provider API connection incident does not mean customer orders have failed. Incident and recovery events are always recorded as separate notifications.",
          "info",
          "warning"
        )
      );
    } else {
      wrap.append(
        createNoteBanner(
          "This recovery notification is stored separately from the original incident record so full operational history remains auditable.",
          "check-circle-2",
          "info"
        )
      );
    }

    return createSection("Connection Event Details", "server", wrap, eventLabel);
  }

  function renderAvailabilitySection(notification) {
    const details = notification.details || {};
    const isRecovered = details.eventType === "recovered";
    const eventLabel =
      details.eventLabel || (isRecovered ? "Availability Restored" : "Services Unavailable");
    const services = Array.isArray(details.services) ? details.services : [];
    const eventTs = details.eventTimestamp || notification.createdAt;

    const wrap = el("div", "an-detail-stack");
    wrap.append(
      createKvGrid([
        ["Provider", notification.providerName, false],
        ["Event Type", eventLabel, false],
        ["Affected Services", String(services.length), true],
        ["Event Timestamp", formatFullDateTime(eventTs), false],
      ])
    );

    if (services.length > 0) {
      const list = el("ul", "an-affected-list");
      list.setAttribute("role", "list");
      services.forEach((svc) => {
        const li = el("li", "an-affected-item");
        const nameWrap = el("div", "an-affected-item-main");
        nameWrap.append(
          lucideIcon(isRecovered ? "check-circle-2" : "alert-circle", isRecovered ? "is-ok" : "is-warn"),
          el("span", "an-affected-name", svc.name || "Unnamed Service")
        );
        li.append(nameWrap);
        if (svc.providerServiceId) {
          li.append(el("span", "an-id-chip an-mono", svc.providerServiceId));
        }
        list.append(li);
      });
      wrap.append(list);
    }

    wrap.append(
      createNoteBanner(
        "Provider service availability is separate from RGBoosting's administrator Active/Inactive setting. API connection failures are never shown as confirmed service unavailability.",
        "layers",
        isRecovered ? "info" : "warning"
      )
    );

    return createSection(
      "Service Availability Details",
      "layers",
      wrap,
      `${services.length} service${services.length === 1 ? "" : "s"}`
    );
  }

  function renderImportActivitySection(notification) {
    const details = notification.details || {};
    const importedAt = details.importedAt || notification.createdAt;
    const importedCount = Math.max(0, Number(details.importedCount) || 0);
    const skippedCount = Math.max(0, Number(details.skippedCount) || 0);
    const failedCount = Math.max(0, Number(details.failedCount) || 0);

    const wrap = el("div", "an-detail-stack");
    wrap.append(
      createKvGrid([
        ["Provider", notification.providerName, false],
        ["Import Date & Time", formatFullDateTime(importedAt), false],
      ])
    );

    const statsGrid = el("div", "an-import-stats");
    const cards = [
      ["Successfully Imported", importedCount, "success"],
      ["Duplicates Skipped", skippedCount, "neutral"],
      ["Failed", failedCount, failedCount > 0 ? "danger" : "neutral"],
    ];
    cards.forEach(([label, count, tone]) => {
      const card = el("div", `an-import-stat is-${tone}`);
      card.append(el("span", "an-import-stat-value an-mono", count.toLocaleString("en-US")));
      card.append(el("span", "an-import-stat-label", label));
      statsGrid.append(card);
    });
    wrap.append(statsGrid);

    const tableWrap = el("div", "an-price-table-wrap");
    const table = el("table", "an-detail-table");
    const thead = document.createElement("thead");
    const hRow = document.createElement("tr");
    const th1 = el("th", "", "Import Result");
    th1.setAttribute("scope", "col");
    const th2 = el("th", "is-num", "Count");
    th2.setAttribute("scope", "col");
    hRow.append(th1, th2);
    thead.append(hRow);
    table.append(thead);

    const tbody = document.createElement("tbody");
    cards.forEach(([label, count, tone]) => {
      const tr = document.createElement("tr");
      tr.append(el("td", "", label));
      tr.append(el("td", `is-num an-mono an-import-count-${tone}`, count.toLocaleString("en-US")));
      tbody.append(tr);
    });
    table.append(tbody);
    tableWrap.append(table);
    wrap.append(tableWrap);

    if (typeof details.summaryNote === "string" && details.summaryNote.trim() !== "") {
      wrap.append(createNoteBanner(details.summaryNote.trim(), "database", failedCount > 0 ? "warning" : "info"));
    }

    return createSection("Import Operation Summary", "database", wrap, "Single Operation");
  }

  function renderOrderSyncSection(notification) {
    const details = notification.details || {};
    const isRecovery = details.eventType === "recovery";
    const eventLabel =
      details.eventLabel || (isRecovery ? "Sync Recovered" : "Sync Issue");
    const orderIds = Array.isArray(details.orderIds) ? details.orderIds : [];
    const eventTs = details.eventTimestamp || notification.createdAt;

    const wrap = el("div", "an-detail-stack");
    wrap.append(
      createKvGrid([
        ["Provider", notification.providerName, false],
        ["Sync Event Type", eventLabel, false],
        ["Affected Orders", String(orderIds.length), true],
        ["Event Timestamp", formatFullDateTime(eventTs), false],
      ])
    );

    if (orderIds.length > 0) {
      const orderBlock = el("div", "an-orders-block");
      orderBlock.append(el("span", "an-orders-block-label", "Affected Order IDs"));
      const chips = el("div", "an-order-chips");
      orderIds.forEach((orderId) => {
        chips.append(el("span", "order-id-badge", String(orderId)));
      });
      orderBlock.append(chips);
      wrap.append(orderBlock);
    }

    if (typeof details.errorInfo === "string" && details.errorInfo.trim() !== "") {
      wrap.append(createErrorBlock(details.errorInfo.trim()));
    }

    if (typeof details.recoveryDetails === "string" && details.recoveryDetails.trim() !== "") {
      wrap.append(createRecoveryBlock(details.recoveryDetails.trim()));
    }

    wrap.append(
      createNoteBanner(
        isRecovery
          ? "Recovery events are recorded separately from prior sync incidents. Customer order statuses reflect verified provider responses."
          : "Synchronization issues never automatically mark orders as Failed. Existing order statuses remain at their last known reliable values, and fulfillment delays are not automatically synchronization failures.",
        isRecovery ? "check-circle-2" : "shield-alert",
        isRecovery ? "info" : "warning"
      )
    );

    return createSection(
      "Order Synchronization Details",
      "refresh-cw",
      wrap,
      `${orderIds.length} order${orderIds.length === 1 ? "" : "s"}`
    );
  }

  function renderCategoryDetails(notification) {
    switch (notification.category) {
      case "price_change":
        return renderPriceChangeSection(notification);
      case "connection":
        return renderConnectionSection(notification);
      case "availability":
        return renderAvailabilitySection(notification);
      case "import_activity":
        return renderImportActivitySection(notification);
      case "order_sync":
        return renderOrderSyncSection(notification);
      default:
        return null;
    }
  }

  function populateFooterActions(notification, footerSlot) {
    footerSlot.textContent = "";

    // Only show navigation links to actual, existing routes in this codebase.
    // Individual per-order detail routes do not exist yet, so we do NOT render fake "View Order" links.
    if (notification.category === "order_sync") {
      const ordersLink = el("a", "btn btn-glass an-btn-sm");
      ordersLink.href = "/admin/orders.php";
      ordersLink.append(lucideIcon("shopping-bag"), el("span", "", "Open Orders Page"));
      footerSlot.append(ordersLink);

      const historyLink = el("a", "btn btn-glass an-btn-sm");
      historyLink.href = "/admin/orders.php?view=sync-history";
      historyLink.append(lucideIcon("history"), el("span", "", "View Sync History"));
      footerSlot.append(historyLink);
    }
  }

  /* ------------------------------------------------------------------------
     MODAL LIFECYCLE
     ------------------------------------------------------------------------ */

  function bindOnce() {
    if (initialized) return;
    const backdrop = $(BACKDROP_ID);
    if (!backdrop) return;
    initialized = true;

    backdrop.addEventListener("click", (event) => {
      if (event.target === backdrop) {
        close();
      }
    });

    backdrop.querySelectorAll("[data-an-close-details]").forEach((btn) => {
      btn.addEventListener("click", () => close());
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && isModalOpen) {
        close();
      }
    });
  }

  function open(notificationOrId, triggerEl = null) {
    bindOnce();
    const backdrop = $(BACKDROP_ID);
    const modal = $(MODAL_ID);
    const store = getStore();
    if (!backdrop || !modal) return;

    const notification =
      typeof notificationOrId === "string"
        ? store && store.getById(notificationOrId)
        : notificationOrId;

    if (!notification) return;

    // Automatic Read behavior: only update when currently Unread.
    let markedJustNow = false;
    if (notification.status === "unread" && store) {
      const result = store.markAsRead(notification.id);
      markedJustNow = Boolean(result && result.changed);
    }

    activeNotificationId = notification.id;
    lastTriggerEl = triggerEl || document.activeElement;

    const titleEl = $("an-dm-heading");
    const badgesEl = $("an-dm-badges");
    const descEl = $("an-dm-description");
    const providerEl = $("an-dm-provider");
    const receivedEl = $("an-dm-received");
    const categorySlot = $("an-dm-category-slot");
    const footerActionsSlot = $("an-dm-footer-actions");
    const readNoticeEl = $("an-dm-read-notice");

    if (titleEl) titleEl.textContent = notification.title;
    if (descEl) descEl.textContent = notification.description;
    if (providerEl) providerEl.textContent = notification.providerName;
    if (receivedEl) {
      receivedEl.textContent = `${formatFullDateTime(notification.createdAt)} (${formatRelativeTime(notification.createdAt)})`;
    }

    if (badgesEl) {
      badgesEl.textContent = "";
      badgesEl.append(
        createPriorityBadge(notification.priority),
        createCategoryBadge(notification.category)
      );
      const statusBadge = el("span", "an-state-badge is-read", "Read");
      badgesEl.append(statusBadge);
    }

    if (readNoticeEl) {
      readNoticeEl.hidden = !markedJustNow;
    }

    if (categorySlot) {
      categorySlot.textContent = "";
      const section = renderCategoryDetails(notification);
      if (section) categorySlot.append(section);
    }

    if (footerActionsSlot) {
      populateFooterActions(notification, footerActionsSlot);
    }

    const body = modal.querySelector(".an-modal-body");
    if (body) body.scrollTop = 0;

    refreshIcons(modal);

    isModalOpen = true;
    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    document.body.classList.add("an-modal-open");

    window.requestAnimationFrame(() => {
      modal.focus({ preventScroll: true });
    });
  }

  function close() {
    const backdrop = $(BACKDROP_ID);
    if (!backdrop || !isModalOpen) return;

    isModalOpen = false;
    activeNotificationId = null;
    backdrop.classList.remove("is-open");
    backdrop.setAttribute("aria-hidden", "true");
    document.body.classList.remove("an-modal-open");

    if (lastTriggerEl && typeof lastTriggerEl.focus === "function") {
      try {
        lastTriggerEl.focus();
      } catch {
        // Trigger may have been re-rendered during pagination/filtering.
      }
    }
    lastTriggerEl = null;
  }

  window.RGAdminNotificationDetails = Object.freeze({
    open,
    close,
    isOpen: () => isModalOpen,
    getActiveId: () => activeNotificationId,
    formatRelativeTime,
    formatFullDateTime,
    formatCurrency,
    createPriorityBadge,
    createCategoryBadge,
  });
})();
