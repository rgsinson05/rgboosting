/**
 * Page-scoped provider state. The source supplies public records, never API
 * credentials. Only the dashboard backend can confirm a new or reactivated provider.
 */
(() => {
  "use strict";

  const source = window.RGAdminProvidersSource;
  const isPreview = source.isPreview !== false;
  const pendingChecks = new Set();
  let records = new Map();
  let state = "loading";
  let render;
  let unsubscribe;
  let generation = 0;
  let retryTimer;
  let retryMs = 1000;

  function get(id) {
    const provider = records.get(id);
    return provider && pendingChecks.has(id) ? { ...provider, connectionStatus: "checking" } : provider;
  }

  function list() {
    return Array.from(records.keys(), get).sort((a, b) => Date.parse(b.dateAdded) - Date.parse(a.dateAdded));
  }

  function cooldown(provider) {
    const completed = Date.parse(provider.lastConnectionTest?.completedAt) || 0;
    const available = Math.max(completed + 3000, Date.parse(provider.manualAvailableAt) || 0);
    return Math.max(0, Math.ceil((available - Date.now()) / 1000));
  }

  // Snapshots and push events may include already grouped, display-safe backend
  // notifications. The existing Notifications store owns IDs, deduplication and badges.
  function receive({ providers, provider, notifications }) {
    if (Array.isArray(providers)) records = new Map(providers.map((item) => [item.id, item]));
    if (provider) records.set(provider.id, provider);
    if (notifications?.length) {
      window.RGAdminNotificationsStore.mergeIncomingNotifications(notifications.map((item) => ({
        ...item, providerName: item.providerName || records.get(item.providerId)?.name,
      })));
    }
  }

  function stop() {
    generation += 1;
    clearTimeout(retryTimer);
    unsubscribe?.();
    unsubscribe = null;
  }

  function disconnected() {
    // A dashboard transport failure says nothing about a provider's API.
    stop();
    retryTimer = setTimeout(connect, retryMs);
    retryMs = Math.min(30000, retryMs * 2);
  }

  async function connect() {
    stop();
    const current = generation;
    let backlog = [];
    try {
      // Subscribe before taking the snapshot so changes during resync are not lost.
      unsubscribe = source.subscribe((event) => {
        if (current !== generation) return;
        if (backlog) {
          backlog.push(event);
        } else {
          receive(event);
          render(event.providers ? undefined : event.provider?.id);
        }
      }, () => {
        if (current === generation) disconnected();
      });
      const snapshot = await source.load();
      if (current !== generation) return;
      if (!Array.isArray(snapshot.providers)) throw new Error();
      receive(snapshot);
      backlog.forEach(receive);
      backlog = null;
      retryMs = 1000;
      state = "ready";
    } catch {
      if (current !== generation) return;
      if (state === "ready") {
        disconnected();
        return;
      }
      stop();
      state = "error";
    }
    render();
  }

  function start(onChange) {
    render = onChange;
    window.addEventListener("pagehide", stop);
    window.addEventListener("pageshow", (event) => {
      if (event.persisted) connect();
    });
    window.addEventListener("online", connect);
    connect();
  }

  function retry() {
    state = "loading";
    render();
    connect();
  }

  async function add(credentials) {
    // Do not even pass the form values to the preview adapter.
    const result = await (isPreview ? source.add() : source.add(credentials));
    if (result.error) return { error: result.error };
    if (isPreview) return { preview: true };
    const provider = result.provider;
    if (result.confirmed !== true || !provider?.id || provider.connectionStatus !== "connected") {
      return { error: "unknown" };
    }
    records.set(provider.id, provider);
    render();
    return { confirmed: true };
  }

  async function run(id, action) {
    const provider = get(id);
    const checking = action !== "deactivate";
    if (!provider || (checking && (provider.connectionStatus === "checking" || cooldown(provider)))) {
      return { error: "busy" };
    }
    if (checking) {
      pendingChecks.add(id);
      render(id);
    }
    try {
      const result = action === "test" ? await source.test(id) : await source.setActive(id, action === "activate");
      // The preview adapter publishes its own temporary changes. Live results
      // require a confirmed record, including when a completed test found an issue.
      const { provider: updated, error, confirmed } = result;
      if (isPreview) return error ? { error } : { preview: true };
      if (confirmed !== true || updated?.id !== id) return { error: error || "unknown" };
      if (action === "activate" && updated.providerStatus === "active"
        && (error || updated.connectionStatus !== "connected")) return { error: error || "unknown" };
      if (action === "deactivate" && (error || updated.providerStatus !== "inactive")) return { error: "unknown" };
      records.set(id, updated);
      if (error) return { error };
      if (action === "activate" && updated.providerStatus !== "active") return { error: "unknown" };
      return { confirmed: true };
    } finally {
      if (checking) pendingChecks.delete(id);
      render(id);
    }
  }

  window.RGAdminProvidersStore = Object.freeze({
    isPreview, start, retry, list, get, cooldown, add, run,
    get state() { return state; },
    activity: (id, filter, cursor) => source.activity(id, { filter, cursor, limit: 10 }),
  });
})();
