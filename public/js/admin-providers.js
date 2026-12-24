/** RG Boosting admin providers. The dashboard source owns all provider records. */
(() => {
  "use strict";

  const store = window.RGAdminProvidersStore;
  const $ = (id) => document.getElementById(id);
  const pageSize = 10;
  let filter = "all";
  let page = 1;
  let providerId = new URLSearchParams(location.search).get("id");
  let listScroll = 0;
  let clock;
  let controls;
  let activity;

  const statuses = {
    active: ["Active", "adm-status-completed"],
    inactive: ["Inactive", "adm-status-pending"],
    connected: ["Connected", "ap-connected", "CircleCheck"],
    issue: ["Connection Issue", "adm-status-cancelled", "CircleAlert"],
    checking: ["Checking", "adm-status-in_progress", "LoaderCircle"],
    preview: ["Preview", "adm-status-pending"],
  };
  const dateFormat = new Intl.DateTimeFormat("en-US", { dateStyle: "medium", timeStyle: "short" });

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  }

  function icon(name) {
    const node = window.lucide.createElement(window.lucide.icons[name]);
    node.setAttribute("aria-hidden", "true");
    if (name === "LoaderCircle") node.classList.add("ap-spin");
    return node;
  }

  function badge(status) {
    const [label, tone, symbol] = statuses[status];
    const node = el("span", `adm-status-badge ${tone}`);
    node.append(symbol ? icon(symbol) : el("span", "adm-status-dot"), label);
    return node;
  }

  function time(iso) {
    const timestamp = Date.parse(iso);
    if (!Number.isFinite(timestamp)) return el("span", "", "Unavailable");
    const node = el("time", "", dateFormat.format(timestamp));
    node.dateTime = iso;
    return node;
  }

  function balanceText(balance) {
    if (balance?.status === "unsupported") return "Not Supported";
    if (balance?.status === "unchecked") return "Not Checked Yet";
    if (balance?.status !== "supported" || !Number.isFinite(balance.amount) || !balance.currency) return "Unavailable";
    // Intl currency formatting accepts only three-letter codes.
    if (!/^[a-z]{3}$/i.test(balance.currency)) return `${balance.currency} ${balance.amount}`;
    return balance.amount.toLocaleString("en-US", {
      style: "currency", currency: balance.currency, currencyDisplay: "code",
    });
  }

  function providerUrl(id) {
    const url = new URL(location.href);
    if (id == null) url.searchParams.delete("id");
    else url.searchParams.set("id", id);
    url.hash = "";
    return url;
  }

  function providerRow(provider) {
    const row = el("tr");
    const manage = el("a", "btn btn-glass an-btn-sm ap-manage", "Manage");
    manage.href = providerUrl(provider.id);
    manage.dataset.providerId = provider.id;
    manage.setAttribute("aria-label", `Manage ${provider.name}`);
    manage.append(icon("ChevronRight"));

    const test = provider.lastConnectionTest;
    const values = [
      el("strong", "ap-name", provider.name),
      badge(provider.providerStatus),
      badge(provider.connectionStatus),
      el("span", provider.balance?.status === "supported" ? "ap-amount" : "", balanceText(provider.balance)),
      test ? time(test.completedAt) : "Not Tested Yet",
      manage,
    ];
    const columns = $("ap-rows").parentElement.tHead.rows[0].cells;
    values.forEach((value, i) => {
      const cell = row.insertCell();
      cell.dataset.label = columns[i].textContent;
      cell.append(value);
    });
    return row;
  }

  function matches(provider, key) {
    if (key === "issue") return provider.connectionStatus === "issue";
    return key === "all" || provider.providerStatus === key;
  }

  function renderList() {
    const ready = store.state === "ready";
    const all = store.list();
    const query = $("ap-search").value.trim().toLowerCase();
    const filtered = all.filter((p) => matches(p, filter) && p.name.toLowerCase().includes(query));
    const total = filtered.length;
    const pages = Math.max(1, Math.ceil(total / pageSize));
    page = Math.min(pages, Math.max(1, page));
    const start = (page - 1) * pageSize;

    document.querySelectorAll("[data-ap-count]").forEach((card) => {
      const value = all.filter((p) => matches(p, card.dataset.apCount)).length;
      card.textContent = ready ? value.toLocaleString("en-US") : "\u2013";
    });
    document.querySelectorAll("[data-ap-filter]").forEach((button) => {
      const selected = button.dataset.apFilter === filter;
      button.classList.toggle("is-active", selected);
      button.setAttribute("aria-pressed", String(selected));
    });
    $("ap-clear").hidden = !$("ap-search").value;
    $("ap-add").disabled = !ready;
    $("ap-list-loading").hidden = store.state !== "loading";
    $("ap-list-error").hidden = store.state !== "error";
    $("ap-empty").hidden = !ready || all.length > 0;
    $("ap-no-match").hidden = !ready || all.length === 0 || total > 0;
    $("ap-table").hidden = $("ap-pagination").hidden = !ready || total === 0;
    if (!ready) {
      $("ap-count").textContent = store.state === "loading" ? "Loading providers..." : "Providers unavailable";
      return;
    }

    const range = total ? `${start + 1}-${Math.min(start + pageSize, total)} of ` : "";
    const count = `${range}${total} provider${total === 1 ? "" : "s"}`;
    if ($("ap-count").textContent !== count) $("ap-count").textContent = count;
    $("ap-page-info").textContent = `Page ${page} of ${pages}`;
    $("ap-prev").disabled = page === 1;
    $("ap-next").disabled = page === pages;

    const focusedId = document.activeElement.dataset.providerId;
    const rows = filtered.slice(start, start + pageSize).map(providerRow);
    $("ap-rows").replaceChildren(...rows);
    if (focusedId) {
      const links = Array.from($("ap-rows").querySelectorAll("a"));
      const target = links.find((link) => link.dataset.providerId === focusedId);
      (target || $("ap-search")).focus({ preventScroll: true });
    }
  }

  function resetList() {
    filter = "all";
    page = 1;
    $("ap-search").value = "";
    renderList();
  }

  function initList() {
    document.querySelectorAll("[data-ap-filter]").forEach((button) => {
      button.addEventListener("click", () => {
        if (filter === button.dataset.apFilter) return;
        filter = button.dataset.apFilter;
        page = 1;
        renderList();
      });
    });
    $("ap-search").addEventListener("input", () => {
      page = 1;
      renderList();
    });
    $("ap-clear").addEventListener("click", () => {
      $("ap-search").value = "";
      page = 1;
      renderList();
      $("ap-search").focus();
    });
    $("ap-reset").addEventListener("click", () => {
      resetList();
      $("ap-search").focus();
    });
    function movePage(delta) {
      page += delta;
      renderList();
      $("ap-table").focus({ preventScroll: true });
      $("ap-results").scrollIntoView({ block: "start" });
    }
    $("ap-prev").addEventListener("click", () => movePage(-1));
    $("ap-next").addEventListener("click", () => movePage(1));
  }

  function renderBalance(balance) {
    const note = $("ap-balance-note");
    const value = balanceText(balance);
    $("ap-balance").textContent = value;
    if (balance?.status === "unsupported") {
      note.textContent = "This provider's API does not support balance retrieval.";
    } else if (balance?.status === "unchecked") {
      note.textContent = "";
    } else if (value === "Unavailable") {
      note.textContent = "Balance information is temporarily unavailable.";
    } else {
      note.replaceChildren("Last updated: ", time(balance.updatedAt));
    }
  }

  function updateClock() {
    clearTimeout(clock);
    const provider = store.get(providerId);
    if (!provider || $("ap-overview").hidden || store.state !== "ready") return;
    const remaining = Math.ceil((Date.parse(provider.nextConnectionCheck) - Date.now()) / 1000);
    const checking = provider.connectionStatus === "checking";
    const cooldown = store.cooldown(provider);
    const pad = (value) => String(value).padStart(2, "0");
    $("ap-countdown").textContent = remaining > 0
      ? `${pad(Math.floor(remaining / 60))}:${pad(remaining % 60)}`
      : checking ? "Checking" : "Pending";
    const button = $("ap-test");
    button.disabled = checking || cooldown > 0;
    button.setAttribute("aria-busy", String(checking));
    const label = checking ? "Testing Connection..." : cooldown ? `Test Connection (${cooldown}s)` : "Test Connection";
    if (button.textContent !== label) button.textContent = label;
    controls.updateConfirmation();
    clock = setTimeout(updateClock, 1000);
  }

  function renderDetails() {
    const provider = store.get(providerId);
    const ready = store.state === "ready" && Boolean(provider);
    $("ap-details-loading").hidden = store.state !== "loading";
    $("ap-details-error").hidden = ready || store.state === "loading";
    $("ap-details-content").hidden = !ready;
    if (!ready) return;

    const { name, providerStatus, connectionStatus, dateAdded, balance, lastConnectionTest } = provider;
    $("ap-name").textContent = name;
    $("ap-statuses").replaceChildren(badge(providerStatus), badge(connectionStatus));
    $("ap-added").replaceChildren(time(dateAdded));
    $("ap-connection").replaceChildren(badge(connectionStatus));
    $("ap-connection-note").textContent = {
      issue: "Unable to communicate with the provider API.",
      checking: "A connection check is in progress.",
      connected: "Last known provider API status.",
    }[connectionStatus];
    renderBalance(balance);

    if (lastConnectionTest) {
      $("ap-last-test").replaceChildren(badge(lastConnectionTest.result));
      const type = lastConnectionTest.type === "manual" ? "Manual" : "Automatic";
      $("ap-test-date").replaceChildren(`${type} \u00b7 `, time(lastConnectionTest.completedAt));
    } else {
      $("ap-last-test").replaceChildren(el("span", "ap-card-value", "Not Tested Yet"));
      $("ap-test-date").textContent = "";
    }
    $("ap-monitor-status").replaceChildren(badge(connectionStatus));
    $("ap-next-label").textContent = connectionStatus === "issue" ? "Next automatic retry in" : "Next automatic check in";
    controls.render(provider);
    activity.sync(provider);
    updateClock();
  }

  async function testConnection() {
    const id = providerId;
    const feedback = $("ap-test-feedback");
    feedback.hidden = true;
    try {
      const result = await store.run(id, "test");
      if (providerId !== id || result.confirmed) return;
      feedback.textContent = result.preview
        ? "Preview complete. No request was sent. The last known test result is unchanged."
        : "The test could not be confirmed. Please try again.";
    } catch {
      if (providerId !== id) return;
      feedback.textContent = "The dashboard could not retrieve a test result. Please try again.";
    }
    feedback.hidden = false;
  }

  function activityItem(event) {
    const symbols = { connection: "Radio", manual: "Plug", configuration: "Settings", control: "Power" };
    const item = el("li", "ap-event");
    const marker = el("span", "stat-icon adm-icon-blue");
    marker.append(icon(symbols[event.eventType] || "History"));
    const heading = el("div", "ap-meta");
    heading.append(el("h3", "", event.title));
    if (event.status && Object.hasOwn(statuses, event.status)) heading.append(badge(event.status));
    const body = el("div", "ap-event-body");
    body.append(heading, el("p", "ap-caption", event.description));
    item.append(marker, body, time(event.timestamp));
    return item;
  }

  function initActivity() {
    const timeline = $("ap-timeline");
    const select = $("ap-activity-filter");
    const more = $("ap-load-more");
    const loading = $("ap-activity-loading");
    const empty = $("ap-activity-empty");
    const error = $("ap-activity-error");
    let request = 0;
    let version;
    let loaded = false;
    let cursor = null;

    async function load(reset) {
      const token = ++request;
      if (reset) {
        timeline.replaceChildren();
        cursor = null;
      }
      loading.hidden = false;
      more.hidden = empty.hidden = error.hidden = true;
      try {
        const result = await store.activity(providerId, select.value, cursor);
        if (token !== request) return;
        const items = result.items.slice().sort((a, b) => Date.parse(b.timestamp) - Date.parse(a.timestamp));
        const rows = items.map(activityItem);
        timeline.append(...rows);
        cursor = result.nextCursor;
        more.hidden = cursor == null;
        const count = timeline.childElementCount;
        empty.hidden = count !== 0;
        $("ap-activity-count").textContent = `${count} ${count === 1 ? "activity" : "activities"} shown`;
        if (!reset && rows.length) {
          rows[0].tabIndex = -1;
          rows[0].focus({ preventScroll: true });
        }
      } catch {
        if (token === request) error.hidden = false;
      } finally {
        if (token === request) loading.hidden = true;
      }
    }

    function reset() {
      request += 1;
      loaded = false;
      select.value = "all";
      timeline.replaceChildren();
    }

    // A source bumps activityVersion only for meaningful events, not every status refresh.
    function sync(provider) {
      if ($("ap-activity").hidden || !provider) return;
      if (!loaded || version !== provider.activityVersion) {
        loaded = true;
        version = provider.activityVersion;
        load(true);
      }
    }

    select.addEventListener("change", () => load(true));
    more.addEventListener("click", () => load(false));
    $("ap-activity-retry").addEventListener("click", () => load(false));
    return { reset, sync };
  }

  function selectTab(tab) {
    $("ap-details").querySelectorAll('[role="tab"]').forEach((item) => {
      const selected = item === tab;
      item.tabIndex = selected ? 0 : -1;
      item.setAttribute("aria-selected", String(selected));
      $(item.getAttribute("aria-controls")).hidden = !selected;
    });
    activity.sync(store.get(providerId));
    updateClock();
  }

  function initDetails() {
    const tabs = Array.from($("ap-details").querySelectorAll('[role="tab"]'));
    tabs.forEach((tab, index) => {
      tab.addEventListener("click", () => selectTab(tab));
      tab.addEventListener("keydown", (event) => {
        const next = { ArrowLeft: 1 - index, ArrowRight: 1 - index, Home: 0, End: 1 }[event.key];
        if (next == null) return;
        event.preventDefault();
        selectTab(tabs[next]);
        tabs[next].focus();
      });
    });
    $("ap-test").addEventListener("click", testConnection);
  }

  function render(changedId) {
    if (providerId === null) renderList();
    else if (changedId == null || changedId === providerId) renderDetails();
  }

  // Keep real, shareable URLs while preserving filters and preview state on Back.
  function showRoute() {
    const previous = providerId;
    providerId = new URLSearchParams(location.search).get("id");
    if (previous === providerId) return;
    const details = providerId !== null;
    if (previous === null) listScroll = window.scrollY;
    const title = details ? "Provider Details" : "Providers Management";
    document.title = `${title} | RG Boosting Admin`;
    document.querySelector(".adm-topbar-title").textContent = title;
    $("ap-list").hidden = details;
    $("ap-details").hidden = !details;
    $("ap-control-dialog").close();
    $("ap-control-feedback").hidden = true;
    $("ap-test-feedback").hidden = true;
    activity.reset();
    selectTab($("ap-overview-tab"));
    render();
    window.scrollTo(0, details ? 0 : listScroll);
    if (details) {
      const target = $("ap-details-content").hidden ? $("ap-back") : $("ap-name");
      target.focus({ preventScroll: true });
    } else {
      const links = Array.from($("ap-rows").querySelectorAll("a"));
      const target = links.find((link) => link.dataset.providerId === previous);
      if (target) target.focus({ preventScroll: true });
      else $("ap-search").focus();
    }
  }

  function initNavigation() {
    $("ap-back").href = providerUrl(null);
    const modified = (event) => event.button !== 0 || event.ctrlKey || event.shiftKey || event.altKey || event.metaKey;
    $("ap-rows").addEventListener("click", (event) => {
      const link = event.target.closest("a[data-provider-id]");
      if (!link || modified(event)) return;
      event.preventDefault();
      history.pushState({ fromProviders: true }, "", link.href);
      showRoute();
    });
    function returnToList(event) {
      if (modified(event) || providerId === null) return;
      event.preventDefault();
      if (document.body.classList.contains("adm-drawer-open")) $("adm-drawer-close-btn").click();
      if (history.state?.fromProviders) {
        history.back();
      } else {
        history.pushState(null, "", providerUrl(null));
        showRoute();
      }
    }
    $("ap-back").addEventListener("click", returnToList);
    document.querySelector('[data-admin-nav="providers"]').addEventListener("click", returnToList);
    window.addEventListener("popstate", showRoute);
    window.addEventListener("pageshow", (event) => {
      if (event.persisted && providerId !== null) selectTab($("ap-overview-tab"));
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-ap-preview]").forEach((node) => { node.hidden = !store.isPreview; });
    document.querySelectorAll("[data-ap-retry]").forEach((button) => button.addEventListener("click", store.retry));
    initList();
    activity = initActivity();
    initDetails();
    initNavigation();
    window.RGAdminProviderDialogs.initAdd(resetList);
    controls = window.RGAdminProviderDialogs.initControls();
    store.start(render);
  });
})();
