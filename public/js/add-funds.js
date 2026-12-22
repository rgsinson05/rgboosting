/**
 * RG Boosting — Add Funds Page Interactions
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 *
 * Responsibilities:
 * - Clipboard API copy buttons (GCash number & transaction references) with feedback
 * - Accessible fullscreen QR code modal (smooth transitions, Escape, backdrop click,
 *   body scroll lock, focus trap, and focus restoration)
 */

(() => {
  "use strict";

  const COPY_RESET_MS = 1800;
  const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    "input:not([disabled])",
    "select:not([disabled])",
    "textarea:not([disabled])",
    "[tabindex]:not([tabindex='-1'])",
  ].join(", ");

  const copyTimers = new WeakMap();

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  /* ------------------------------------------------------------------------
     1. CLIPBOARD HELPER & COPY BUTTON FEEDBACK
     ------------------------------------------------------------------------ */
  async function writeToClipboard(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === "function" && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
      return;
    }

    // Fallback for non-secure HTTP dev contexts or older browsers
    const textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.setAttribute("readonly", "");
    textarea.style.position = "fixed";
    textarea.style.left = "-9999px";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.select();

    const copied = document.execCommand("copy");
    document.body.removeChild(textarea);

    if (!copied) {
      throw new Error("Clipboard copy command failed.");
    }
  }

  function showCopiedButtonState(button) {
    const labelEl = button.querySelector(".af-copy-text");
    const defaultLabel = button.getAttribute("data-copy-default") || "Copy";

    const existingTimer = copyTimers.get(button);
    if (existingTimer) {
      window.clearTimeout(existingTimer);
    }

    button.classList.add("is-copied");
    if (labelEl) {
      labelEl.textContent = "Copied!";
    }

    const timerId = window.setTimeout(() => {
      button.classList.remove("is-copied");
      if (labelEl) {
        labelEl.textContent = defaultLabel;
      }
      copyTimers.delete(button);
    }, COPY_RESET_MS);

    copyTimers.set(button, timerId);
  }

  function initCopyButtons() {
    document.addEventListener("click", async (event) => {
      const button = event.target.closest("[data-copy-value]");
      if (!button) return;

      const value = button.getAttribute("data-copy-value") || "";
      const label = button.getAttribute("data-copy-label") || "Value";
      if (!value) return;

      try {
        await writeToClipboard(value);
        showCopiedButtonState(button);
        notify("success", `Copied ${value} to clipboard.`, `${label} Copied`);
      } catch {
        notify("warning", `Unable to copy automatically. Value: ${value}`, "Copy Unavailable");
      }
    });
  }

  /* ------------------------------------------------------------------------
     2. FULLSCREEN ACCESSIBLE QR CODE MODAL
     ------------------------------------------------------------------------ */
  function initQrModal() {
    const trigger = document.getElementById("af-qr-trigger");
    const backdrop = document.getElementById("af-qr-modal-backdrop");
    const modal = document.getElementById("af-qr-modal");
    const closeBtn = document.getElementById("af-qr-modal-close");

    if (!trigger || !backdrop || !modal || !closeBtn) return;

    let isOpen = false;
    let lastFocused = null;

    // Ensure modal cannot receive keyboard focus while closed
    if ("inert" in backdrop) {
      backdrop.inert = true;
    }

    const openModal = () => {
      if (isOpen) return;
      isOpen = true;
      lastFocused = document.activeElement;

      if ("inert" in backdrop) {
        backdrop.inert = false;
      }
      backdrop.setAttribute("aria-hidden", "false");
      trigger.setAttribute("aria-expanded", "true");
      document.body.classList.add("modal-open");

      // Trigger smooth CSS transition on the next animation frame
      window.requestAnimationFrame(() => {
        backdrop.classList.add("is-open");
        closeBtn.focus({ preventScroll: true });
      });
    };

    const closeModal = () => {
      if (!isOpen) return;
      isOpen = false;

      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
      trigger.setAttribute("aria-expanded", "false");
      document.body.classList.remove("modal-open");

      if ("inert" in backdrop) {
        backdrop.inert = true;
      }

      if (lastFocused && typeof lastFocused.focus === "function") {
        lastFocused.focus({ preventScroll: true });
      }
      lastFocused = null;
    };

    const trapFocus = (event) => {
      if (!isOpen || event.key !== "Tab") return;

      const focusable = Array.from(modal.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
        (el) => el.offsetParent !== null
      );

      if (focusable.length === 0) {
        event.preventDefault();
        modal.focus();
        return;
      }

      const first = focusable[0];
      const last = focusable[focusable.length - 1];

      if (event.shiftKey) {
        if (document.activeElement === first || document.activeElement === modal) {
          event.preventDefault();
          last.focus();
        }
      } else if (document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    };

    trigger.addEventListener("click", openModal);
    closeBtn.addEventListener("click", closeModal);

    backdrop.addEventListener("click", (event) => {
      if (event.target === backdrop) {
        closeModal();
      }
    });

    document.addEventListener("keydown", (event) => {
      if (!isOpen) return;

      if (event.key === "Escape") {
        event.preventDefault();
        closeModal();
        return;
      }

      trapFocus(event);
    });
  }

  /* ------------------------------------------------------------------------
     3. BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initCopyButtons();
    initQrModal();
  });
})();
