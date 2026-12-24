/**
 * Providers preview adapter. Replace this script with the dashboard data source.
 * All records, timers and changes are local to this document. No credentials,
 * requests, storage, notification generation or live test results belong here.
 */
(() => {
  "use strict";

  const scenario = new URLSearchParams(location.search).get("preview");
  const now = Date.now();
  const interval = 5 * 60 * 1000;
  const iso = (ms) => new Date(ms).toISOString();
  const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
  const names = new Map(window.RG_ADMIN_NOTIFICATIONS_DATA.providers.map(({ id, name }) => [id, name]));
  const records = new Map();
  const edits = new Map();
  let publish = null;
  let firstLoad = true;
  let firstActivity = true;
  let firstAdd = true;

  const samples = [
    { id: "bulkprovider", linked: 126, amount: 2450.75, currency: "PHP" },
    { id: "provider-c", linked: 42, issue: true, balance: "unavailable" },
    { id: "provider-b", linked: 81, amount: 156.4, currency: "USD", manual: true },
    { id: "provider-d", linked: 17, inactive: true, balance: "unsupported" },
    { id: "p-105", name: "Atlas Social", linked: 0, balance: "unchecked", noHistory: true },
    { id: "p-106", name: "Reach Studio", linked: 63, inactive: true, issue: true, balance: "unavailable" },
    { id: "p-107", name: "Social Harbor", linked: 25, amount: 78.6, currency: "EUR" },
    { id: "p-108", name: "Echo Panel", linked: 38, balance: "unsupported" },
    { id: "p-109", name: "Northline Media", linked: 15, issue: true, balance: "unavailable", manual: true },
    { id: "p-110", name: "Orbit Social", linked: 22, amount: 0, currency: "USD" },
    { id: "p-111", name: "Relay Reach", linked: 9, balance: "unchecked" },
    { id: "p-112", name: "Signal Panel", linked: 8, inactive: true, amount: 1250, currency: "PHP" },
    { id: "p-113", name: "Summit Media", linked: 31, balance: "unsupported" },
    { id: "p-114", name: "Pulse Network", linked: 72, amount: 185.04, currency: "EUR" },
    { id: "p-115", name: "Bright Social", linked: 14, amount: 94, currency: "USD" },
  ];

  if (scenario !== "empty") {
    samples.forEach((sample, index) => {
      const completed = now - (index * 37000 + 76000) % interval;
      const connectionStatus = sample.issue ? "issue" : "connected";
      records.set(sample.id, {
        id: sample.id,
        name: sample.name || names.get(sample.id),
        providerStatus: sample.inactive ? "inactive" : "active",
        connectionStatus,
        balance: sample.balance ? { status: sample.balance } : {
          status: "supported",
          amount: sample.amount,
          currency: sample.currency,
          updatedAt: iso(now - (index + 1) * 120000),
        },
        lastConnectionTest: sample.noHistory ? null : {
          result: connectionStatus,
          type: sample.manual ? "manual" : "automatic",
          completedAt: iso(completed),
        },
        nextConnectionCheck: iso(completed + interval),
        dateAdded: iso(now - (28 + index * 4) * 86400000),
        linkedServicesCount: sample.linked,
        activityVersion: 0,
      });
    });
  }

  async function load() {
    await wait(250);
    // Opt-in preview scenarios fail only once so Retry can be exercised.
    if (firstLoad && scenario === "error") {
      firstLoad = false;
      throw new Error();
    }
    return { providers: Array.from(records.values()) };
  }

  function update(id, fields, event) {
    const provider = { ...records.get(id), ...fields };
    if (event) {
      provider.activityVersion += 1;
      const recent = edits.get(id) || [];
      recent.unshift({ ...event, providerId: id, id: `${id}-preview-${provider.activityVersion}`, timestamp: iso(Date.now()) });
      edits.set(id, recent);
    }
    records.set(id, provider);
    publish?.({ provider });
    return provider;
  }

  async function check(id, type) {
    const before = records.get(id);
    if (before.connectionStatus === "checking" || Date.parse(before.manualAvailableAt) > Date.now()) {
      return { error: "busy" };
    }
    update(id, { connectionStatus: "checking" });
    await wait(1300);

    // A simulation cannot overwrite the last completed result or establish connectivity.
    const finished = Date.now();
    const next = Date.parse(before.nextConnectionCheck);
    const provider = update(id, {
      connectionStatus: before.connectionStatus,
      nextConnectionCheck: next > finished ? before.nextConnectionCheck : iso(next + (1 + Math.floor((finished - next) / interval)) * interval),
      manualAvailableAt: iso(finished + 3000),
    }, type === "manual" ? {
      eventType: "manual", title: "Manual connection test", status: "preview",
      description: "Preview only. No request was sent and the last known result was kept.",
    } : null);
    return { preview: true, provider };
  }

  function subscribe(onUpdate) {
    publish = onUpdate;
    const timer = setInterval(() => {
      if (document.hidden) return;
      for (const provider of records.values()) {
        if (provider.connectionStatus !== "checking" && Date.parse(provider.nextConnectionCheck) <= Date.now()) {
          check(provider.id, "automatic");
        }
      }
    }, 1000);
    return () => {
      clearInterval(timer);
      publish = null;
    };
  }

  async function add() {
    await wait(1200);
    const failures = ["authentication", "unauthorized", "timeout", "network", "restricted", "malformed", "unknown"];
    if (firstAdd && failures.includes(scenario)) {
      firstAdd = false;
      return { error: scenario };
    }
    return { preview: true };
  }

  async function setActive(id, active) {
    if (active) return check(id, "reactivation");
    await wait(550);
    const provider = update(id, { providerStatus: "inactive" }, {
      eventType: "control", title: "Provider deactivated", status: "preview",
      description: "Deactivated in this preview. No live services or customer orders were changed.",
    });
    return { preview: true, provider };
  }

  const manualIssue = { eventType: "manual", title: "Manual connection test", status: "issue", description: "The connection issue persisted during a manual check." };
  const manualSuccess = { eventType: "manual", title: "Manual connection test", status: "connected", description: "The provider responded to a manual check." };
  const history = [
    { eventType: "connection", title: "Connection recovered", status: "connected", description: "The provider API started responding again." },
    manualIssue,
    { eventType: "connection", title: "Connection issue detected", status: "issue", description: "The provider API did not respond to a connection check." },
    manualSuccess,
    { eventType: "configuration", title: "Provider configuration changed", description: "API settings were updated and a new connection check was requested." },
  ];

  // Generate only the requested page, not an array of every provider's history.
  async function activity(id, { filter, cursor, limit }) {
    await wait(220);
    if (firstActivity && scenario === "activity-error") {
      firstActivity = false;
      throw new Error();
    }
    const recent = [...(edits.get(id) || [])];
    const test = records.get(id).lastConnectionTest;
    if (test?.type === "manual") {
      const event = test.result === "issue" ? manualIssue : manualSuccess;
      recent.push({ ...event, id: `${id}-last-manual`, providerId: id, timestamp: test.completedAt });
    }
    const size = recent.length + (test ? 27 : 0);
    const items = [];
    for (let i = cursor || 0; i < size; i += 1) {
      const n = i - recent.length;
      const entry = recent[i] || history[(n + (test.result === "issue" ? 2 : 0)) % history.length];
      if (filter !== "all" && filter !== entry.eventType) continue;
      if (items.length === limit) return { items, nextCursor: i };
      items.push(recent[i] || {
        ...entry, providerId: id, id: `${id}-history-${n}`,
        timestamp: iso(now - (n + 1) * 43200000),
      });
    }
    return { items, nextCursor: null };
  }

  window.RGAdminProvidersSource = Object.freeze({
    isPreview: true, load, subscribe, activity, add, test: (id) => check(id, "manual"), setActive,
  });
})();
