/** Read-only customer source for the admin list and Overview preview. */
(() => {
  "use strict";

  // ID, username, days since registration, days since login, orders, completed, opening deposit, status.
  const samples = [
    [856, "mika.studio", 0, 0, 5, 3, 750],
    [855, "anton_ph", 0, 0, 2, 1, 500],
    [854, "tala.creates", 0, null, 0, 0, 155],
    [853, "nico.reels", 0, 0, 3, 3, 500],
    [852, "jessa_lim", 1, 0, 6, 5, 1000],
    [851, "carlo.media", 2, 1, 4, 3, 600, "suspended"],
    [850, "alexa_shop", 3, 0, 9, 9, 1500],
    [849, "enzo_gaming", 5, 2, 12, 10, 750],
    [848, "camille.glow", 6, 4, 7, 5, 800, "suspended"],
    [847, "miguel_santos", 8, 0, 19, 18, 2500],
    [846, "claire.media", 10, 1, 15, 13, 900],
    [845, "kyle_builds", 13, 3, 8, 8, 1200],
    [844, "sofia.creates", 15, 6, 21, 20, 650, "suspended"],
    [843, "jomar_dev", 19, 2, 31, 27, 1000],
    [842, "angelica_ph", 20, 7, 11, 10, 700],
    [841, "marco.stream", 22, 9, 26, 24, 750, "suspended"],
    [840, "trisha_shop", 25, 1, 32, 32, 2000],
    [839, "danilo.fx", 28, 10, 16, 13, 1250, "suspended"],
    [838, "nicole_ugc", 33, 0, 48, 47, 800],
    [837, "ryan.gaming", 36, 5, 23, 23, 1000],
    [836, "bea_boutique", 42, 13, 28, 25, 600, "suspended"],
    [835, "paolo.vlogs", 45, 2, 62, 59, 1500],
    [834, "karla_styles", 54, 3, 36, 35, 900],
    [833, "nathan_tech", 61, 16, 17, 15, 950, "suspended"],
    [832, "hanna.eats", 72, 0, 44, 44, 1750],
    [831, "cesar_audio", 85, 7, 58, 57, 1250],
    [830, "liza_art", 91, 21, 42, 39, 800, "suspended"],
    [829, "eric.fitness", 110, 1, 75, 72, 2200],
    [828, "joyce.store", 129, 5, 103, 102, 3000],
    [827, "vincent_co", 148, 32, 53, 50, 650, "suspended"],
    [826, "mia.travel", 162, 0, 89, 89, 950],
    [825, "andrei_dev", 180, 6, 111, 109, 1600],
    [824, "patricia.bakes", 203, 28, 64, 60, 850, "suspended"],
    [823, "oscar_prints", 225, 4, 79, 78, 1100],
    [822, "grace_clinic", 278, 45, 91, 86, 1250, "suspended"],
    [821, "rafael_beats", 310, 1, 135, 130, 5000],
  ];

  const services = [
    ["Instagram Followers \u00b7 High Retention", 180],
    ["TikTok Views \u00b7 Instant Start", 145],
    ["Facebook Page Likes \u00b7 PH Mix", 120],
    ["YouTube Video Likes", 85.50],
    ["Instagram Post Likes \u00b7 Fast Delivery", 95],
    ["Facebook Reels Views", 42.50],
    ["TikTok Followers", 155],
    ["YouTube Subscribers", 199],
  ];

  const now = new Date();
  const midnight = new Date(now).setHours(0, 0, 0, 0);
  const elapsed = now - midnight;

  const STATUS_STORAGE_KEY = "rg_admin_users_status_v1";
  const DEFAULT_SUSPENSION_REASONS = Object.freeze({
    851: "Multiple repeated failed login attempts detected alongside suspicious order activity.",
    848: "Chargeback dispute reported on a recent wallet deposit pending support review.",
    844: "Violation of platform terms regarding automated abusive order submissions.",
    841: "Account temporarily restricted following a suspicious activity security alert.",
    839: "Unverified payment claim submitted multiple times to support.",
    836: "Account flagged for breaching reseller policy guidelines.",
    833: "Repeated spamming of support channels with duplicate dispute requests.",
    830: "Temporary hold requested after unauthorized access report from customer.",
    827: "Outstanding dispute on cancelled order refunds under manual review.",
    824: "Policy violation related to prohibited target links.",
    822: "Account suspended due to prolonged inactivity and pending verification.",
  });

  const subscribers = new Set();

  function loadStatusOverrides() {
    try {
      const raw = window.localStorage.getItem(STATUS_STORAGE_KEY);
      if (!raw) return {};
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === "object" && !Array.isArray(parsed) ? parsed : {};
    } catch {
      return {};
    }
  }

  function saveStatusOverrides(overrides) {
    try {
      window.localStorage.setItem(STATUS_STORAGE_KEY, JSON.stringify(overrides));
    } catch {
      // Ignore storage quota / privacy mode errors in frontend mock state.
    }
  }

  function applyStatusOverride(user, overrides) {
    const entry = overrides && overrides[user.userId];
    if (entry && (entry.accountStatus === "active" || entry.accountStatus === "suspended")) {
      user.accountStatus = entry.accountStatus;
      user.suspensionReason = entry.accountStatus === "suspended"
        ? String(entry.suspensionReason || "").trim()
        : "";
    }
  }

  function buildUser([id, username, days, loginDays, totalOrders, completedOrders, deposit, accountStatus = "active"], index) {
    const registered = days === 0
      ? midnight + elapsed * (0.5 - index * 0.1)
      : new Date(now.getFullYear(), now.getMonth(), now.getDate() - days, 8 + id % 12, id % 60).getTime();
    const latest = loginDays
      ? new Date(now.getFullYear(), now.getMonth(), now.getDate() - loginDays, 10 + id % 10, id % 60).getTime()
      : now.getTime() - elapsed * (id % 7) / 20;

    // Only generate a recent window. Keep payments and refunds tied to those orders.
    const count = Math.min(5, totalOrders);
    const interval = Math.min(36 * 3600000, (latest - registered) / (count + 1));
    const at = (offset) => new Date(latest - offset * interval).toISOString();
    const orders = [];
    const transactions = [];
    function transaction(type, amount, createdAt) {
      transactions.push({ transactionId: `TX-${id}-${transactions.length + 1}`, type, amount, createdAt });
    }

    transaction("Deposit", deposit, at(count));
    for (let i = count - 1; i >= 0; i -= 1) {
      const [serviceName, price] = services[(id + i) % services.length];
      const createdAt = at(i + 0.5);
      let status = "completed";
      if (i < Math.min(2, totalOrders - completedOrders)) {
        status = i || accountStatus === "suspended" ? "cancelled" : id % 2 ? "pending" : "in_progress";
      }
      orders.push({ orderId: `#RG-${14000 + id * 10 - i}`, serviceName, status, createdAt });
      if (count >= 4 && i === 1) transaction("Deposit", 250, at(i + 0.75));
      transaction("Order Payment", -price, createdAt);
      if (status === "cancelled") transaction("Refund", price, at(i + 0.25));
    }

    const domain = ["mail.example", "example.com", "studio.example"][id % 3];
    const defaultReason = accountStatus === "suspended" ? (DEFAULT_SUSPENSION_REASONS[id] || "Account suspended by admin.") : "";
    return {
      id, userId: `USR-${id}`, username, email: `${username}@${domain}`,
      walletBalance: transactions.reduce((sum, item) => sum + item.amount, 0),
      totalOrders, completedOrders, accountStatus,
      defaultAccountStatus: accountStatus,
      defaultSuspensionReason: defaultReason,
      suspensionReason: defaultReason,
      registrationDate: new Date(registered).toISOString(),
      lastLogin: loginDays === null ? null : at(0),
      recentOrders: orders.reverse(),
      recentTransactions: transactions.reverse().slice(0, 5),
    };
  }

  const empty = new URLSearchParams(location.search).get("preview") === "empty";
  const initialOverrides = loadStatusOverrides();
  const users = empty ? [] : samples.map(buildUser).sort((a, b) => Date.parse(b.registrationDate) - Date.parse(a.registrationDate));
  for (const user of users) {
    applyStatusOverride(user, initialOverrides);
  }

  if (window.RGAdminUserOrdersSource && typeof window.RGAdminUserOrdersSource.init === "function") {
    window.RGAdminUserOrdersSource.init(users);
    for (const user of users) {
      user.recentOrders = window.RGAdminUserOrdersSource.getByUserId(user.userId).slice(0, 5);
    }
  }

  function notifySubscribers(changedUserId) {
    for (const listener of subscribers) {
      try {
        listener(changedUserId);
      } catch {
        // Keep other listeners running.
      }
    }
  }

  function syncFromStorage() {
    const overrides = loadStatusOverrides();
    for (const user of users) {
      if (overrides[user.userId]) {
        applyStatusOverride(user, overrides);
      } else {
        user.accountStatus = user.defaultAccountStatus;
        user.suspensionReason = user.defaultSuspensionReason;
      }
    }
    notifySubscribers(null);
  }

  window.addEventListener("storage", (event) => {
    if (event.key === STATUS_STORAGE_KEY) {
      syncFromStorage();
    }
  });

  function list({ search, status, today, page }) {
    const query = search.trim().toLowerCase();
    const currentDay = new Date().toDateString();
    const isNew = (user) => new Date(user.registrationDate).toDateString() === currentDay;
    const counts = {
      all: users.length,
      active: users.filter((user) => user.accountStatus === "active").length,
      suspended: users.filter((user) => user.accountStatus === "suspended").length,
      today: users.filter(isNew).length,
    };
    const matches = users.filter((user) =>
      (!today || isNew(user)) && (status === "all" || user.accountStatus === status) &&
      [user.userId, user.username, user.email].some((value) => value.toLowerCase().includes(query))
    );
    const pageSize = 10;
    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
    const current = Math.max(1, Math.min(page, pages));
    const start = (current - 1) * pageSize;
    return { counts, page: current, pages, total: matches.length, start, items: matches.slice(start, start + pageSize) };
  }

  function get(userId) {
    return users.find((user) => user.userId === userId);
  }

  function findByIdentifier(identifier) {
    const term = String(identifier || "").trim().toLowerCase();
    if (!term) return null;
    return users.find((user) =>
      user.username.toLowerCase() === term || user.email.toLowerCase() === term
    ) || null;
  }

  function getSuspensionReason(userId) {
    const user = get(userId);
    if (!user || user.accountStatus !== "suspended") return "";
    return String(user.suspensionReason || "").trim();
  }

  function setAccountStatus(userId, nextStatus, reason = "") {
    const user = get(userId);
    if (!user) return null;
    if (nextStatus !== "active" && nextStatus !== "suspended") return null;

    const cleanReason = nextStatus === "suspended" ? String(reason || "").trim() : "";
    if (nextStatus === "suspended" && !cleanReason) return null;

    user.accountStatus = nextStatus;
    user.suspensionReason = cleanReason;

    const overrides = loadStatusOverrides();
    overrides[user.userId] = {
      accountStatus: nextStatus,
      suspensionReason: cleanReason,
      updatedAt: new Date().toISOString(),
    };
    saveStatusOverrides(overrides);
    notifySubscribers(user.userId);
    return user;
  }

  function subscribe(listener) {
    if (typeof listener !== "function") return () => {};
    subscribers.add(listener);
    return () => subscribers.delete(listener);
  }

  window.RGAdminUsersSource = Object.freeze({
    list,
    get,
    findByIdentifier,
    getSuspensionReason,
    setAccountStatus,
    subscribe,
  });
})();
