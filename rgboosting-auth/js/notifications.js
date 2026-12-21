/**
 * RG Boosting Authentication — Toast Notifications & Inline Banner Helpers
 * Pure Vanilla JavaScript (ES6+)
 */

(() => {
  "use strict";

  const MAX_TOASTS = 3;
  const DEFAULT_DURATION = 5200;

  const ICONS = {
    success:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
    error:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
    warning:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
    info:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>',
    close:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>',
  };

  function getContainer() {
    return document.getElementById("toast-container");
  }

  function removeToast(toastEl) {
    if (!toastEl || toastEl.dataset.closing === "true") return;
    toastEl.dataset.closing = "true";
    toastEl.classList.remove("is-visible");
    toastEl.classList.add("is-closing");

    const prefersReduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    window.setTimeout(() => {
      if (toastEl.parentNode) {
        toastEl.parentNode.removeChild(toastEl);
      }
    }, prefersReduced ? 0 : 280);
  }

  /**
   * Show an accessible toast notification (XSS-safe textContent rendering).
   * @param {{ type?: 'success'|'error'|'warning'|'info', title?: string, message: string, duration?: number }} options
   */
  function showToast(options) {
    const container = getContainer();
    if (!container || !options || !options.message) return null;

    const type = ICONS[options.type] ? options.type : "info";
    const duration = typeof options.duration === "number" ? options.duration : DEFAULT_DURATION;
    const defaultTitles = {
      success: "Success",
      error: "Action Required",
      warning: "Notice",
      info: "Information",
    };

    // Enforce stack cap so notifications never clutter the screen
    const existing = container.querySelectorAll(".toast:not([data-closing='true'])");
    if (existing.length >= MAX_TOASTS) {
      removeToast(existing[0]);
    }

    const toast = document.createElement("div");
    toast.className = `toast toast-${type}`;
    toast.setAttribute("role", type === "error" ? "alert" : "status");

    const iconWrap = document.createElement("div");
    iconWrap.className = "toast-icon";
    iconWrap.innerHTML = ICONS[type];

    const body = document.createElement("div");
    body.className = "toast-body";

    const titleEl = document.createElement("p");
    titleEl.className = "toast-title";
    titleEl.textContent = options.title || defaultTitles[type];

    const msgEl = document.createElement("p");
    msgEl.className = "toast-message";
    msgEl.textContent = options.message;

    body.append(titleEl, msgEl);

    const closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "toast-close";
    closeBtn.setAttribute("aria-label", "Dismiss notification");
    closeBtn.innerHTML = ICONS.close;
    closeBtn.addEventListener("click", () => removeToast(toast));

    toast.append(iconWrap, body, closeBtn);

    let remaining = duration;
    let startTime = Date.now();
    let timerId = null;

    const startTimer = () => {
      if (duration <= 0) return;
      startTime = Date.now();
      timerId = window.setTimeout(() => removeToast(toast), remaining);
    };

    const pauseTimer = () => {
      if (!timerId) return;
      window.clearTimeout(timerId);
      timerId = null;
      remaining = Math.max(400, remaining - (Date.now() - startTime));
    };

    if (duration > 0) {
      const progress = document.createElement("span");
      progress.className = "toast-progress";
      progress.style.animationDuration = `${duration}ms`;
      toast.appendChild(progress);

      toast.addEventListener("mouseenter", pauseTimer);
      toast.addEventListener("mouseleave", startTimer);
      toast.addEventListener("focusin", pauseTimer);
      toast.addEventListener("focusout", startTimer);
    }

    container.appendChild(toast);
    window.requestAnimationFrame(() => {
      toast.classList.add("is-visible");
    });

    startTimer();
    return toast;
  }

  /**
   * Render an inline status banner inside an authentication form panel.
   * @param {HTMLElement|null} bannerEl
   * @param {{ type: 'success'|'error'|'warning'|'info', title: string, message: string } | null} state
   */
  function setInlineBanner(bannerEl, state) {
    if (!bannerEl) return;

    if (!state) {
      bannerEl.hidden = true;
      bannerEl.className = "inline-banner";
      bannerEl.textContent = "";
      return;
    }

    const type = ICONS[state.type] ? state.type : "info";
    bannerEl.className = `inline-banner is-${type}`;
    bannerEl.textContent = "";

    const iconHolder = document.createElement("span");
    iconHolder.setAttribute("aria-hidden", "true");
    iconHolder.innerHTML = ICONS[type];

    const copy = document.createElement("div");
    const strong = document.createElement("strong");
    strong.textContent = state.title;
    const text = document.createElement("span");
    text.textContent = state.message;
    copy.append(strong, text);

    bannerEl.append(iconHolder, copy);
    bannerEl.hidden = false;
  }

  window.RGNotifications = Object.freeze({
    show: showToast,
    success: (message, title = "Success", duration) =>
      showToast({ type: "success", title, message, duration }),
    error: (message, title = "Validation Error", duration) =>
      showToast({ type: "error", title, message, duration }),
    warning: (message, title = "Notice", duration) =>
      showToast({ type: "warning", title, message, duration }),
    info: (message, title = "Frontend Preview", duration) =>
      showToast({ type: "info", title, message, duration }),
    setBanner: setInlineBanner,
  });
})();
