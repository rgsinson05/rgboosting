/**
 * RG Boosting — Simulated Provider Synchronization Engine (Frontend Only)
 *
 * Separated cleanly from UI presentation so future backend API calls
 * (PHP/MySQL + real provider webhooks/polling) can replace these async
 * methods without rewriting admin-orders.js.
 *
 * IMPORTANT:
 * - Never makes network/API requests.
 * - Never changes customer Order Status to Failed/Canceled on a sync error.
 * - Dynamically groups orders by provider (no hardcoded single provider).
 */

(() => {
  "use strict";

  const PROVIDER_ERRORS = {
    BulkProvider: [
      "HTTP 504 Gateway Timeout while querying BulkProvider status endpoint.",
      "Provider rate limit exceeded (HTTP 429). Retry after cooldown.",
      "Temporary 502 Bad Gateway response from BulkProvider edge node.",
    ],
    "Provider B": [
      "Unexpected JSON payload returned by Provider B status API.",
      "Connection refused by Provider B upstream node.",
      "TLS handshake timeout connecting to Provider B.",
    ],
    "Provider C": [
      "Invalid API signature response from Provider C (HTTP 401).",
      "Read timed out after 10s querying Provider C.",
      "Upstream status endpoint returned HTTP 503 Service Unavailable.",
    ],
  };

  const DEFAULT_ERRORS = [
    "Temporary communication timeout with provider API.",
    "Upstream provider returned an unexpected error response.",
  ];

  const STATUS_LABELS = {
    pending: "Pending",
    processing: "Processing",
    completed: "Completed",
    partial: "Partial",
    canceled: "Canceled",
  };

  let sessionSequence = 16;

  function delay(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
  }

  function randomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
  }

  function pickError(provider, order) {
    const pool = PROVIDER_ERRORS[provider] || DEFAULT_ERRORS;
    const base = pool[randomInt(0, pool.length - 1)];
    if (order && order.providerOrderId && base.includes("HTTP 404")) {
      return `Order reference ${order.providerOrderId} returned HTTP 404 from ${provider}.`;
    }
    return base;
  }

  function formatSessionId(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, "0");
    const d = String(dateObj.getDate()).padStart(2, "0");
    const seq = String(sessionSequence++).padStart(3, "0");
    return `SYNC-${y}${m}${d}-${seq}`;
  }

  function nextOrderStatus(current) {
    if (current === "pending") return "processing";
    if (current === "processing") {
      return Math.random() < 0.78 ? "completed" : "partial";
    }
    return current;
  }

  /**
   * Simulate checking a single existing order against its assigned provider.
   *
   * @param {object} order
   * @param {{ isRetry?: boolean }} options
   * @returns {Promise<object>}
   */
  async function syncSingleOrder(order, options = {}) {
    const isRetry = Boolean(options.isRetry);
    await delay(randomInt(420, 920));

    const attemptAt = new Date().toISOString();
    const prevStatus = order.orderStatus;

    // Realistic outcome distribution:
    // - On retries or previously failed orders, give higher chance to recover
    // - Terminal orders (completed/canceled) mostly return unchanged unless sync failed
    let failChance = 0.22;
    if (isRetry) failChance = 0.14;
    if (order.syncStatus === "sync_failed" && !isRetry) failChance = 0.3;

    const roll = Math.random();

    if (roll < failChance) {
      const error = pickError(order.provider, order);
      return {
        orderId: order.id,
        provider: order.provider,
        providerOrderId: order.providerOrderId,
        outcome: "failed",
        previousStatus: prevStatus,
        newStatus: prevStatus, // NEVER overwrite customer order status on sync failure
        syncStatus: "sync_failed",
        attemptAt,
        error,
        message: `Sync failed; order status preserved as ${STATUS_LABELS[prevStatus] || prevStatus}.`,
        timelineEvent: null,
      };
    }

    const canAdvance = prevStatus === "pending" || prevStatus === "processing";
    const updateChance = canAdvance ? 0.52 : 0;

    if (Math.random() < updateChance) {
      const newStatus = nextOrderStatus(prevStatus);
      const prevLabel = STATUS_LABELS[prevStatus] || prevStatus;
      const newLabel = STATUS_LABELS[newStatus] || newStatus;

      return {
        orderId: order.id,
        provider: order.provider,
        providerOrderId: order.providerOrderId,
        outcome: "updated",
        previousStatus: prevStatus,
        newStatus,
        syncStatus: "synced",
        attemptAt,
        error: null,
        message: `Status updated from ${prevLabel} to ${newLabel}.`,
        timelineEvent: {
          type: "status_changed",
          title: "Order Status Changed",
          description: `${order.provider} reported status ${newLabel} (previously ${prevLabel}).`,
          timestamp: attemptAt,
        },
      };
    }

    const label = STATUS_LABELS[prevStatus] || prevStatus;
    return {
      orderId: order.id,
      provider: order.provider,
      providerOrderId: order.providerOrderId,
      outcome: "unchanged",
      previousStatus: prevStatus,
      newStatus: prevStatus,
      syncStatus: "synced",
      attemptAt,
      error: null,
      message: `Confirmed ${label} with no status change.`,
      timelineEvent: null,
    };
  }

  /**
   * Group selected orders by provider dynamically.
   *
   * @param {Array<object>} orders
   * @returns {Array<{ provider: string, orders: Array<object> }>}
   */
  function groupByProvider(orders) {
    const map = new Map();
    orders.forEach((order) => {
      const key = order.provider || "Unknown Provider";
      if (!map.has(key)) {
        map.set(key, []);
      }
      map.get(key).push(order);
    });

    return Array.from(map.entries()).map(([provider, list]) => ({
      provider,
      orders: list,
    }));
  }

  /**
   * Run a simulated bulk status check for explicitly selected orders only.
   * Processes each provider group independently and emits live progress.
   *
   * @param {{
   *   orders: Array<object>,
   *   isRetry?: boolean,
   *   onProgress?: (stats: object) => void,
   *   onProviderProgress?: (provStats: object) => void,
   *   onOrderResult?: (result: object) => void,
   * }} params
   * @returns {Promise<object>} Permanent sync history session record
   */
  async function runBulkSync({
    orders,
    isRetry = false,
    onProgress,
    onProviderProgress,
    onOrderResult,
  }) {
    const groups = groupByProvider(orders);
    const totalOrders = orders.length;

    const overall = {
      processed: 0,
      total: totalOrders,
      updated: 0,
      unchanged: 0,
      failed: 0,
    };

    const providerState = new Map();
    groups.forEach((g) => {
      const entry = {
        provider: g.provider,
        processed: 0,
        total: g.orders.length,
        updated: 0,
        unchanged: 0,
        failed: 0,
        error: null,
        status: "running",
      };
      providerState.set(g.provider, entry);
      if (typeof onProviderProgress === "function") {
        onProviderProgress({ ...entry });
      }
    });

    const items = [];

    // Run provider queues concurrently to mirror real multi-provider syncing
    await Promise.all(
      groups.map(async (group) => {
        const pStats = providerState.get(group.provider);
        for (const order of group.orders) {
          const result = await syncSingleOrder(order, { isRetry });
          items.push(result);

          pStats.processed += 1;
          overall.processed += 1;

          if (result.outcome === "updated") {
            pStats.updated += 1;
            overall.updated += 1;
          } else if (result.outcome === "unchanged") {
            pStats.unchanged += 1;
            overall.unchanged += 1;
          } else {
            pStats.failed += 1;
            overall.failed += 1;
            pStats.error = result.error;
          }

          if (pStats.processed >= pStats.total) {
            pStats.status = pStats.failed === pStats.total ? "failed" : pStats.failed > 0 ? "partial" : "done";
          }

          if (typeof onOrderResult === "function") {
            onOrderResult(result);
          }
          if (typeof onProviderProgress === "function") {
            onProviderProgress({ ...pStats });
          }
          if (typeof onProgress === "function") {
            onProgress({ ...overall });
          }
        }
      })
    );

    const now = new Date();
    let sessionResult = "completed";
    if (overall.failed === totalOrders && totalOrders > 0) {
      sessionResult = "failed";
    } else if (overall.failed > 0) {
      sessionResult = "partially_failed";
    }

    const providerBreakdown = Array.from(providerState.values()).map((p) => ({
      provider: p.provider,
      total: p.total,
      updated: p.updated,
      unchanged: p.unchanged,
      failed: p.failed,
      error: p.failed > 0 ? p.error : null,
    }));

    return {
      sessionId: formatSessionId(now),
      date: now.toISOString(),
      result: sessionResult,
      successCount: overall.updated,
      unchangedCount: overall.unchanged,
      failedCount: overall.failed,
      totalOrders,
      providers: groups.map((g) => g.provider),
      providerBreakdown,
      items,
    };
  }

  window.RGAdminOrdersSync = Object.freeze({
    syncSingleOrder,
    groupByProvider,
    runBulkSync,
    STATUS_LABELS: Object.freeze({ ...STATUS_LABELS }),
  });
})();
