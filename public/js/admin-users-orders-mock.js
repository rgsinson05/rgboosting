/**
 * RG Boosting — Centralized Mock Order Data for Admin Users Management.
 *
 * FRONTEND-ONLY MOCK DATA:
 * Single source of truth consumed by both the User Details -> Orders tab
 * and the Overview tab's Recent Orders preview (latest 5).
 * Structured so a future PHP/MySQL API can replace this source without
 * rewriting the UI.
 */
(() => {
  "use strict";

  const SERVICE_CATALOG = [
    { id: "SRV-101", name: "Instagram Followers · High Retention", url: (u, n) => `https://www.instagram.com/${u}/` },
    { id: "SRV-102", name: "Instagram Post Likes · Fast Delivery", url: (u, n) => `https://www.instagram.com/p/C9xK${n}aBc/` },
    { id: "SRV-103", name: "Instagram Reels Views · HQ", url: (u, n) => `https://www.instagram.com/reel/DCm${n}QvX/` },
    { id: "SRV-104", name: "TikTok Views · Instant Start", url: (u, n) => `https://www.tiktok.com/@${u}/video/74490${n}23` },
    { id: "SRV-105", name: "TikTok Followers · Refill Guaranteed", url: (u, n) => `https://www.tiktok.com/@${u}` },
    { id: "SRV-106", name: "TikTok Likes · Active Global", url: (u, n) => `https://www.tiktok.com/@${u}/video/74488${n}10` },
    { id: "SRV-107", name: "Facebook Page Likes · PH Mix", url: (u, n) => `https://www.facebook.com/${u.replace(/[._]/g, "")}ph` },
    { id: "SRV-108", name: "Facebook Post Shares · Instant", url: (u, n) => `https://www.facebook.com/${u.replace(/[._]/g, "")}ph/posts/10293${n}` },
    { id: "SRV-109", name: "YouTube Watch Hours · 1,000 hrs", url: (u, n) => `https://www.youtube.com/watch?v=rgB${n}WgXcQ` },
    { id: "SRV-110", name: "YouTube Subscribers · Gradual", url: (u, n) => `https://www.youtube.com/@${u.replace(/[._]/g, "")}` },
    { id: "SRV-111", name: "Telegram Channel Members · Real", url: (u, n) => `https://t.me/${u.replace(/[._]/g, "")}updates` },
    { id: "SRV-112", name: "X/Twitter Followers · High Quality", url: (u, n) => `https://x.com/${u.replace(/[._]/g, "")}` },
  ];

  const QUANTITIES = [500, 1000, 1500, 2000, 2500, 5000, 7500, 10000, 15000, 25000, 50000, 125000];

  const STATUS_POOL = ["processing", "pending", "cancelled"];
  const STATUS_KEYS = ["completed", "pending", "processing", "cancelled"];

  let allOrders = [];
  const ordersByUser = new Map();

  function buildLongUrl(baseUrl, userId, orderIndex) {
    const cleanBase = baseUrl.includes("?") ? `${baseUrl}&` : `${baseUrl}?`;
    return `${cleanBase}utm_source=rgboosting_campaign&utm_medium=social_growth&utm_campaign=q4_holiday_promo_${userId.toLowerCase()}_${orderIndex}&ref=tracking_session_token_98a76bc54de3210fghij`;
  }

  function pickNonCompletedStatus(nonCompletedCount, index, userNumericId) {
    // Spread small non-completed counts across processing, pending, and cancelled
    // while keeping results deterministic per customer.
    if (nonCompletedCount === 1) {
      return STATUS_POOL[userNumericId % STATUS_POOL.length];
    }
    if (nonCompletedCount === 2) {
      return index === 0 ? "processing" : (userNumericId % 2 === 0 ? "pending" : "cancelled");
    }
    return STATUS_POOL[(index + (userNumericId % 3)) % STATUS_POOL.length];
  }

  /**
   * Populate the centralized order dataset from customer metadata.
   * Called once by admin-users-mock.js so Users List, Overview, and Orders tab
   * share the exact same records and counts.
   *
   * @param {Array<{id: number, userId: string, username: string, totalOrders: number, completedOrders: number, registrationDate: string, lastLogin: string|null}>} usersMeta
   */
  function init(usersMeta) {
    const generated = [];
    const nowMs = Date.now();

    for (const meta of usersMeta) {
      const total = Math.max(0, Number(meta.totalOrders) || 0);
      if (total === 0) continue;

      const completed = Math.min(total, Math.max(0, Number(meta.completedOrders) || 0));
      const nonCompleted = total - completed;
      const startMs = Date.parse(meta.registrationDate) || (nowMs - 30 * 86400000);
      const endMs = meta.lastLogin ? Math.min(nowMs, Date.parse(meta.lastLogin)) : nowMs;
      const span = Math.max(total * 3600000, endMs - startMs);

      for (let i = 0; i < total; i += 1) {
        // i === 0 is the customer's newest order; i === total - 1 is the oldest.
        const progress = total === 1 ? 0.5 : i / (total - 1);
        const orderDateMs = Math.max(startMs, Math.round(endMs - progress * span * 0.92 - ((meta.id + i) % 45) * 60000));

        const status = i < nonCompleted
          ? pickNonCompletedStatus(nonCompleted, i, meta.id)
          : "completed";

        let updateOffsetMinutes = 15 + ((meta.id * 3 + i * 7) % 40);
        if (status === "processing") updateOffsetMinutes = 35 + ((meta.id + i * 11) % 90);
        if (status === "completed") updateOffsetMinutes = 90 + ((meta.id * 5 + i * 13) % 420);
        if (status === "cancelled") updateOffsetMinutes = 45 + ((meta.id * 2 + i * 9) % 180);

        const lastUpdatedMs = Math.min(nowMs, orderDateMs + updateOffsetMinutes * 60000);
        const svc = SERVICE_CATALOG[(meta.id + i * 3) % SERVICE_CATALOG.length];
        const qtySeed = (meta.id + i * 5) % QUANTITIES.length;
        const quantity = i === 0 && total >= 15
          ? (meta.id % 2 === 0 ? 125000 : 10000)
          : QUANTITIES[qtySeed];

        let targetUrl = svc.url(meta.username, 100 + ((meta.id + i * 7) % 890));
        // Include a realistic long wrapping URL and an unavailable target case.
        if (i === 1 && total >= 5) {
          targetUrl = buildLongUrl(targetUrl, meta.userId, i + 1);
        } else if ((i === 4 && meta.id % 5 === 0) || (i === 6 && meta.id % 4 === 1)) {
          targetUrl = null;
        }

        generated.push({
          userId: meta.userId,
          serviceName: svc.name,
          serviceId: svc.id,
          status,
          targetUrl,
          quantity,
          orderDate: new Date(orderDateMs).toISOString(),
          lastUpdated: new Date(lastUpdatedMs).toISOString(),
        });
      }
    }

    // Assign globally unique, chronological #RG-XXXXX order IDs (newer = higher ID).
    generated.sort((a, b) => Date.parse(a.orderDate) - Date.parse(b.orderDate));
    allOrders = generated.map((record, index) => {
      const numericId = 20001 + index;
      return {
        orderId: `#RG-${numericId}`,
        numericId,
        ...record,
      };
    });

    // Store newest-first globally and per customer.
    allOrders.reverse();
    ordersByUser.clear();
    for (const order of allOrders) {
      let list = ordersByUser.get(order.userId);
      if (!list) {
        list = [];
        ordersByUser.set(order.userId, list);
      }
      list.push(order);
    }
  }

  function getAll() {
    return allOrders.slice();
  }

  function getByUserId(userId) {
    if (!userId) return [];
    return (ordersByUser.get(userId) || []).slice();
  }

  function getOrderById(userId, orderId) {
    const list = ordersByUser.get(userId) || [];
    return list.find((order) => order.orderId === orderId) || null;
  }

  function getStatsByUserId(userId) {
    const list = ordersByUser.get(userId) || [];
    const counts = {
      all: list.length,
      completed: 0,
      pending: 0,
      processing: 0,
      cancelled: 0,
    };
    for (const order of list) {
      if (Object.prototype.hasOwnProperty.call(counts, order.status)) {
        counts[order.status] += 1;
      }
    }
    return counts;
  }

  /**
   * Filter and paginate orders for a specific customer.
   * Search strictly checks Order ID and Service Name (partial, case-insensitive).
   */
  function query({ userId, status = "all", search = "", page = 1, pageSize = 10 }) {
    const customerOrders = ordersByUser.get(userId) || [];
    const counts = getStatsByUserId(userId);
    const activeStatus = STATUS_KEYS.includes(status) ? status : "all";
    const term = String(search || "").trim().toLowerCase();

    const filtered = customerOrders.filter((order) => {
      if (activeStatus !== "all" && order.status !== activeStatus) {
        return false;
      }
      if (term) {
        const matchesId = order.orderId.toLowerCase().includes(term);
        const matchesService = order.serviceName.toLowerCase().includes(term);
        return matchesId || matchesService;
      }
      return true;
    });

    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    const currentPage = Math.max(1, Math.min(Math.trunc(Number(page)) || 1, totalPages));
    const start = (currentPage - 1) * pageSize;

    return {
      counts,
      items: filtered.slice(start, start + pageSize),
      total,
      page: currentPage,
      pages: totalPages,
      start,
      pageSize,
    };
  }

  window.RGAdminUserOrdersSource = Object.freeze({
    init,
    getAll,
    getByUserId,
    getOrderById,
    getStatsByUserId,
    query,
  });
})();
