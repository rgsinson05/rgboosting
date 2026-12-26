/**
 * RG Boosting — Admin Background Jobs Monitor Controller.
 * Pure Vanilla ES6+, CSP-safe (no inline handlers, textContent only).
 *
 * Uses window.RGAdminBackgroundJobsSource (mockup adapter) so presentation
 * stays cleanly separated from data and ready for future backend APIs.
 */
(() => {
  "use strict";

  const source = window.RGAdminBackgroundJobsSource;
  if (!source) return;

  const $ = (id) => document.getElementById(id);
  const PAGE_SIZE = 8;
  const DAY_MS = 24 * 60 * 60 * 1000;

  const dateTimeFmt = new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "numeric",
    minute: "2-digit",
    second: "2-digit",
  });

  const shortDateTimeFmt = new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });

  const state = {
    status: "loading", // loading | ready | error
    jobs: [],
    executions: [],
    activeJobId: new URLSearchParams(window.location.search).get("job") || null,
    demoMode: new URLSearchParams(window.location.search).get("state") || null,
    search: "",
    jobFilter: "all",
    resultFilter: "all",
    dateFilter: "all",
    dateFrom: "",
    dateTo: "",
    page: 1,
    lastModalTrigger: null,
  };

  /* ------------------------------------------------------------------------
     DOM & Formatting Helpers
     ------------------------------------------------------------------------ */
  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  }

  function createIcon(pascalName) {
    if (!window.lucide || !window.lucide.icons || !window.lucide.icons[pascalName]) {
      return document.createDocumentFragment();
    }
    const node = window.lucide.createElement(window.lucide.icons[pascalName]);
    node.setAttribute("aria-hidden", "true");
    return node;
  }

  function formatDateTime(iso, compact = false) {
    const ms = Date.parse(iso);
    if (!Number.isFinite(ms)) return "\u2014";
    return (compact ? shortDateTimeFmt : dateTimeFmt).format(ms);
  }

  function formatDuration(ms) {
    if (!Number.isFinite(ms) || ms < 0) return "\u2014";
    if (ms < 1000) return `${Math.round(ms)} ms`;
    const totalSeconds = ms / 1000;
    if (totalSeconds < 60) return `${totalSeconds.toFixed(1)}s`;
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = Math.round(totalSeconds % 60);
    return `${minutes}m ${seconds}s`;
  }

  function formatNextExecution(job) {
    if (!job.nextExecutionAt) return "Not scheduled";
    const ms = Date.parse(job.nextExecutionAt);
    if (!Number.isFinite(ms)) return "Not scheduled";
    const diffSec = Math.round((ms - Date.now()) / 1000);
    if (diffSec <= 0) return "Due shortly";
    if (diffSec < 60) return `In ${diffSec}s`;
    const mins = Math.floor(diffSec / 60);
    const secs = diffSec % 60;
    return secs > 0 ? `In ${mins}m ${secs}s` : `In ${mins}m`;
  }

  function healthBadge(healthKey) {
    const meta = source.healthMeta[healthKey] || {
      label: "Unavailable",
      badgeClass: "abj-health-never",
      icon: "Clock",
    };
    const badge = el("span", `abj-badge ${meta.badgeClass}`);
    badge.append(createIcon(meta.icon), document.createTextNode(meta.label));
    return badge;
  }

  function resultBadge(resultKey) {
    const meta = source.resultMeta[resultKey] || {
      label: "Unknown",
      badgeClass: "abj-health-never",
      icon: "Clock",
    };
    const badge = el("span", `abj-badge ${meta.badgeClass}`);
    badge.append(createIcon(meta.icon), document.createTextNode(meta.label));
    return badge;
  }

  function getJobExecutions(jobId) {
    return state.executions.filter((exe) => exe.jobId === jobId);
  }

  function getLastExecution(jobId) {
    return state.executions.find((exe) => exe.jobId === jobId) || null;
  }

  function buildJobUrl(jobId) {
    const url = new URL(window.location.href);
    url.searchParams.delete("state");
    if (jobId) {
      url.searchParams.set("job", jobId);
    } else {
      url.searchParams.delete("job");
    }
    return url.pathname + url.search;
  }

  /* ------------------------------------------------------------------------
     Collapsible Guide
     ------------------------------------------------------------------------ */
  function initGuide() {
    const toggle = $("abj-guide-toggle");
    const body = $("abj-guide-body");
    if (!toggle || !body) return;

    toggle.addEventListener("click", () => {
      const expanded = toggle.getAttribute("aria-expanded") === "true";
      toggle.setAttribute("aria-expanded", String(!expanded));
      body.hidden = expanded;
    });
  }

  /* ------------------------------------------------------------------------
     Execution Details Modal
     ------------------------------------------------------------------------ */
  function openExecutionModal(exe, triggerEl) {
    const backdrop = $("abj-exec-backdrop");
    const modal = $("abj-exec-modal");
    if (!backdrop || !modal || !exe) return;

    state.lastModalTrigger = triggerEl || document.activeElement;

    $("abj-em-heading").textContent = exe.id;
    $("abj-em-badges").replaceChildren(resultBadge(exe.result));
    $("abj-em-id").textContent = exe.id;
    $("abj-em-job").textContent = exe.jobName;
    $("abj-em-started").textContent = formatDateTime(exe.startedAt);
    $("abj-em-completed").textContent = formatDateTime(exe.completedAt);
    $("abj-em-duration").textContent = formatDuration(exe.durationMs);
    $("abj-em-result").replaceChildren(resultBadge(exe.result));
    $("abj-em-processed").textContent = exe.processed.toLocaleString("en-US");
    $("abj-em-successful").textContent = exe.successful.toLocaleString("en-US");
    $("abj-em-failed").textContent = exe.failed.toLocaleString("en-US");

    const rMeta = source.resultMeta[exe.result];
    $("abj-em-outcome-note").textContent = rMeta ? rMeta.summary : "";

    const errorSection = $("abj-em-error-section");
    const hasError = Boolean(exe.errorMessage || exe.failureDetails);
    errorSection.hidden = !hasError;

    if (hasError) {
      $("abj-em-error-message").textContent = exe.errorMessage || "No error message provided.";
      const details = exe.failureDetails || {};
      const codePill = $("abj-em-error-code");
      if (details.errorCode) {
        codePill.textContent = details.errorCode;
        codePill.hidden = false;
      } else {
        codePill.hidden = true;
      }
      $("abj-em-trigger").textContent = details.triggerSource || "\u2014";
      $("abj-em-affected").textContent = Array.isArray(details.affectedItems) && details.affectedItems.length
        ? details.affectedItems.join(", ")
        : "\u2014";
      $("abj-em-context").textContent = details.context || "No additional failure context was recorded.";
    }

    const viewJobLink = $("abj-em-view-job-link");
    if (viewJobLink) {
      viewJobLink.href = buildJobUrl(exe.jobId);
      viewJobLink.hidden = state.activeJobId === exe.jobId;
      viewJobLink.dataset.abjJobLink = exe.jobId;
    }

    backdrop.classList.add("is-open");
    backdrop.setAttribute("aria-hidden", "false");
    document.body.classList.add("abj-modal-open");
    modal.focus();
  }

  function closeExecutionModal() {
    const backdrop = $("abj-exec-backdrop");
    if (!backdrop || !backdrop.classList.contains("is-open")) return;
    backdrop.classList.remove("is-open");
    backdrop.setAttribute("aria-hidden", "true");
    document.body.classList.remove("abj-modal-open");

    if (state.lastModalTrigger && typeof state.lastModalTrigger.focus === "function") {
      state.lastModalTrigger.focus();
    }
    state.lastModalTrigger = null;
  }

  function initModal() {
    const backdrop = $("abj-exec-backdrop");
    if (!backdrop) return;

    document.querySelectorAll("[data-abj-close-modal]").forEach((btn) => {
      btn.addEventListener("click", closeExecutionModal);
    });

    backdrop.addEventListener("click", (event) => {
      if (event.target === backdrop) closeExecutionModal();
    });

    const viewJobLink = $("abj-em-view-job-link");
    if (viewJobLink) {
      viewJobLink.addEventListener("click", (event) => {
        const jobId = viewJobLink.dataset.abjJobLink;
        if (!jobId) return;
        event.preventDefault();
        closeExecutionModal();
        navigateToJob(jobId);
      });
    }

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && backdrop.classList.contains("is-open")) {
        closeExecutionModal();
      }
    });
  }

  /* ------------------------------------------------------------------------
     View Navigation (Main List <-> Job Details ?job=<id>)
     ------------------------------------------------------------------------ */
  function setDocumentHeader(isDetails, jobName) {
    const titleText = isDetails ? (jobName || "Job Details") : "Background Jobs";
    document.title = `${titleText} | RG Boosting Admin`;
    const topbarTitle = document.querySelector(".adm-topbar-title");
    if (topbarTitle) topbarTitle.textContent = isDetails ? "Job Details" : "Background Jobs";
  }

  function navigateToJob(jobId) {
    state.activeJobId = jobId || null;
    window.history.pushState({ jobId: state.activeJobId }, "", buildJobUrl(state.activeJobId));
    render();
    window.scrollTo({ top: 0, behavior: "auto" });
  }

  function initNavigation() {
    const backBtn = $("abj-back");
    if (backBtn) {
      backBtn.addEventListener("click", (event) => {
        event.preventDefault();
        navigateToJob(null);
      });
    }

    document.querySelectorAll("[data-abj-return]").forEach((link) => {
      link.addEventListener("click", (event) => {
        event.preventDefault();
        navigateToJob(null);
      });
    });

    document.querySelectorAll("[data-abj-retry]").forEach((btn) => {
      btn.addEventListener("click", () => {
        state.demoMode = null;
        const cleanUrl = new URL(window.location.href);
        if (cleanUrl.searchParams.has("state")) {
          cleanUrl.searchParams.delete("state");
          window.history.replaceState({ jobId: state.activeJobId }, "", cleanUrl.pathname + cleanUrl.search);
        }
        loadData();
      });
    });

    window.addEventListener("popstate", () => {
      state.activeJobId = new URLSearchParams(window.location.search).get("job") || null;
      render();
    });
  }

  /* ------------------------------------------------------------------------
     Overview Cards & Background Jobs List
     ------------------------------------------------------------------------ */
  function renderOverviewCards() {
    const ready = state.status === "ready";
    const totalEl = $("abj-kpi-total");
    const healthyEl = $("abj-kpi-healthy");
    const attentionEl = $("abj-kpi-attention");
    const lastSuccessEl = $("abj-kpi-last-success");

    if (!ready) {
      const placeholder = state.status === "loading" ? "\u2013" : "Unavailable";
      totalEl.textContent = placeholder;
      healthyEl.textContent = placeholder;
      attentionEl.textContent = placeholder;
      lastSuccessEl.textContent = placeholder;
      $("abj-kpi-healthy-note").textContent =
        state.status === "error" ? "Status unavailable while data cannot load" : "Loading job health...";
      $("abj-kpi-attention-note").textContent =
        state.status === "error" ? "Unable to evaluate job health" : "Attention Required or Failing";
      $("abj-kpi-last-success-note").textContent =
        state.status === "error" ? "Execution data unavailable" : "Most recent Completed run";
      return;
    }

    const total = state.jobs.length;
    const healthy = state.jobs.filter((job) => job.healthStatus === "healthy").length;
    const attention = state.jobs.filter(
      (job) => job.healthStatus === "attention_required" || job.healthStatus === "failing"
    ).length;
    const lastSuccess = state.executions.find((exe) => exe.result === "completed") || null;

    totalEl.textContent = total.toLocaleString("en-US");
    healthyEl.textContent = healthy.toLocaleString("en-US");
    attentionEl.textContent = attention.toLocaleString("en-US");
    lastSuccessEl.textContent = lastSuccess ? formatDateTime(lastSuccess.completedAt, true) : "Never";

    $("abj-kpi-healthy-note").textContent = total
      ? `${healthy} of ${total} jobs healthy`
      : "No jobs configured";
    $("abj-kpi-attention-note").textContent = attention > 0
      ? "Attention Required or Failing"
      : "All monitored jobs normal";
    $("abj-kpi-last-success-note").textContent = lastSuccess
      ? lastSuccess.jobName
      : "No Completed run recorded";
  }

  function populateJobFilterOptions() {
    const select = $("abj-filter-job");
    if (!select) return;
    const previous = state.jobFilter;
    const options = [new Option("All Jobs", "all")];
    state.jobs.forEach((job) => options.push(new Option(job.name, job.id)));
    select.replaceChildren(...options);
    select.value = state.jobs.some((j) => j.id === previous) ? previous : "all";
    state.jobFilter = select.value;
  }

  function createViewDetailsButton(job, fullWidth = false) {
    const btn = el(
      "a",
      `btn btn-glass an-btn-sm abj-action-link${fullWidth ? " abj-card-action-btn" : ""}`,
      "View Details"
    );
    btn.href = buildJobUrl(job.id);
    btn.append(createIcon("ChevronRight"));
    btn.setAttribute("aria-label", `View details for ${job.name}`);
    btn.addEventListener("click", (event) => {
      event.preventDefault();
      navigateToJob(job.id);
    });
    return btn;
  }

  function renderJobsList() {
    const isLoading = state.status === "loading";
    const isError = state.status === "error";
    const isReady = state.status === "ready";
    const hasJobs = isReady && state.jobs.length > 0;

    $("abj-jobs-loading").hidden = !isLoading;
    $("abj-jobs-error").hidden = !isError;
    $("abj-jobs-empty").hidden = !isReady || hasJobs;
    $("abj-jobs-table-wrap").hidden = !hasJobs;
    $("abj-jobs-cards").hidden = !hasJobs;

    if (!hasJobs) return;

    const tbody = $("abj-jobs-tbody");
    const cards = $("abj-jobs-cards");
    const rows = [];
    const cardNodes = [];

    state.jobs.forEach((job) => {
      const last = getLastExecution(job.id);
      const nextText = formatNextExecution(job);

      // Desktop table row
      const tr = el("tr");

      const nameTd = el("td");
      nameTd.append(
        el("div", "abj-job-name-cell", job.name),
        el("span", "abj-job-type-hint", job.jobType)
      );

      const descTd = el("td", "abj-job-desc-cell", job.shortDescription);

      const statusTd = el("td");
      statusTd.append(healthBadge(job.healthStatus));

      const lastTd = el("td", "abj-mono", last ? formatDateTime(last.startedAt, true) : "Never Run");

      const nextTd = el("td");
      if (job.schedule && job.nextExecutionAt) {
        nextTd.append(
          el("div", "abj-mono", nextText),
          el("span", "abj-schedule-muted", job.schedule)
        );
      } else {
        nextTd.append(
          el("div", "", "Not scheduled"),
          el("span", "abj-schedule-muted", "Event / Queue-driven")
        );
      }

      const durTd = el("td", "abj-mono", last ? formatDuration(last.durationMs) : "\u2014");

      const actionTd = el("td", "abj-col-action");
      actionTd.append(createViewDetailsButton(job));

      tr.append(nameTd, descTd, statusTd, lastTd, nextTd, durTd, actionTd);
      rows.push(tr);

      // Mobile compact card
      const card = el("article", "abj-card");
      const top = el("div", "abj-card-top");
      const titleWrap = el("div");
      titleWrap.append(
        el("h3", "abj-card-title", job.name),
        el("span", "abj-job-type-hint", job.jobType)
      );
      top.append(titleWrap, healthBadge(job.healthStatus));

      const meta = el("div", "abj-card-meta");
      const makeKv = (label, value, mono = false) => {
        const kv = el("div", "abj-card-kv");
        kv.append(el("span", "abj-card-k", label), el("span", `abj-card-v${mono ? " abj-mono" : ""}`, value));
        return kv;
      };
      meta.append(
        makeKv("Last Execution", last ? formatDateTime(last.startedAt, true) : "Never Run", true),
        makeKv("Next Execution", job.schedule && job.nextExecutionAt ? `${nextText} (${job.schedule})` : "Not scheduled"),
        makeKv("Last Duration", last ? formatDuration(last.durationMs) : "\u2014", true)
      );

      card.append(top, el("p", "abj-card-desc", job.shortDescription), meta, createViewDetailsButton(job, true));
      cardNodes.push(card);
    });

    tbody.replaceChildren(...rows);
    cards.replaceChildren(...cardNodes);
  }

  /* ------------------------------------------------------------------------
     Execution History Filtering & Pagination
     ------------------------------------------------------------------------ */
  function matchesDateFilter(exe) {
    if (state.dateFilter === "all") return true;
    const ms = Date.parse(exe.startedAt);
    if (!Number.isFinite(ms)) return false;

    const now = new Date();
    if (state.dateFilter === "today") {
      const startOfDay = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
      return ms >= startOfDay;
    }
    if (state.dateFilter === "last_7_days") {
      return ms >= Date.now() - 7 * DAY_MS;
    }
    if (state.dateFilter === "last_30_days") {
      return ms >= Date.now() - 30 * DAY_MS;
    }
    if (state.dateFilter === "custom") {
      if (state.dateFrom && state.dateTo) {
        const fromMs = Date.parse(`${state.dateFrom}T00:00:00`);
        const toMs = Date.parse(`${state.dateTo}T23:59:59.999`);
        if (toMs < fromMs) return false;
        return ms >= fromMs && ms <= toMs;
      }
      if (state.dateFrom) return ms >= Date.parse(`${state.dateFrom}T00:00:00`);
      if (state.dateTo) return ms <= Date.parse(`${state.dateTo}T23:59:59.999`);
    }
    return true;
  }

  function getFilteredExecutions() {
    const query = state.search.trim().toLowerCase();
    return state.executions.filter((exe) => {
      if (state.jobFilter !== "all" && exe.jobId !== state.jobFilter) return false;
      if (state.resultFilter !== "all" && exe.result !== state.resultFilter) return false;
      if (!matchesDateFilter(exe)) return false;
      if (query) {
        const hay = `${exe.id} ${exe.jobName}`.toLowerCase();
        if (!hay.includes(query)) return false;
      }
      return true;
    });
  }

  function hasActiveFilters() {
    return (
      state.search.trim() !== "" ||
      state.jobFilter !== "all" ||
      state.resultFilter !== "all" ||
      state.dateFilter !== "all" ||
      state.dateFrom !== "" ||
      state.dateTo !== ""
    );
  }

  function clearFilters() {
    state.search = "";
    state.jobFilter = "all";
    state.resultFilter = "all";
    state.dateFilter = "all";
    state.dateFrom = "";
    state.dateTo = "";
    state.page = 1;

    $("abj-search").value = "";
    $("abj-filter-job").value = "all";
    $("abj-filter-result").value = "all";
    $("abj-filter-date").value = "all";
    $("abj-date-from").value = "";
    $("abj-date-to").value = "";
    $("abj-custom-dates").hidden = true;
    $("abj-date-error").hidden = true;
    renderHistory();
  }

  function buildExecutionRow(exe, includeJobColumn = true) {
    const tr = el("tr", "abj-clickable-row");
    tr.addEventListener("click", (event) => {
      if (event.target.closest("button")) return;
      openExecutionModal(exe, tr.querySelector(".abj-id-btn"));
    });

    const idBtn = el("button", "abj-id-btn", exe.id);
    idBtn.type = "button";
    idBtn.setAttribute("aria-label", `Inspect execution ${exe.id}`);
    idBtn.addEventListener("click", () => openExecutionModal(exe, idBtn));

    const idTd = el("td");
    idTd.append(idBtn);

    tr.append(idTd);
    if (includeJobColumn) {
      tr.append(el("td", "", exe.jobName));
    }

    tr.append(
      el("td", "abj-mono", formatDateTime(exe.startedAt, true)),
      el("td", "abj-mono", formatDuration(exe.durationMs)),
      el("td", "abj-mono abj-col-num", exe.processed.toLocaleString("en-US")),
      el("td", "abj-mono abj-col-num abj-num-success", exe.successful.toLocaleString("en-US")),
      el("td", "abj-mono abj-col-num abj-num-failed", exe.failed.toLocaleString("en-US"))
    );

    const resultTd = el("td");
    resultTd.append(resultBadge(exe.result));
    tr.append(resultTd);

    if (!includeJobColumn) {
      const actionTd = el("td", "abj-col-action");
      const viewBtn = el("button", "btn btn-glass an-btn-sm", "Inspect");
      viewBtn.type = "button";
      viewBtn.addEventListener("click", () => openExecutionModal(exe, viewBtn));
      actionTd.append(viewBtn);
      tr.append(actionTd);
    }

    return tr;
  }

  function buildExecutionCard(exe, showJobName = true) {
    const card = el("article", "abj-card abj-card-interactive");
    card.addEventListener("click", (event) => {
      if (event.target.closest("button")) return;
      openExecutionModal(exe, card.querySelector(".abj-id-btn"));
    });

    const top = el("div", "abj-card-top");
    const idBtn = el("button", "abj-id-btn", exe.id);
    idBtn.type = "button";
    idBtn.addEventListener("click", () => openExecutionModal(exe, idBtn));
    top.append(idBtn, resultBadge(exe.result));

    card.append(top);
    if (showJobName) {
      card.append(el("p", "abj-card-title", exe.jobName));
    }

    const meta = el("div", "abj-card-meta");
    const makeKv = (label, value, extraClass = "") => {
      const kv = el("div", "abj-card-kv");
      kv.append(el("span", "abj-card-k", label), el("span", `abj-card-v abj-mono ${extraClass}`.trim(), value));
      return kv;
    };
    meta.append(
      makeKv("Started At", formatDateTime(exe.startedAt, true)),
      makeKv("Duration", formatDuration(exe.durationMs))
    );

    const counts = el("div", "abj-card-counts");
    counts.append(
      makeKv("Processed", exe.processed.toLocaleString("en-US")),
      makeKv("Successful", exe.successful.toLocaleString("en-US"), "abj-num-success"),
      makeKv("Failed", exe.failed.toLocaleString("en-US"), "abj-num-failed")
    );

    card.append(meta, counts);
    return card;
  }

  function renderPagination(total, totalPages) {
    const nav = $("abj-pagination");
    const controls = $("abj-pagination-controls");
    const info = $("abj-page-info");

    if (total === 0 || totalPages <= 1) {
      nav.hidden = true;
      return;
    }

    nav.hidden = false;
    info.textContent = `Page ${state.page} of ${totalPages}`;

    const nodes = [];
    const prev = el("button", "an-page-btn");
    prev.type = "button";
    prev.disabled = state.page <= 1;
    prev.append(createIcon("ChevronLeft"), document.createTextNode("Prev"));
    prev.addEventListener("click", () => {
      state.page = Math.max(1, state.page - 1);
      renderHistory();
      $("abj-history-section").scrollIntoView({ behavior: "smooth", block: "start" });
    });
    nodes.push(prev);

    for (let p = 1; p <= totalPages; p += 1) {
      const pageBtn = el("button", `an-page-btn abj-page-num${p === state.page ? " is-active" : ""}`, String(p));
      pageBtn.type = "button";
      pageBtn.setAttribute("aria-label", `Page ${p}`);
      if (p === state.page) pageBtn.setAttribute("aria-current", "page");
      pageBtn.addEventListener("click", () => {
        state.page = p;
        renderHistory();
        $("abj-history-section").scrollIntoView({ behavior: "smooth", block: "start" });
      });
      nodes.push(pageBtn);
    }

    const next = el("button", "an-page-btn");
    next.type = "button";
    next.disabled = state.page >= totalPages;
    next.append(document.createTextNode("Next"), createIcon("ChevronRight"));
    next.addEventListener("click", () => {
      state.page = Math.min(totalPages, state.page + 1);
      renderHistory();
      $("abj-history-section").scrollIntoView({ behavior: "smooth", block: "start" });
    });
    nodes.push(next);

    controls.replaceChildren(...nodes);
  }

  function renderHistory() {
    const isLoading = state.status === "loading";
    const isError = state.status === "error";
    const isReady = state.status === "ready";

    $("abj-search-clear").hidden = !$("abj-search").value;
    $("abj-clear-filters-btn").disabled = !isReady || !hasActiveFilters();

    $("abj-history-loading").hidden = !isLoading;
    $("abj-history-error").hidden = !isError;

    const dateErrorEl = $("abj-date-error");
    if (
      state.dateFilter === "custom" &&
      state.dateFrom &&
      state.dateTo &&
      Date.parse(`${state.dateTo}T00:00:00`) < Date.parse(`${state.dateFrom}T00:00:00`)
    ) {
      dateErrorEl.textContent = "End date must be on or after the start date.";
      dateErrorEl.hidden = false;
    } else {
      dateErrorEl.hidden = true;
    }

    if (!isReady) {
      $("abj-history-empty-all").hidden = true;
      $("abj-history-empty-filtered").hidden = true;
      $("abj-history-table-wrap").hidden = true;
      $("abj-history-cards").hidden = true;
      $("abj-pagination").hidden = true;
      $("abj-history-summary").textContent = isLoading
        ? "Loading execution history..."
        : "Execution history unavailable";
      return;
    }

    const totalAll = state.executions.length;
    const filtered = getFilteredExecutions();
    const totalFiltered = filtered.length;
    const totalPages = Math.max(1, Math.ceil(totalFiltered / PAGE_SIZE));
    state.page = Math.min(totalPages, Math.max(1, state.page));
    const startIdx = (state.page - 1) * PAGE_SIZE;
    const pageItems = filtered.slice(startIdx, startIdx + PAGE_SIZE);

    $("abj-history-empty-all").hidden = totalAll > 0;
    $("abj-history-empty-filtered").hidden = totalAll === 0 || totalFiltered > 0;
    $("abj-history-table-wrap").hidden = totalFiltered === 0;
    $("abj-history-cards").hidden = totalFiltered === 0;

    if (totalFiltered === 0) {
      $("abj-history-summary").textContent = totalAll === 0
        ? "0 executions recorded"
        : "0 matching executions";
      $("abj-pagination").hidden = true;
      return;
    }

    const endNum = startIdx + pageItems.length;
    $("abj-history-summary").textContent =
      `Showing ${startIdx + 1}\u2013${endNum} of ${totalFiltered} execution${totalFiltered === 1 ? "" : "s"}`;

    $("abj-history-tbody").replaceChildren(...pageItems.map((exe) => buildExecutionRow(exe, true)));
    $("abj-history-cards").replaceChildren(...pageItems.map((exe) => buildExecutionCard(exe, true)));
    renderPagination(totalFiltered, totalPages);
  }

  function initFilters() {
    $("abj-search").addEventListener("input", (event) => {
      state.search = event.target.value;
      state.page = 1;
      renderHistory();
    });

    $("abj-search-clear").addEventListener("click", () => {
      state.search = "";
      $("abj-search").value = "";
      state.page = 1;
      renderHistory();
      $("abj-search").focus();
    });

    $("abj-filter-job").addEventListener("change", (event) => {
      state.jobFilter = event.target.value;
      state.page = 1;
      renderHistory();
    });

    $("abj-filter-result").addEventListener("change", (event) => {
      state.resultFilter = event.target.value;
      state.page = 1;
      renderHistory();
    });

    $("abj-filter-date").addEventListener("change", (event) => {
      state.dateFilter = event.target.value;
      const isCustom = state.dateFilter === "custom";
      $("abj-custom-dates").hidden = !isCustom;
      if (!isCustom) {
        state.dateFrom = "";
        state.dateTo = "";
        $("abj-date-from").value = "";
        $("abj-date-to").value = "";
      }
      state.page = 1;
      renderHistory();
    });

    $("abj-date-from").addEventListener("change", (event) => {
      state.dateFrom = event.target.value;
      state.page = 1;
      renderHistory();
    });

    $("abj-date-to").addEventListener("change", (event) => {
      state.dateTo = event.target.value;
      state.page = 1;
      renderHistory();
    });

    $("abj-clear-filters-btn").addEventListener("click", clearFilters);
    $("abj-empty-clear-btn").addEventListener("click", clearFilters);
  }

  /* ------------------------------------------------------------------------
     Dedicated Job Details View (5 Sections)
     ------------------------------------------------------------------------ */
  function renderDetailsView() {
    const isLoading = state.status === "loading";
    const isError = state.status === "error";
    const isReady = state.status === "ready";

    $("abj-details-loading").hidden = !isLoading;

    if (isLoading) {
      $("abj-details-error").hidden = true;
      $("abj-details-content").hidden = true;
      setDocumentHeader(true, "Job Details");
      return;
    }

    if (isError) {
      $("abj-details-error-title").textContent = "Job Details Unavailable";
      $("abj-details-error-desc").textContent =
        "We couldn't load monitoring information for this background job. Job health is unavailable until data is restored.";
      $("abj-details-error").hidden = false;
      $("abj-details-content").hidden = true;
      setDocumentHeader(true, "Job Unavailable");
      return;
    }

    const job = state.jobs.find((item) => item.id === state.activeJobId);
    if (!job) {
      $("abj-details-error-title").textContent = "Background Job Not Found";
      $("abj-details-error-desc").textContent =
        "The requested background job could not be found in the current monitoring records.";
      $("abj-details-error").hidden = false;
      $("abj-details-content").hidden = true;
      setDocumentHeader(true, "Job Not Found");
      return;
    }

    $("abj-details-error").hidden = true;
    $("abj-details-content").hidden = false;
    setDocumentHeader(true, job.name);

    const jobExecutions = getJobExecutions(job.id);
    const last = jobExecutions[0] || null;
    const hMeta = source.healthMeta[job.healthStatus];

    // Header
    $("abj-d-name").textContent = job.name;
    $("abj-d-description").textContent = job.shortDescription;
    $("abj-d-health-badge").replaceChildren(healthBadge(job.healthStatus));

    // Section 1: Job Information
    $("abj-d-info-name").textContent = job.name;
    $("abj-d-info-type").textContent = job.jobType;
    $("abj-d-info-health").replaceChildren(healthBadge(job.healthStatus));
    $("abj-d-info-schedule").textContent = job.schedule || "No fixed schedule (event/queue-driven)";
    $("abj-d-info-last").textContent = last ? formatDateTime(last.startedAt) : "Never Run";
    $("abj-d-info-next").textContent = job.schedule && job.nextExecutionAt
      ? `${formatNextExecution(job)} (${formatDateTime(job.nextExecutionAt, true)})`
      : "Not applicable";
    $("abj-d-info-desc").textContent = job.description;
    $("abj-d-health-note-text").textContent = job.healthReason || (hMeta ? hMeta.summary : "");

    // Section 2: Execution Statistics
    const totalRuns = jobExecutions.length;
    const completedRuns = jobExecutions.filter((exe) => exe.result === "completed").length;
    const failedRuns = jobExecutions.filter((exe) => exe.result === "failed").length;
    const partialRuns = jobExecutions.filter((exe) => exe.result === "completed_with_errors").length;
    const successRate = totalRuns > 0 ? `${Math.round((completedRuns / totalRuns) * 100)}%` : "\u2014";

    $("abj-d-stat-total").textContent = totalRuns.toLocaleString("en-US");
    $("abj-d-stat-success").textContent = completedRuns.toLocaleString("en-US");
    $("abj-d-stat-failed").textContent = failedRuns.toLocaleString("en-US");
    $("abj-d-stat-failed-note").textContent = partialRuns > 0
      ? `${failedRuns} failed \u00b7 ${partialRuns} completed with errors`
      : "Runs marked Failed";
    $("abj-d-stat-rate").textContent = successRate;
    $("abj-d-stat-rate-note").textContent = totalRuns > 0
      ? `${completedRuns} of ${totalRuns} fully completed`
      : "No executions recorded yet";

    // Section 3: Last Execution Details
    const inspectBtn = $("abj-d-last-inspect-btn");
    if (!last) {
      $("abj-d-last-empty").hidden = false;
      $("abj-d-last-grid").hidden = true;
      $("abj-d-last-error-box").hidden = true;
      inspectBtn.hidden = true;
    } else {
      $("abj-d-last-empty").hidden = true;
      $("abj-d-last-grid").hidden = false;
      inspectBtn.hidden = false;
      inspectBtn.onclick = () => openExecutionModal(last, inspectBtn);

      $("abj-d-last-id").textContent = last.id;
      $("abj-d-last-result").replaceChildren(resultBadge(last.result));
      $("abj-d-last-started").textContent = formatDateTime(last.startedAt);
      $("abj-d-last-completed").textContent = formatDateTime(last.completedAt);
      $("abj-d-last-duration").textContent = formatDuration(last.durationMs);
      $("abj-d-last-processed").textContent = last.processed.toLocaleString("en-US");
      $("abj-d-last-successful").textContent = last.successful.toLocaleString("en-US");
      $("abj-d-last-failed").textContent = last.failed.toLocaleString("en-US");

      const errorBox = $("abj-d-last-error-box");
      if (last.errorMessage) {
        $("abj-d-last-error-text").textContent = last.errorMessage;
        errorBox.hidden = false;
      } else {
        errorBox.hidden = true;
      }
    }

    // Section 4: Recent Execution History (Selected Job)
    $("abj-d-history-count").textContent = `${totalRuns} execution${totalRuns === 1 ? "" : "s"}`;
    $("abj-d-history-empty").hidden = totalRuns > 0;
    $("abj-d-history-table-wrap").hidden = totalRuns === 0;
    $("abj-d-history-cards").hidden = totalRuns === 0;
    if (totalRuns > 0) {
      $("abj-d-history-tbody").replaceChildren(...jobExecutions.map((exe) => buildExecutionRow(exe, false)));
      $("abj-d-history-cards").replaceChildren(...jobExecutions.map((exe) => buildExecutionCard(exe, false)));
    }

    // Section 5: Recent Errors
    const errorRuns = jobExecutions.filter(
      (exe) => exe.result === "failed" || exe.result === "completed_with_errors" || Boolean(exe.errorMessage)
    );
    $("abj-d-errors-count").textContent = `${errorRuns.length} error${errorRuns.length === 1 ? "" : "s"}`;
    $("abj-d-errors-empty").hidden = errorRuns.length > 0;
    $("abj-d-errors-list").hidden = errorRuns.length === 0;

    if (errorRuns.length > 0) {
      const errorItems = errorRuns.map((exe) => {
        const li = el("li", "abj-error-item");

        const top = el("div", "abj-error-item-top");
        const meta = el("div", "abj-error-item-meta");
        const idBtn = el("button", "abj-id-btn", exe.id);
        idBtn.type = "button";
        idBtn.addEventListener("click", () => openExecutionModal(exe, idBtn));
        meta.append(idBtn, resultBadge(exe.result));
        if (exe.failureDetails && exe.failureDetails.errorCode) {
          meta.append(el("span", "an-detail-section-pill abj-mono", exe.failureDetails.errorCode));
        }

        top.append(meta, el("time", "abj-error-item-time abj-mono", formatDateTime(exe.startedAt, true)));

        const foot = el("div", "abj-error-item-foot");
        foot.append(
          el("span", "", `${exe.failed} failed of ${exe.processed} processed`)
        );
        const inspect = el("button", "btn btn-glass an-btn-sm", "Inspect Error");
        inspect.type = "button";
        inspect.addEventListener("click", () => openExecutionModal(exe, inspect));
        foot.append(inspect);

        li.append(top, el("p", "abj-error-item-msg", exe.errorMessage || "Execution reported errors."), foot);
        return li;
      });
      $("abj-d-errors-list").replaceChildren(...errorItems);
    }
  }

  /* ------------------------------------------------------------------------
     Render & Data Loading
     ------------------------------------------------------------------------ */
  function render() {
    const isDetails = Boolean(state.activeJobId);
    $("abj-main-view").hidden = isDetails;
    $("abj-details").hidden = !isDetails;

    if (isDetails) {
      renderDetailsView();
    } else {
      setDocumentHeader(false);
      renderOverviewCards();
      renderJobsList();
      renderHistory();
    }
  }

  async function loadData() {
    state.status = "loading";
    render();

    try {
      const payload = await source.load({ mode: state.demoMode || "ready" });
      state.jobs = Array.isArray(payload.jobs) ? payload.jobs : [];
      state.executions = Array.isArray(payload.executions) ? payload.executions : [];
      state.status = "ready";
      populateJobFilterOptions();
    } catch {
      state.jobs = [];
      state.executions = [];
      state.status = "error";
    }

    render();
  }

  document.addEventListener("DOMContentLoaded", () => {
    initGuide();
    initModal();
    initNavigation();
    initFilters();
    loadData();
  });
})();
