/**
 * RG Boosting — Centralized Mock Account Activity Data for Admin Users Management.
 *
 * FRONTEND-ONLY MOCK DATA:
 * Single source of truth consumed by the User Details -> Account Activity tab
 * (table, search, activity type filter, pagination, Activity Details modal,
 * and Account Management suspend/reactivate records).
 *
 * Supports strictly these six account activity types:
 *   - login
 *   - logout
 *   - password_changed
 *   - profile_updated
 *   - account_suspended
 *   - account_reactivated
 */
(() => {
  "use strict";

  const STORAGE_KEY = "rg_admin_users_activity_v1";

  const TYPE_META = Object.freeze({
    login: Object.freeze({
      key: "login",
      label: "Login",
      description: "Customer logged in",
    }),
    logout: Object.freeze({
      key: "logout",
      label: "Logout",
      description: "Customer logged out",
    }),
    password_changed: Object.freeze({
      key: "password_changed",
      label: "Password Changed",
      description: "Customer changed password",
    }),
    profile_updated: Object.freeze({
      key: "profile_updated",
      label: "Profile Updated",
      description: "Customer updated profile",
    }),
    account_suspended: Object.freeze({
      key: "account_suspended",
      label: "Account Suspended",
      description: "Admin suspended account",
    }),
    account_reactivated: Object.freeze({
      key: "account_reactivated",
      label: "Account Reactivated",
      description: "Admin reactivated account",
    }),
  });

  const FILTER_OPTIONS = Object.freeze([
    Object.freeze({ value: "all", label: "All Activities" }),
    Object.freeze({ value: "login", label: "Login" }),
    Object.freeze({ value: "logout", label: "Logout" }),
    Object.freeze({ value: "password_changed", label: "Password Changed" }),
    Object.freeze({ value: "profile_updated", label: "Profile Updated" }),
    Object.freeze({ value: "account_suspended", label: "Account Suspended" }),
    Object.freeze({ value: "account_reactivated", label: "Account Reactivated" }),
  ]);

  const PAST_SUSPENSION_REASONS = Object.freeze([
    "Temporary security lock triggered after multiple failed login attempts.",
    "Account placed under brief review following unusual login activity.",
    "Temporary hold pending customer identity verification.",
  ]);

  let initialized = false;
  let seqCounter = 1;
  const activitiesByUser = new Map();
  const subscribers = new Set();

  function loadCustomActivities() {
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : [];
    } catch {
      return [];
    }
  }

  function saveCustomActivities(records) {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(records));
    } catch {
      // Ignore storage quota / privacy mode errors in frontend mock state.
    }
  }

  function collectAllUsers() {
    const usersSource = window.RGAdminUsersSource;
    if (!usersSource || typeof usersSource.list !== "function") return [];

    const collected = [];
    let page = 1;
    let totalPages = 1;

    do {
      const result = usersSource.list({
        search: "",
        status: "all",
        today: false,
        page,
      });
      if (!result || !Array.isArray(result.items)) break;
      collected.push(...result.items);
      totalPages = Math.max(1, Number(result.pages) || 1);
      page += 1;
    } while (page <= totalPages);

    return collected;
  }

  function makeRecord({ userId, type, createdAt, suspensionReason = "", custom = false, seq }) {
    const meta = TYPE_META[type];
    if (!meta) return null;
    const timestamp = createdAt || new Date().toISOString();
    const record = {
      _key: `act-${seq}`,
      _seq: seq,
      userId,
      type: meta.key,
      activity: meta.label,
      description: meta.description,
      createdAt: timestamp,
      suspensionReason: meta.key === "account_suspended" ? String(suspensionReason || "").trim() : "",
      _custom: Boolean(custom),
    };
    return Object.freeze(record);
  }

  function sortNewestFirst(list) {
    list.sort((a, b) => {
      const diff = Date.parse(b.createdAt) - Date.parse(a.createdAt);
      if (diff !== 0) return diff;
      return b._seq - a._seq;
    });
  }

  function buildSeedActivitiesForUser(user) {
    const id = Number(user.id) || 0;
    const nowMs = Date.now();
    const regMs = Date.parse(user.registrationDate) || (nowMs - 14 * 86400000);
    const spanMs = Math.max(2 * 3600000, nowMs - regMs - 1800000);
    const records = [];

    // USR-854 (tala.creates, lastLogin: null) intentionally has zero activity
    // to demonstrate the "No activity yet" empty state.
    if (user.lastLogin === null || id === 854) {
      return records;
    }

    // Small active users without suspensions/reactivations to demonstrate
    // "No activities found" when filtering by those types.
    if (id === 855 || id === 853) {
      const pattern = ["login", "profile_updated", "logout", "login"];
      pattern.forEach((type, idx) => {
        const atMs = Math.min(nowMs - 120000, regMs + Math.round((spanMs * (idx + 1)) / (pattern.length + 1)));
        const rec = makeRecord({
          userId: user.userId,
          type,
          createdAt: new Date(atMs).toISOString(),
          seq: seqCounter++,
        });
        if (rec) records.push(rec);
      });
      return records;
    }

    const isInitiallySuspended = user.defaultAccountStatus === "suspended";
    const includePaginationDemo = id === 856 || id === 851 || id === 850 || id === 849 || id === 847 || id === 846 || id === 843 || id === 840 || id === 838;
    const sessionCount = includePaginationDemo ? 10 : Math.min(7, Math.max(4, (id % 5) + 4));

    const events = [];
    // Account creation & initial session activity.
    events.push({ type: "login", offset: 0.04 });
    events.push({ type: "profile_updated", offset: 0.11 });

    // Add realistic past suspension + reactivation cycle for selected users.
    const includeCycle = includePaginationDemo || id % 3 === 0;
    if (includeCycle) {
      events.push({
        type: "account_suspended",
        offset: 0.28,
        suspensionReason: PAST_SUSPENSION_REASONS[id % PAST_SUSPENSION_REASONS.length],
      });
      events.push({
        type: "account_reactivated",
        offset: 0.36,
      });
      events.push({
        type: "password_changed",
        offset: 0.39,
      });
    } else if (id % 2 === 0) {
      events.push({ type: "password_changed", offset: 0.44 });
    }

    // Fill login / logout / profile / password events across the timeline.
    for (let i = 0; i < sessionCount; i += 1) {
      const base = 0.06 + ((i + 1) / (sessionCount + 2)) * 0.86;
      if (Math.abs(base - 0.28) < 0.025 || Math.abs(base - 0.36) < 0.025) {
        continue;
      }
      events.push({ type: "login", offset: base });
      if (i % 3 === 1) {
        events.push({ type: "profile_updated", offset: Math.min(0.95, base + 0.012) });
      }
      if (i % 4 === 2) {
        events.push({ type: "password_changed", offset: Math.min(0.955, base + 0.018) });
      }
      events.push({ type: "logout", offset: Math.min(0.96, base + 0.024) });
    }

    // Pre-suspended customers end with their current suspension record at the top.
    if (isInitiallySuspended) {
      events.push({
        type: "account_suspended",
        offset: 0.985,
        suspensionReason: user.defaultSuspensionReason || "Admin suspended account pending review.",
      });
    } else {
      events.push({ type: "login", offset: 0.98 });
    }

    // Sort chronologically before converting offsets to exact timestamps.
    events.sort((a, b) => a.offset - b.offset);

    for (const evt of events) {
      const atMs = Math.min(nowMs - 60000, regMs + Math.round(spanMs * evt.offset));
      const rec = makeRecord({
        userId: user.userId,
        type: evt.type,
        createdAt: new Date(atMs).toISOString(),
        suspensionReason: evt.suspensionReason || "",
        seq: seqCounter++,
      });
      if (rec) records.push(rec);
    }

    return records;
  }

  function mergeCustomRecords(customRecords) {
    for (const raw of customRecords) {
      if (!raw || !raw.userId || !TYPE_META[raw.type]) continue;
      const rec = makeRecord({
        userId: raw.userId,
        type: raw.type,
        createdAt: raw.createdAt,
        suspensionReason: raw.suspensionReason || "",
        custom: true,
        seq: Number(raw._seq) || seqCounter++,
      });
      if (!rec) continue;
      if (rec._seq >= seqCounter) seqCounter = rec._seq + 1;

      let list = activitiesByUser.get(rec.userId);
      if (!list) {
        list = [];
        activitiesByUser.set(rec.userId, list);
      }
      list.push(rec);
    }

    for (const list of activitiesByUser.values()) {
      sortNewestFirst(list);
    }
  }

  function rebuild() {
    activitiesByUser.clear();
    seqCounter = 1;

    const users = collectAllUsers();
    for (const user of users) {
      const seeded = buildSeedActivitiesForUser(user);
      sortNewestFirst(seeded);
      activitiesByUser.set(user.userId, seeded);
    }

    mergeCustomRecords(loadCustomActivities());
  }

  function ensureInitialized() {
    if (initialized) return;
    initialized = true;
    rebuild();
  }

  function notifySubscribers(userId) {
    for (const listener of subscribers) {
      try {
        listener(userId);
      } catch {
        // Keep other listeners running.
      }
    }
  }

  window.addEventListener("storage", (event) => {
    if (event.key === STORAGE_KEY && initialized) {
      rebuild();
      notifySubscribers(null);
    }
  });

  function getByUserId(userId) {
    ensureInitialized();
    if (!userId) return [];
    return (activitiesByUser.get(userId) || []).slice();
  }

  function getByKey(userId, key) {
    ensureInitialized();
    const list = activitiesByUser.get(userId) || [];
    return list.find((item) => item._key === key) || null;
  }

  /**
   * Filter and paginate activity logs for a single customer.
   * Search matches Activity Type and Activity Description only (case-insensitive, partial).
   */
  function query({ userId, type = "all", search = "", page = 1, pageSize = 10 }) {
    ensureInitialized();
    const allForUser = activitiesByUser.get(userId) || [];
    const totalForUser = allForUser.length;
    const validType = type !== "all" && TYPE_META[type] ? type : "all";
    const term = String(search || "").trim().toLowerCase();

    const filtered = allForUser.filter((item) => {
      if (validType !== "all" && item.type !== validType) return false;
      if (term) {
        return (
          item.activity.toLowerCase().includes(term) ||
          item.description.toLowerCase().includes(term)
        );
      }
      return true;
    });

    const total = filtered.length;
    const pages = Math.max(1, Math.ceil(total / pageSize));
    const currentPage = Math.max(1, Math.min(Math.trunc(Number(page)) || 1, pages));
    const start = (currentPage - 1) * pageSize;

    return {
      totalForUser,
      items: filtered.slice(start, start + pageSize),
      total,
      page: currentPage,
      pages,
      start,
      pageSize,
    };
  }

  /**
   * Record a new account activity (used by Suspend Account / Reactivate Account).
   * Persists into the centralized mock store so table, modal, and reloads stay synced.
   */
  function addActivity({ userId, type, createdAt, suspensionReason = "" }) {
    ensureInitialized();
    if (!userId || !TYPE_META[type]) return null;

    const seq = seqCounter++;
    const timestamp = createdAt || new Date().toISOString();
    const rec = makeRecord({
      userId,
      type,
      createdAt: timestamp,
      suspensionReason,
      custom: true,
      seq,
    });
    if (!rec) return null;

    let list = activitiesByUser.get(userId);
    if (!list) {
      list = [];
      activitiesByUser.set(userId, list);
    }
    list.unshift(rec);
    sortNewestFirst(list);

    const persisted = loadCustomActivities();
    persisted.push({
      userId: rec.userId,
      type: rec.type,
      createdAt: rec.createdAt,
      suspensionReason: rec.suspensionReason,
      _seq: rec._seq,
    });
    saveCustomActivities(persisted);
    notifySubscribers(userId);
    return rec;
  }

  function subscribe(listener) {
    if (typeof listener !== "function") return () => {};
    subscribers.add(listener);
    return () => subscribers.delete(listener);
  }

  window.RGAdminUserActivitySource = Object.freeze({
    TYPE_META,
    FILTER_OPTIONS,
    getByUserId,
    getByKey,
    query,
    addActivity,
    subscribe,
  });
})();
