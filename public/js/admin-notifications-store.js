/**
 * RG Boosting — Shared Admin Notifications State Store
 *
 * Single source of truth for notification records, read/unread state,
 * dynamic provider metadata, search/filter/pagination queries, and global
 * unread counts.
 *
 * Designed to be reused by:
 *   1. The dedicated Admin Notifications Page (/admin/notifications.php)
 *   2. A future Dashboard Notification Bell dropdown in the admin topbar
 *
 * Pure Vanilla JavaScript (ES6+), CSP-safe, zero external dependencies.
 */

(() => {
  "use strict";

  const READ_STORAGE_KEY = "rg_admin_notifications_read_ids_v1";
  const MIN_PAGE_SIZE = 20;
  const MAX_PAGE_SIZE = 50;
  const DEFAULT_POLL_INTERVAL_MS = 30000;
  const MIN_POLL_INTERVAL_MS = 10000;

  const CATEGORY_META = Object.freeze({
    price_change: Object.freeze({ key: "price_change", label: "Price Changes", icon: "trending-up" }),
    connection: Object.freeze({ key: "connection", label: "Connection", icon: "server" }),
    availability: Object.freeze({ key: "availability", label: "Availability", icon: "layers" }),
    import_activity: Object.freeze({ key: "import_activity", label: "Import Activity", icon: "database" }),
    order_sync: Object.freeze({ key: "order_sync", label: "Order Sync", icon: "refresh-cw" }),
  });

  const PRIORITY_META = Object.freeze({
    critical: Object.freeze({ key: "critical", label: "Critical" }),
    warning: Object.freeze({ key: "warning", label: "Warning" }),
    info: Object.freeze({ key: "info", label: "Info" }),
  });

  const internal = {
    initialized: false,
    isMockData: true,
    timezone: "Asia/Manila",
    notifications: [],
    providers: [],
    loadState: "idle", // "idle" | "loading" | "ready" | "error"
    errorMessage: "",
    dataLoader: null, // Optional async function returning payload for backend integration
    pollTimer: null,
    pollInFlight: false,
    pollIntervalMs: DEFAULT_POLL_INTERVAL_MS,
    pollCleanupBound: false,
    visibilityHandler: null,
    listeners: new Set(),
  };

  function safeClone(value) {
    if (value === null || typeof value !== "object") return value;
    if (Array.isArray(value)) return value.map(safeClone);
    const out = {};
    Object.keys(value).forEach((key) => {
      out[key] = safeClone(value[key]);
    });
    return out;
  }

  function loadPersistedReadIds() {
    try {
      const raw = window.localStorage.getItem(READ_STORAGE_KEY);
      if (!raw) return new Set();
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? new Set(parsed.map((id) => String(id))) : new Set();
    } catch {
      return new Set();
    }
  }

  function persistReadIds() {
    try {
      const readIds = internal.notifications
        .filter((item) => item.status === "read")
        .map((item) => item.id);
      window.localStorage.setItem(READ_STORAGE_KEY, JSON.stringify(readIds));
    } catch {
      // Ignore storage quota or private-mode access errors.
    }
  }

  function sortNewestFirst(items) {
    return items.slice().sort((a, b) => {
      const ta = Date.parse(a.createdAt || "") || 0;
      const tb = Date.parse(b.createdAt || "") || 0;
      if (tb !== ta) return tb - ta;
      return String(b.id || "").localeCompare(String(a.id || ""));
    });
  }

  function mergeProviders(seedProviders, notifications) {
    const byId = new Map();
    if (Array.isArray(seedProviders)) {
      seedProviders.forEach((p) => {
        if (!p || !p.id || !p.name) return;
        byId.set(String(p.id), { id: String(p.id), name: String(p.name) });
      });
    }
    if (Array.isArray(notifications)) {
      notifications.forEach((item) => {
        if (!item || !item.providerId || !item.providerName) return;
        const id = String(item.providerId);
        if (!byId.has(id)) {
          byId.set(id, { id, name: String(item.providerName) });
        }
      });
    }
    return Array.from(byId.values()).sort((a, b) =>
      a.name.localeCompare(b.name, undefined, { sensitivity: "base" })
    );
  }

  function normalizeNotification(raw, persistedReadIds) {
    const id = String(raw.id || "");
    const status = persistedReadIds.has(id) || raw.status === "read" ? "read" : "unread";
    return {
      id,
      providerId: String(raw.providerId || ""),
      providerName: String(raw.providerName || "Unknown Provider"),
      title: String(raw.title || "Notification"),
      description: String(raw.description || ""),
      category: CATEGORY_META[raw.category] ? raw.category : "connection",
      priority: PRIORITY_META[raw.priority] ? raw.priority : "info",
      status,
      createdAt: String(raw.createdAt || ""),
      details: raw.details && typeof raw.details === "object" ? safeClone(raw.details) : {},
    };
  }

  function getUnreadCount() {
    let count = 0;
    for (let i = 0; i < internal.notifications.length; i += 1) {
      if (internal.notifications[i].status === "unread") count += 1;
    }
    return count;
  }

  function formatBadgeCount(unread) {
    const num = Math.max(0, Number(unread) || 0);
    return num > 99 ? "99+" : String(num);
  }

  function syncGlobalUnreadBadges() {
    const unread = getUnreadCount();
    const displayText = formatBadgeCount(unread);
    const labelText = `${unread} unread notification${unread === 1 ? "" : "s"}`;
    const badges = document.querySelectorAll("[data-admin-notifications-unread]");
    badges.forEach((badge) => {
      badge.textContent = displayText;
      badge.hidden = unread === 0;
      badge.setAttribute("aria-label", labelText);
    });
  }

  function emit(reason = "update") {
    syncGlobalUnreadBadges();
    const snapshot = getState();
    internal.listeners.forEach((listener) => {
      try {
        listener(snapshot, reason);
      } catch {
        // Keep other subscribers running even if one throws.
      }
    });
  }

  function hydrate(seedData, options = {}) {
    const data = seedData && typeof seedData === "object" ? seedData : {};
    const usePersistedRead = options.applyPersistedRead !== false;
    const persistedReadIds = usePersistedRead ? loadPersistedReadIds() : new Set();

    internal.isMockData = data.isMockData !== false;
    if (typeof data.timezone === "string" && data.timezone.trim() !== "") {
      internal.timezone = data.timezone.trim();
    }

    const rawList = Array.isArray(data.notifications) ? data.notifications : [];
    const normalized = rawList.map((entry) => normalizeNotification(entry, persistedReadIds));
    internal.notifications = sortNewestFirst(normalized);
    internal.providers = mergeProviders(data.providers, internal.notifications);
    internal.initialized = true;
    internal.loadState = "ready";
    internal.errorMessage = "";
    emit("hydrate");
  }

  function init(seedData, options = {}) {
    hydrate(seedData, options);
    return getState();
  }

  function getNotifications() {
    return internal.notifications.map(safeClone);
  }

  function getById(id) {
    const target = internal.notifications.find((item) => item.id === id);
    return target ? safeClone(target) : null;
  }

  function getProviders() {
    return internal.providers.map((p) => ({ ...p }));
  }

  function getLatest(limit = 5) {
    const count = Math.max(1, Number(limit) || 5);
    return internal.notifications.slice(0, count).map(safeClone);
  }

  function getState() {
    return {
      initialized: internal.initialized,
      isMockData: internal.isMockData,
      timezone: internal.timezone,
      loadState: internal.loadState,
      errorMessage: internal.errorMessage,
      totalCount: internal.notifications.length,
      unreadCount: getUnreadCount(),
      providers: getProviders(),
      notifications: getNotifications(),
    };
  }

  /**
   * Mark one notification as read.
   * Returns { changed: false } when already read so no redundant update runs.
   */
  function markAsRead(id) {
    const target = internal.notifications.find((item) => item.id === id);
    if (!target) {
      return { changed: false, notification: null };
    }
    if (target.status === "read") {
      return { changed: false, notification: safeClone(target) };
    }
    target.status = "read";
    persistReadIds();
    emit("mark_read");
    return { changed: true, notification: safeClone(target) };
  }

  /**
   * Mark all unread notifications as read while preserving full history.
   */
  function markAllAsRead() {
    let changedCount = 0;
    internal.notifications.forEach((item) => {
      if (item.status === "unread") {
        item.status = "read";
        changedCount += 1;
      }
    });
    if (changedCount > 0) {
      persistReadIds();
      emit("mark_all_read");
    }
    return { changedCount, unreadCount: getUnreadCount() };
  }

  function normalizeSearchToken(value) {
    return String(value || "").toLowerCase().trim();
  }

  function matchesSearch(notification, rawQuery) {
    const query = normalizeSearchToken(rawQuery);
    if (query === "") return true;

    const queryCompact = query.replace(/^#/, "");
    const haystacks = [
      notification.providerName,
      notification.title,
      notification.description,
    ];

    const details = notification.details || {};
    if (Array.isArray(details.services)) {
      details.services.forEach((svc) => {
        if (!svc) return;
        if (svc.name) haystacks.push(svc.name);
        if (svc.providerServiceId) haystacks.push(svc.providerServiceId);
      });
    }

    if (Array.isArray(details.orderIds)) {
      details.orderIds.forEach((orderId) => {
        const text = String(orderId || "");
        haystacks.push(text);
        haystacks.push(text.replace(/^#/, ""));
      });
    }

    for (let i = 0; i < haystacks.length; i += 1) {
      const value = normalizeSearchToken(haystacks[i]);
      if (value.includes(query) || (queryCompact !== "" && value.includes(queryCompact))) {
        return true;
      }
    }
    return false;
  }

  /**
   * Filter and paginate notifications (server-pagination-ready contract).
   * Preserves strict Newest First chronological order regardless of priority.
   */
  function queryNotifications(params = {}) {
    const search = typeof params.search === "string" ? params.search : "";
    const status = params.status === "unread" || params.status === "read" ? params.status : "all";
    const category =
      params.category && CATEGORY_META[params.category] ? params.category : "all";
    const provider =
      typeof params.provider === "string" && params.provider !== "" && params.provider !== "all"
        ? params.provider
        : "all";

    const rawPageSize = Number(params.pageSize) || MIN_PAGE_SIZE;
    const pageSize = Math.min(MAX_PAGE_SIZE, Math.max(MIN_PAGE_SIZE, Math.round(rawPageSize)));

    // Always start from newest-first sorted records.
    const filtered = sortNewestFirst(internal.notifications).filter((item) => {
      if (status !== "all" && item.status !== status) return false;
      if (category !== "all" && item.category !== category) return false;
      if (provider !== "all" && item.providerId !== provider) return false;
      if (!matchesSearch(item, search)) return false;
      return true;
    });

    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    const requestedPage = Number(params.page) || 1;
    const page = Math.min(totalPages, Math.max(1, Math.floor(requestedPage)));
    const start = (page - 1) * pageSize;
    const items = filtered.slice(start, start + pageSize).map(safeClone);

    return {
      items,
      total,
      totalAll: internal.notifications.length,
      unreadCount: getUnreadCount(),
      page,
      pageSize,
      totalPages,
    };
  }

  function setLoadState(nextState, errorMessage = "") {
    if (!["idle", "loading", "ready", "error"].includes(nextState)) return;
    internal.loadState = nextState;
    internal.errorMessage = nextState === "error" ? String(errorMessage || "Unable to load notifications.") : "";
    emit("load_state");
  }

  function mergeIncomingNotifications(rawItems, seedProviders = null) {
    if (!Array.isArray(rawItems) || rawItems.length === 0) {
      return { addedCount: 0, updatedCount: 0, unreadCount: getUnreadCount() };
    }

    const persistedReadIds = loadPersistedReadIds();
    const byId = new Map(internal.notifications.map((item) => [item.id, item]));
    let addedCount = 0;
    let updatedCount = 0;

    rawItems.forEach((entry) => {
      if (!entry || !entry.id) return;
      const incoming = normalizeNotification(entry, persistedReadIds);
      const existing = byId.get(incoming.id);
      if (!existing) {
        byId.set(incoming.id, incoming);
        addedCount += 1;
        return;
      }

      // Preserve local read status so background sync never flips a read item back to unread.
      const nextStatus = existing.status === "read" ? "read" : incoming.status;
      const changed =
        existing.status !== nextStatus ||
        existing.title !== incoming.title ||
        existing.description !== incoming.description ||
        existing.priority !== incoming.priority ||
        existing.createdAt !== incoming.createdAt;

      if (changed) {
        byId.set(incoming.id, { ...incoming, status: nextStatus });
        updatedCount += 1;
      }
    });

    if (addedCount > 0 || updatedCount > 0) {
      internal.notifications = sortNewestFirst(Array.from(byId.values()));
      internal.providers = mergeProviders(
        Array.isArray(seedProviders) ? seedProviders : internal.providers,
        internal.notifications
      );
      emit("incoming");
    }

    return { addedCount, updatedCount, unreadCount: getUnreadCount() };
  }

  function setDataLoader(loaderFn) {
    internal.dataLoader = typeof loaderFn === "function" ? loaderFn : null;
  }

  async function refreshInBackground() {
    if (!internal.dataLoader || internal.pollInFlight || document.hidden) {
      return false;
    }
    internal.pollInFlight = true;
    try {
      const payload = await internal.dataLoader();
      if (payload && typeof payload === "object" && Array.isArray(payload.notifications)) {
        mergeIncomingNotifications(payload.notifications, payload.providers || null);
      }
      return true;
    } catch {
      // Keep existing notifications and unread count intact on temporary API failure.
      return false;
    } finally {
      internal.pollInFlight = false;
    }
  }

  function stopPolling() {
    if (internal.pollTimer !== null) {
      window.clearInterval(internal.pollTimer);
      internal.pollTimer = null;
    }
    if (internal.visibilityHandler) {
      document.removeEventListener("visibilitychange", internal.visibilityHandler);
      internal.visibilityHandler = null;
    }
  }

  /**
   * Start a single shared background polling loop when a backend dataLoader exists.
   * No-op in mock-data mode (never generates fake notifications or hits nonexistent APIs).
   */
  function startPolling(options = {}) {
    if (typeof options.loader === "function") {
      setDataLoader(options.loader);
    }
    if (!internal.dataLoader) {
      return false;
    }

    const requestedMs = Number(options.intervalMs) || DEFAULT_POLL_INTERVAL_MS;
    const intervalMs = Math.max(MIN_POLL_INTERVAL_MS, requestedMs);

    // Avoid duplicate timers when multiple views/components subscribe.
    if (internal.pollTimer !== null && internal.pollIntervalMs === intervalMs) {
      return true;
    }

    stopPolling();
    internal.pollIntervalMs = intervalMs;
    internal.pollTimer = window.setInterval(() => {
      refreshInBackground();
    }, intervalMs);

    internal.visibilityHandler = () => {
      if (!document.hidden) {
        refreshInBackground();
      }
    };
    document.addEventListener("visibilitychange", internal.visibilityHandler);

    if (!internal.pollCleanupBound) {
      internal.pollCleanupBound = true;
      window.addEventListener("pagehide", stopPolling);
    }

    return true;
  }

  async function retryLoad() {
    setLoadState("loading");
    if (!internal.dataLoader) {
      // Simulate a brief reload using the existing in-memory seed data.
      await new Promise((resolve) => window.setTimeout(resolve, 260));
      setLoadState("ready");
      return true;
    }
    try {
      const payload = await internal.dataLoader();
      hydrate(payload);
      return true;
    } catch (err) {
      setLoadState(
        "error",
        err && err.message ? err.message : "Failed to load notifications. Please try again."
      );
      return false;
    }
  }

  function subscribe(listener) {
    if (typeof listener !== "function") return () => {};
    internal.listeners.add(listener);
    return () => internal.listeners.delete(listener);
  }

  // Keep unread status synchronized across open browser tabs (e.g., Overview + Notifications).
  window.addEventListener("storage", (event) => {
    if (event.key !== READ_STORAGE_KEY || !internal.initialized) return;
    const readIds = loadPersistedReadIds();
    let changed = false;
    internal.notifications.forEach((item) => {
      const shouldBeRead = readIds.has(item.id);
      if (shouldBeRead && item.status !== "read") {
        item.status = "read";
        changed = true;
      }
    });
    if (changed) {
      emit("storage_sync");
    }
  });

  // Auto-bootstrap from server-injected payload when present.
  document.addEventListener("DOMContentLoaded", () => {
    if (!internal.initialized && window.RG_ADMIN_NOTIFICATIONS_DATA) {
      init(window.RG_ADMIN_NOTIFICATIONS_DATA);
    } else if (internal.initialized) {
      syncGlobalUnreadBadges();
    }
  });

  window.RGAdminNotificationsStore = Object.freeze({
    CATEGORY_META,
    PRIORITY_META,
    MIN_PAGE_SIZE,
    MAX_PAGE_SIZE,
    init,
    hydrate,
    mergeIncomingNotifications,
    getState,
    getNotifications,
    getById,
    getProviders,
    getLatest,
    getUnreadCount,
    formatBadgeCount,
    markAsRead,
    markAllAsRead,
    queryNotifications,
    setLoadState,
    setDataLoader,
    startPolling,
    stopPolling,
    isPolling: () => internal.pollTimer !== null,
    refreshInBackground,
    retryLoad,
    subscribe,
    syncGlobalUnreadBadges,
  });
})();
