/**
 * RG Boosting — Global Theme System (Client Website)
 * Pure Vanilla JavaScript (ES6+), CSP-safe.
 *
 * Responsibilities:
 * - Single shared theme preference ('light' | 'dark') across client pages.
 * - Initial-only system preference detection (does NOT react to later OS changes).
 * - Storage fallback chain (all try-catch protected):
 *     1. localStorage ('rg_theme')
 *     2. sessionStorage ('rg_theme')
 *     3. in-memory currentTheme variable
 *     4. System Preference -> default 'light'
 * - Cross-tab synchronization via window 'storage' event when localStorage works.
 * - Synchronized 350ms theme transition + Sun/Moon morph ONLY on explicit theme change.
 * - Accessible tooltip & ARIA label updates on all [data-theme-toggle] buttons.
 * - Never reloads pages or resets form/page state.
 */

(() => {
  "use strict";

  const STORAGE_KEY = "rg_theme";
  const TRANSITION_CLASS = "rg-theme-transitioning";
  const TRANSITION_DURATION_MS = 380;
  const THEME_COLORS = Object.freeze({
    light: "#F0F6FF",
    dark: "#070B14",
  });

  let currentTheme = "light";
  let transitionTimer = null;
  let localStorageAvailable = false;

  function isValidTheme(value) {
    return value === "light" || value === "dark";
  }

  function detectLocalStorage() {
    try {
      const probeKey = "__rg_theme_probe__";
      window.localStorage.setItem(probeKey, "1");
      window.localStorage.removeItem(probeKey);
      return true;
    } catch {
      return false;
    }
  }

  function readSavedTheme() {
    try {
      const value = window.localStorage.getItem(STORAGE_KEY);
      if (isValidTheme(value)) return value;
    } catch {
      // Ignore storage access restrictions
    }

    try {
      const value = window.sessionStorage.getItem(STORAGE_KEY);
      if (isValidTheme(value)) return value;
    } catch {
      // Ignore storage access restrictions
    }

    return null;
  }

  function detectSystemTheme() {
    try {
      if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
        return "dark";
      }
      if (window.matchMedia && window.matchMedia("(prefers-color-scheme: light)").matches) {
        return "light";
      }
    } catch {
      // Ignore media query errors
    }
    return "light";
  }

  function persistTheme(theme) {
    let saved = false;
    try {
      window.localStorage.setItem(STORAGE_KEY, theme);
      saved = true;
    } catch {
      // Step 2: Fallback to sessionStorage
    }

    if (!saved) {
      try {
        window.sessionStorage.setItem(STORAGE_KEY, theme);
        saved = true;
      } catch {
        // Step 3: In-memory currentTheme remains the active session fallback
      }
    }

    return saved;
  }

  function prefersReducedMotion() {
    try {
      return Boolean(
        window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches
      );
    } catch {
      return false;
    }
  }

  function updateMetaThemeColor(theme) {
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
      meta.setAttribute("content", THEME_COLORS[theme] || THEME_COLORS.light);
    }
  }

  function updateToggleButtons(theme) {
    const nextLabel = theme === "light" ? "Switch to Dark Mode" : "Switch to Light Mode";
    const isDark = theme === "dark";

    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.setAttribute("aria-label", nextLabel);
      btn.setAttribute("aria-pressed", String(isDark));
      btn.setAttribute("data-tooltip", nextLabel);
      btn.removeAttribute("title");
    });
  }

  function applyTheme(nextTheme, { animate = false } = {}) {
    const resolved = isValidTheme(nextTheme) ? nextTheme : "light";
    const root = document.documentElement;
    const prevTheme = root.getAttribute("data-theme");
    const shouldAnimate = animate && prevTheme !== resolved && !prefersReducedMotion();

    currentTheme = resolved;

    if (shouldAnimate) {
      root.classList.add(TRANSITION_CLASS);
      if (transitionTimer !== null) {
        window.clearTimeout(transitionTimer);
      }
      // Force style commit so morph/transitions start synchronously across properties
      void root.offsetWidth;
    }

    root.setAttribute("data-theme", resolved);
    root.style.colorScheme = resolved;
    updateMetaThemeColor(resolved);
    updateToggleButtons(resolved);

    if (shouldAnimate) {
      transitionTimer = window.setTimeout(() => {
        root.classList.remove(TRANSITION_CLASS);
        transitionTimer = null;
      }, TRANSITION_DURATION_MS);
    }

    try {
      window.dispatchEvent(
        new CustomEvent("rg:themechange", { detail: { theme: resolved, animated: shouldAnimate } })
      );
    } catch {
      // Ignore environments without CustomEvent constructor
    }
  }

  function setTheme(nextTheme, { animate = true, persist = true } = {}) {
    const resolved = isValidTheme(nextTheme) ? nextTheme : "light";
    if (persist) {
      persistTheme(resolved);
    }
    applyTheme(resolved, { animate });
  }

  function toggleTheme() {
    const next = currentTheme === "light" ? "dark" : "light";
    setTheme(next, { animate: true, persist: true });
  }

  function init() {
    localStorageAvailable = detectLocalStorage();

    // Sync with attribute already set by head-init.php to avoid any re-morph on load
    const attrTheme = document.documentElement.getAttribute("data-theme");
    const initialTheme = isValidTheme(attrTheme)
      ? attrTheme
      : readSavedTheme() || detectSystemTheme();

    applyTheme(initialTheme, { animate: false });

    // Delegate click handler so toggles always work without duplicate listeners
    document.addEventListener("click", (event) => {
      const target = event.target;
      if (!target || typeof target.closest !== "function") return;
      const toggleBtn = target.closest("[data-theme-toggle]");
      if (!toggleBtn) return;

      toggleTheme();
    });

    // Cross-tab synchronization when localStorage is available
    if (localStorageAvailable) {
      window.addEventListener("storage", (event) => {
        if (event.key !== STORAGE_KEY) return;
        if (!isValidTheme(event.newValue)) return;
        if (event.newValue === currentTheme) return;

        applyTheme(event.newValue, { animate: true });
      });
    }
  }

  // Expose safe read/write API for client scripts
  window.RGTheme = Object.freeze({
    get: () => currentTheme,
    set: (theme) => setTheme(theme, { animate: true, persist: true }),
    toggle: toggleTheme,
    syncButtons: () => updateToggleButtons(currentTheme),
  });

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init, { once: true });
  } else {
    init();
  }
})();
