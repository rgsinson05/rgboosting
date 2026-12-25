/**
 * RG Boosting — Centralized Mock Transactions Data for Admin Users Management.
 *
 * FRONTEND-ONLY MOCK DATA:
 * Single source of truth consumed by the User Details -> Transactions tab
 * (statistics, table, search, pagination, and Transaction Details modal).
 *
 * Only successful, completed wallet balance movements are included.
 * Pending/failed deposit requests are excluded by design (in production,
 * transactions are recorded only after admin Telegram verification credits
 * the customer's wallet).
 *
 * Structured so a future PHP/MySQL API can replace this source without
 * rewriting the UI.
 */
(() => {
  "use strict";

  const TYPE_META = Object.freeze({
    deposit: { label: "Deposit", direction: "credit" },
    order_payment: { label: "Order Payment", direction: "debit" },
    refund: { label: "Refund", direction: "credit" },
    admin_credit: { label: "Admin Credit", direction: "credit" },
    admin_debit: { label: "Admin Debit", direction: "debit" },
  });

  const FILTER_KEYS = ["all", "credits", "debits", "refunds"];

  const FILTER_TYPES = Object.freeze({
    all: null,
    credits: new Set(["deposit", "refund", "admin_credit"]),
    debits: new Set(["order_payment", "admin_debit"]),
    refunds: new Set(["refund"]),
  });

  const ORDER_PRICES = Object.freeze({
    "SRV-101": 180.0,
    "SRV-102": 95.0,
    "SRV-103": 68.5,
    "SRV-104": 145.0,
    "SRV-105": 155.0,
    "SRV-106": 72.25,
    "SRV-107": 120.0,
    "SRV-108": 64.0,
    "SRV-109": 325.0,
    "SRV-110": 199.0,
    "SRV-111": 110.5,
    "SRV-112": 135.0,
  });

  const DEPOSIT_AMOUNTS = [250, 350, 500, 750, 1000, 1500, 2000];
  const ADMIN_CREDIT_AMOUNTS = [50, 100, 125.5, 150, 200, 250];
  const ADMIN_DEBIT_AMOUNTS = [25, 45.5, 50, 75, 100];

  let initialized = false;
  let allTransactions = [];
  const transactionsByUser = new Map();

  function roundCurrency(value) {
    return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
  }

  function formatOrderRef(orderId) {
    if (!orderId) return "";
    const trimmed = String(orderId).trim();
    return trimmed.startsWith("#") ? trimmed : `#${trimmed}`;
  }

  /**
   * Derive the automatic transaction description from the record itself.
   */
  function getDescription(transaction) {
    if (!transaction) return "";
    const orderRef = formatOrderRef(transaction.orderId);
    switch (transaction.type) {
      case "deposit":
        return "Wallet deposit via GCash";
      case "order_payment":
        return orderRef ? `Payment for Order ${orderRef}` : "Payment for Order";
      case "refund":
        return orderRef ? `Refund for Order ${orderRef}` : "Refund for Order";
      case "admin_credit":
        return "Wallet credited by admin";
      case "admin_debit":
        return "Wallet deducted by admin";
      default:
        return "";
    }
  }

  function isCreditType(type) {
    return Boolean(TYPE_META[type] && TYPE_META[type].direction === "credit");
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
      for (const user of result.items) {
        collected.push(user);
      }
      totalPages = Math.max(1, Number(result.pages) || 1);
      page += 1;
    } while (page <= totalPages);

    return collected;
  }

  function buildCustomerEvents(user, orders) {
    const events = [];
    const nowMs = Date.now();
    const regMs = Date.parse(user.registrationDate) || nowMs - 30 * 86400000;
    const numericId = Number(user.id) || 100;

    // Sort customer orders oldest -> newest for chronological wallet ledger flow.
    const chronoOrders = orders
      .slice()
      .sort((a, b) => Date.parse(a.orderDate) - Date.parse(b.orderDate));

    // Customer with zero orders: single opening GCash deposit.
    // Demonstrates credits-only ledger (no debits, no refunds empty states).
    if (chronoOrders.length === 0) {
      const openingDeposit = Math.max(155, roundCurrency(user.walletBalance || 155));
      events.push({
        userId: user.userId,
        type: "deposit",
        amount: openingDeposit,
        orderId: null,
        paymentMethod: "GCash",
        createdAtMs: Math.min(nowMs, regMs + 15 * 60000),
      });
      return events;
    }

    // Track simulated balance while constructing events so every debit stays valid.
    const firstOrderMs = Date.parse(chronoOrders[0].orderDate) || regMs + 3600000;
    const openingMs = Math.max(regMs + 60000, firstOrderMs - 45 * 60000);
    const openingAmount = DEPOSIT_AMOUNTS[(numericId + 2) % DEPOSIT_AMOUNTS.length];
    let simulatedBalance = openingAmount;

    events.push({
      userId: user.userId,
      type: "deposit",
      amount: openingAmount,
      orderId: null,
      paymentMethod: "GCash",
      createdAtMs: Math.min(nowMs, openingMs),
    });

    // Cap ledger window for very large accounts so mock data stays crisp while
    // still delivering rich multi-page pagination (up to ~35–45 records per power user).
    const maxOrdersToMirror = chronoOrders.length > 22 ? 18 : chronoOrders.length;
    const orderSlice = chronoOrders.slice(chronoOrders.length - maxOrdersToMirror);

    // Ensure opening balance is positioned before the mirrored order window.
    if (orderSlice.length < chronoOrders.length) {
      const sliceStartMs = Date.parse(orderSlice[0].orderDate) || openingMs;
      events[0].createdAtMs = Math.max(regMs + 60000, sliceStartMs - 60 * 60000);
    }

    for (let i = 0; i < orderSlice.length; i += 1) {
      const order = orderSlice[i];
      const orderMs = Date.parse(order.orderDate) || (openingMs + (i + 1) * 3600000);
      const basePrice = ORDER_PRICES[order.serviceId] || 120.0;
      const qtyFactor = Math.min(4, Math.max(1, Math.round((Number(order.quantity) || 1000) / 5000)));
      const orderCost = roundCurrency(basePrice * (qtyFactor === 1 ? 1 : 1 + (qtyFactor - 1) * 0.5));

      // Top up wallet via GCash before debit if balance would fall short.
      if (simulatedBalance < orderCost + 50) {
        const needed = Math.ceil((orderCost + 250 - simulatedBalance) / 250) * 250;
        const depositAmount = roundCurrency(Math.max(500, needed));
        const depositMs = Math.max(regMs + 120000, orderMs - 20 * 60000);
        events.push({
          userId: user.userId,
          type: "deposit",
          amount: depositAmount,
          orderId: null,
          paymentMethod: "GCash",
          createdAtMs: Math.min(nowMs, depositMs),
        });
        simulatedBalance = roundCurrency(simulatedBalance + depositAmount);
      }

      // Order payment debit tied to valid Order ID.
      events.push({
        userId: user.userId,
        type: "order_payment",
        amount: orderCost,
        orderId: order.orderId,
        paymentMethod: null,
        createdAtMs: Math.min(nowMs, orderMs),
      });
      simulatedBalance = roundCurrency(simulatedBalance - orderCost);

      // Cancelled orders receive a full wallet refund tied to the same Order ID.
      if (order.status === "cancelled") {
        const updatedMs = Date.parse(order.lastUpdated) || (orderMs + 60 * 60000);
        events.push({
          userId: user.userId,
          type: "refund",
          amount: orderCost,
          orderId: order.orderId,
          paymentMethod: null,
          createdAtMs: Math.min(nowMs, Math.max(orderMs + 5 * 60000, updatedMs)),
        });
        simulatedBalance = roundCurrency(simulatedBalance + orderCost);
      }

      // Periodic admin adjustments for accounts with enough history (all 5 types represented).
      if (orderSlice.length >= 6 && i === 2) {
        const creditAmt = ADMIN_CREDIT_AMOUNTS[(numericId + i) % ADMIN_CREDIT_AMOUNTS.length];
        const creditMs = Math.min(nowMs, orderMs + 15 * 60000);
        events.push({
          userId: user.userId,
          type: "admin_credit",
          amount: roundCurrency(creditAmt),
          orderId: null,
          paymentMethod: null,
          createdAtMs: creditMs,
        });
        simulatedBalance = roundCurrency(simulatedBalance + creditAmt);
      }

      if (orderSlice.length >= 8 && i === orderSlice.length - 3) {
        const debitCandidate = ADMIN_DEBIT_AMOUNTS[(numericId + i) % ADMIN_DEBIT_AMOUNTS.length];
        const debitAmt = roundCurrency(Math.min(debitCandidate, Math.max(25, simulatedBalance - 25)));
        if (simulatedBalance >= debitAmt) {
          const debitMs = Math.min(nowMs, orderMs + 25 * 60000);
          events.push({
            userId: user.userId,
            type: "admin_debit",
            amount: debitAmt,
            orderId: null,
            paymentMethod: null,
            createdAtMs: debitMs,
          });
          simulatedBalance = roundCurrency(simulatedBalance - debitAmt);
        }
      }

      // Second admin credit on longer histories for balanced variety.
      if (orderSlice.length >= 14 && i === Math.floor(orderSlice.length / 2)) {
        const bonusAmt = ADMIN_CREDIT_AMOUNTS[(numericId + 3) % ADMIN_CREDIT_AMOUNTS.length];
        const bonusMs = Math.min(nowMs, orderMs + 30 * 60000);
        events.push({
          userId: user.userId,
          type: "admin_credit",
          amount: roundCurrency(bonusAmt),
          orderId: null,
          paymentMethod: null,
          createdAtMs: bonusMs,
        });
        simulatedBalance = roundCurrency(simulatedBalance + bonusAmt);
      }
    }

    return events;
  }

  function ensureInitialized() {
    if (initialized) return;
    initialized = true;

    const users = collectAllUsers();
    const ordersSource = window.RGAdminUserOrdersSource;
    const rawGlobal = [];

    for (const user of users) {
      const orders = ordersSource && typeof ordersSource.getByUserId === "function"
        ? ordersSource.getByUserId(user.userId)
        : [];

      const events = buildCustomerEvents(user, orders);
      events.sort((a, b) => a.createdAtMs - b.createdAtMs);

      // Compute strictly consistent running wallet balance for this customer.
      let runningBalance = 0;
      for (const event of events) {
        const amount = roundCurrency(Math.abs(event.amount));
        const delta = isCreditType(event.type) ? amount : -amount;
        const balanceBefore = runningBalance;
        const balanceAfter = roundCurrency(balanceBefore + delta);
        runningBalance = balanceAfter;

        rawGlobal.push({
          userId: event.userId,
          type: event.type,
          amount,
          signedAmount: delta,
          direction: isCreditType(event.type) ? "credit" : "debit",
          orderId: event.orderId || null,
          paymentMethod: event.type === "deposit" ? "GCash" : null,
          balanceBefore,
          balanceAfter,
          createdAt: new Date(event.createdAtMs).toISOString(),
          createdAtMs: event.createdAtMs,
        });
      }
    }

    // Assign globally unique sequential Transaction IDs (oldest -> newest).
    rawGlobal.sort((a, b) => a.createdAtMs - b.createdAtMs);
    allTransactions = rawGlobal.map((record, index) => {
      const transactionId = `TXN-${10001 + index}`;
      const enriched = {
        transactionId,
        userId: record.userId,
        type: record.type,
        amount: record.amount,
        signedAmount: record.signedAmount,
        direction: record.direction,
        orderId: record.orderId,
        paymentMethod: record.paymentMethod,
        balanceBefore: record.balanceBefore,
        balanceAfter: record.balanceAfter,
        createdAt: record.createdAt,
        description: getDescription(record),
      };
      return Object.freeze(enriched);
    });

    // Store newest-first globally and per customer.
    allTransactions.reverse();
    transactionsByUser.clear();
    for (const txn of allTransactions) {
      let list = transactionsByUser.get(txn.userId);
      if (!list) {
        list = [];
        transactionsByUser.set(txn.userId, list);
      }
      list.push(txn);
    }
  }

  function getAll() {
    ensureInitialized();
    return allTransactions.slice();
  }

  function getByUserId(userId) {
    ensureInitialized();
    if (!userId) return [];
    return (transactionsByUser.get(userId) || []).slice();
  }

  function getTransactionById(userId, transactionId) {
    ensureInitialized();
    const list = transactionsByUser.get(userId) || [];
    return list.find((txn) => txn.transactionId === transactionId) || null;
  }

  /**
   * Calculate statistics across the customer's COMPLETE transaction history,
   * independently of active search or card filter.
   */
  function getStatsByUserId(userId) {
    ensureInitialized();
    const list = transactionsByUser.get(userId) || [];
    let totalCredits = 0;
    let totalDebits = 0;
    let totalRefunds = 0;

    for (const txn of list) {
      if (txn.type === "deposit" || txn.type === "refund" || txn.type === "admin_credit") {
        totalCredits = roundCurrency(totalCredits + txn.amount);
      }
      if (txn.type === "order_payment" || txn.type === "admin_debit") {
        totalDebits = roundCurrency(totalDebits + txn.amount);
      }
      if (txn.type === "refund") {
        totalRefunds = roundCurrency(totalRefunds + txn.amount);
      }
    }

    return {
      totalTransactions: list.length,
      totalCredits,
      totalDebits,
      totalRefunds,
    };
  }

  /**
   * Filter and paginate transactions for a specific customer.
   * Search strictly checks Transaction ID only (partial, case-insensitive).
   */
  function query({ userId, filter = "all", search = "", page = 1, pageSize = 10 }) {
    ensureInitialized();
    const customerTxns = transactionsByUser.get(userId) || [];
    const stats = getStatsByUserId(userId);
    const activeFilter = FILTER_KEYS.includes(filter) ? filter : "all";
    const allowedTypes = FILTER_TYPES[activeFilter];
    const term = String(search || "").trim().toLowerCase();

    const filtered = customerTxns.filter((txn) => {
      if (allowedTypes && !allowedTypes.has(txn.type)) {
        return false;
      }
      if (term) {
        return txn.transactionId.toLowerCase().includes(term);
      }
      return true;
    });

    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    const currentPage = Math.max(1, Math.min(Math.trunc(Number(page)) || 1, totalPages));
    const start = (currentPage - 1) * pageSize;

    return {
      stats,
      items: filtered.slice(start, start + pageSize),
      total,
      page: currentPage,
      pages: totalPages,
      start,
      pageSize,
    };
  }

  window.RGAdminUserTransactionsSource = Object.freeze({
    TYPE_META,
    getDescription,
    getAll,
    getByUserId,
    getTransactionById,
    getStatsByUserId,
    query,
  });
})();
