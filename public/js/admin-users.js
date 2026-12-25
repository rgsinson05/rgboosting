/** RG Boosting admin users: list controls and read-only user details. */
(() => {
  "use strict";

  const source = window.RGAdminUsersSource;
  const $ = (id) => document.getElementById(id);
  const params = new URLSearchParams(location.search);
  const currency = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });
  const date = new Intl.DateTimeFormat("en-US", { dateStyle: "medium" });
  const dateTime = new Intl.DateTimeFormat("en-US", { dateStyle: "medium", timeStyle: "short" });
  const statuses = {
    active: ["Active", "completed"],
    suspended: ["Suspended", "cancelled"],
    pending: ["Pending", "pending"],
    processing: ["Processing", "in_progress"],
    in_progress: ["In Progress", "in_progress"],
    completed: ["Completed", "completed"],
    cancelled: ["Cancelled", "cancelled"],
  };

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  }

  function badge(status) {
    const [label, tone] = statuses[status];
    const node = el("span", `adm-status-badge adm-status-${tone}`);
    node.append(el("span", "adm-status-dot"), label);
    return node;
  }

  function time(iso, format = date) {
    const node = el("time", "", format.format(new Date(iso)));
    node.dateTime = iso;
    return node;
  }

  function fillUser(root, user) {
    root.querySelectorAll("[data-au-field]").forEach((node) => {
      const field = node.dataset.auField;
      const value = user[field];
      if (field === "accountStatus") node.append(badge(value));
      else if (field === "registrationDate") node.append(time(value));
      else if (field === "lastLogin") node.append(value ? time(value, dateTime) : "Never logged in");
      else if (field === "walletBalance") node.textContent = currency.format(value);
      else if (field === "email") {
        const split = value.indexOf("@") + 1;
        node.append(value.slice(0, split), el("wbr"), value.slice(split));
      } else node.textContent = value;
    });
  }

  function userItem(template, user, url) {
    const item = $(template).content.firstElementChild.cloneNode(true);
    fillUser(item, user);
    const link = item.querySelector("a");
    link.href = url;
    link.setAttribute("aria-label", `${link.textContent} for ${user.username}`);
    return item;
  }

  function showEmpty(counts, query, status, today) {
    const title = $("au-empty-title");
    const desc = $("au-empty-desc");
    const scope = status === "all" ? "users" : `${status} users`;
    $("au-reset").hidden = !counts.all;
    if (!counts.all) {
      title.textContent = "No users yet";
      desc.textContent = "Registered customers will appear here.";
    } else if (query.trim()) {
      title.textContent = "No search results";
      desc.textContent = `No ${scope} match this search. Try another ID, username, or email.`;
    } else {
      title.textContent = `No ${scope}${today ? " registered today" : ""}`;
      desc.textContent = "Choose another status or clear the filters to see all users.";
    }
  }

  function initList() {
    const filters = document.querySelectorAll("[data-au-filter]");
    const search = $("au-search");
    const status = $("au-status");
    let today = params.get("today") === "1";
    search.value = params.get("q") || "";
    status.value = params.get("status") || "all";
    if (!status.value) status.value = "all";

    let currentPage = Math.max(1, Math.trunc(Number(params.get("page"))) || 1);

    function render(requestedPage = 1) {
      const { counts, items, page, pages, start, total } = source.list({
        search: search.value, status: status.value, today, page: requestedPage,
      });
      currentPage = page;
      filters.forEach((button) => {
        const key = button.dataset.auFilter;
        button.setAttribute("aria-pressed", String(key === (today ? "today" : status.value)));
        button.querySelector(".adm-kpi-value").textContent = counts[key].toLocaleString("en-US");
      });
      $("au-clear").hidden = !search.value;
      $("au-loading").hidden = true;
      $("au-empty").hidden = total !== 0;
      $("au-users").hidden = total === 0;

      // Preserve the list on reload, browser Back and the details page's return links.
      const url = new URL(location.href);
      const state = {
        q: search.value,
        status: status.value !== "all" && status.value,
        today: today && 1,
        page: page > 1 && page,
      };
      for (const [key, value] of Object.entries(state)) {
        if (value) url.searchParams.set(key, value);
        else url.searchParams.delete(key);
      }
      if (url.href !== location.href) history.replaceState(null, "", url);

      $("au-rows").replaceChildren();
      $("au-cards").replaceChildren();
      if (!total) {
        showEmpty(counts, search.value, status.value, today);
        return;
      }
      url.hash = "";
      for (const user of items) {
        url.searchParams.set("id", user.userId);
        $("au-rows").append(userItem("au-row", user, url));
        $("au-cards").append(userItem("au-card", user, url));
      }

      $("au-range").textContent = `Showing ${start + 1}\u2013${start + items.length} of ${total} ${total === 1 ? "user" : "users"}`;
      $("au-prev").disabled = page === 1;
      $("au-next").disabled = page === pages;
      $("au-prev").dataset.page = page - 1;
      $("au-next").dataset.page = page + 1;
      $("au-numbers").replaceChildren();
      for (let i = 1; i <= pages; i += 1) {
        const button = el("button", "an-page-btn", i);
        button.type = "button";
        button.dataset.page = i;
        button.setAttribute("aria-label", `Page ${i}`);
        if (i === page) {
          button.classList.add("is-active");
          button.setAttribute("aria-current", "page");
        }
        $("au-numbers").append(button);
      }
    }

    function quickFilter(key) {
      today = key === "today";
      status.value = today ? "all" : key;
      if (key === "all") search.value = "";
      render();
    }

    filters.forEach((button) => button.addEventListener("click", () => quickFilter(button.dataset.auFilter)));
    search.addEventListener("input", () => render());
    status.addEventListener("change", () => render());
    $("au-clear").addEventListener("click", () => {
      search.value = "";
      render();
      search.focus();
    });
    $("au-reset").addEventListener("click", () => {
      quickFilter("all");
      search.focus();
    });
    $("au-pages").addEventListener("click", (event) => {
      const button = event.target.closest("button[data-page]");
      if (!button || button.disabled) return;
      render(Number(button.dataset.page));
      $("au-results").focus({ preventScroll: true });
      $("au-results").scrollIntoView({ block: "start" });
    });
    if (typeof source.subscribe === "function") {
      source.subscribe(() => render(currentPage));
    }
    render(currentPage);
  }

  function previewItem(title, subtitle, value) {
    const item = el("li");
    const copy = el("div", "au-entry-copy");
    copy.append(title, subtitle);
    item.append(copy, value);
    return item;
  }

  function initTabs() {
    const tabs = Array.from(document.querySelectorAll('.au-tabs [role="tab"]'));
    function select(tab) {
      for (const item of tabs) {
        const selected = item === tab;
        item.tabIndex = selected ? 0 : -1;
        item.setAttribute("aria-selected", String(selected));
        $(item.getAttribute("aria-controls")).hidden = !selected;
      }
      tab.focus();
    }

    tabs.forEach((tab, index) => {
      tab.addEventListener("click", () => select(tab));
      tab.addEventListener("keydown", (event) => {
        const next = {
          ArrowLeft: (index + tabs.length - 1) % tabs.length,
          ArrowRight: (index + 1) % tabs.length,
          Home: 0,
          End: tabs.length - 1,
        }[event.key];
        if (next == null) return;
        event.preventDefault();
        select(tabs[next]);
      });
    });
    document.querySelectorAll("[data-au-open]").forEach((button) => {
      button.addEventListener("click", () => select($(`au-tab-${button.dataset.auOpen}`)));
    });
  }

  function initDetails() {
    const listUrl = new URL(location.href);
    listUrl.searchParams.delete("id");
    listUrl.hash = "";
    document.querySelectorAll('[data-au-back], [data-admin-nav="users"]').forEach((link) => {
      link.href = listUrl;
    });

    const user = source.get(params.get("id"));
    $("au-loading").hidden = true;
    if (!user) {
      $("au-missing").hidden = false;
      return;
    }
    document.title = `${user.username} | ${document.title}`;
    fillUser($("au-details"), user);
    for (const order of user.recentOrders) {
      $("au-recent-orders").append(previewItem(
        el("span", "order-id-badge", order.orderId),
        el("span", "", order.serviceName),
        badge(order.status)
      ));
    }
    for (const { type, createdAt, amount } of user.recentTransactions) {
      const value = `${amount > 0 ? "+" : ""}${currency.format(amount)}`;
      $("au-recent-transactions").append(previewItem(
        el("strong", "", type),
        time(createdAt),
        el("span", `adm-cell-amount ${amount > 0 ? "au-credit" : "au-debit"}`, value)
      ));
    }
    initTabs();
    if (typeof source.subscribe === "function") {
      source.subscribe((changedUserId) => {
        if (changedUserId && changedUserId !== user.userId) return;
        const latest = source.get(user.userId);
        if (!latest) return;
        $("au-details").querySelectorAll('[data-au-field="accountStatus"]').forEach((node) => {
          node.replaceChildren(badge(latest.accountStatus));
        });
      });
    }
    $("au-details").hidden = false;
  }

  document.addEventListener("DOMContentLoaded", () => {
    if ($("au-list")) initList();
    else initDetails();
  });
})();
