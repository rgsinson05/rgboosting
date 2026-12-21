/**
 * RG Boosting Authentication — UI Controller & Future Backend Adapter
 * Pure Vanilla JavaScript (ES6+)
 *
 * SECURITY NOTICE:
 * - Frontend-only preview. No real authentication, email sending, or DB storage.
 * - NEVER stores passwords, emails, or credentials in localStorage/sessionStorage.
 * - Replace AuthService mock methods with real API fetch() calls during backend phase.
 */

(() => {
  "use strict";

  const V = window.RGValidation;
  const N = window.RGNotifications;

  /* ------------------------------------------------------------------------
     FUTURE BACKEND API ADAPTER (Swap mock promises with PHP/API endpoints)
     ------------------------------------------------------------------------ */
  const AuthService = {
    async login(payload) {
      // TODO (Backend phase):
      // return fetch("/api/login.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) });
      await delay(1050);
      return {
        simulated: true,
        identifier: payload.identifier,
        rememberPreference: Boolean(payload.remember),
      };
    },

    async register(payload) {
      // TODO (Backend phase):
      // return fetch("/api/register.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) });
      await delay(1250);
      return {
        simulated: true,
        username: payload.username,
        email: payload.email,
      };
    },

    async requestPasswordReset(email) {
      // TODO (Backend phase):
      // return fetch("/api/forgot-password.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ email }) });
      await delay(1100);
      return {
        simulated: true,
        email,
      };
    },
  };

  const VIEW_META = {
    login: { title: "Login | RG Boosting", headingId: "heading-login" },
    signup: { title: "Create Account | RG Boosting", headingId: "heading-signup" },
    forgot: { title: "Forgot Password | RG Boosting", headingId: "heading-forgot" },
  };

  function delay(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
  }

  function setButtonLoading(button, isLoading, loadingText) {
    if (!button) return;
    const labelEl = button.querySelector(".btn-label");

    if (isLoading) {
      if (labelEl && !button.dataset.defaultLabel) {
        button.dataset.defaultLabel = labelEl.textContent;
      }
      if (labelEl && loadingText) {
        labelEl.textContent = loadingText;
      }
      button.classList.add("is-loading");
      button.disabled = true;
      button.setAttribute("aria-busy", "true");
    } else {
      if (labelEl && button.dataset.defaultLabel) {
        labelEl.textContent = button.dataset.defaultLabel;
      }
      button.classList.remove("is-loading");
      button.disabled = false;
      button.removeAttribute("aria-busy");
    }
  }

  /* ------------------------------------------------------------------------
     1. VIEW ROUTER (Login / Sign Up / Forgot Password + ?view= URL Sync)
     ------------------------------------------------------------------------ */
  function createViewRouter() {
    const tabsWrap = document.getElementById("auth-tabs-wrap");
    const tabsList = tabsWrap ? tabsWrap.querySelector(".auth-tabs") : null;
    const tabButtons = document.querySelectorAll(".auth-tab[data-switch-view]");
    const viewPanels = document.querySelectorAll("[data-auth-view]");

    let activeView = "login";

    function normalizeView(raw) {
      const value = String(raw || "").trim().toLowerCase();
      return VIEW_META[value] ? value : "login";
    }

    function getInitialViewFromURL() {
      try {
        const params = new URLSearchParams(window.location.search);
        return normalizeView(params.get("view"));
      } catch (_err) {
        return "login";
      }
    }

    function syncURL(view, mode = "push") {
      if (!window.history || !window.location) return;
      try {
        const url = new URL(window.location.href);
        url.searchParams.set("view", view);
        if (mode === "replace") {
          window.history.replaceState({ view }, "", url.toString());
        } else if (mode === "push") {
          window.history.pushState({ view }, "", url.toString());
        }
      } catch (_err) {
        // Fallback silently for restricted file:// environments
      }
    }

    function switchView(nextView, { historyMode = "push", focusHeading = false } = {}) {
      const view = normalizeView(nextView);
      activeView = view;

      // Toggle visible panel with re-triggered fade/slide animation
      viewPanels.forEach((panel) => {
        const isMatch = panel.getAttribute("data-auth-view") === view;
        if (isMatch) {
          panel.hidden = false;
          panel.classList.remove("is-active");
          void panel.offsetWidth; // Reflow to restart subtle CSS animation
          panel.classList.add("is-active");
        } else {
          panel.hidden = true;
          panel.classList.remove("is-active");
        }
      });

      // Update tabs container visibility and sliding pill state
      if (tabsWrap && tabsList) {
        const showTabs = view === "login" || view === "signup";
        tabsWrap.hidden = !showTabs;
        if (showTabs) {
          tabsList.setAttribute("data-active", view);
        }
      }

      tabButtons.forEach((tab) => {
        const isMatch = tab.getAttribute("data-switch-view") === view;
        tab.classList.toggle("is-active", isMatch);
        tab.setAttribute("aria-selected", String(isMatch));
      });

      document.title = VIEW_META[view].title;

      if (historyMode !== "none") {
        syncURL(view, historyMode);
      }

      if (focusHeading) {
        const heading = document.getElementById(VIEW_META[view].headingId);
        if (heading) {
          heading.focus({ preventScroll: true });
        }
      }
    }

    // Bind all view-switching triggers across the card
    document.querySelectorAll("[data-switch-view]").forEach((trigger) => {
      trigger.addEventListener("click", () => {
        const targetView = trigger.getAttribute("data-switch-view");
        if (targetView && targetView !== activeView) {
          switchView(targetView, { historyMode: "push", focusHeading: true });
        }
      });
    });

    // Keyboard Left/Right arrow navigation between Login & Sign Up tabs
    if (tabsList) {
      tabsList.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
        event.preventDefault();
        const next = activeView === "login" ? "signup" : "login";
        switchView(next, { historyMode: "push", focusHeading: false });
        const targetTab = document.getElementById(`tab-${next}`);
        if (targetTab) targetTab.focus();
      });
    }

    // Sync view when user clicks browser Back/Forward
    window.addEventListener("popstate", () => {
      const view = getInitialViewFromURL();
      switchView(view, { historyMode: "none", focusHeading: false });
    });

    // Initialize from ?view= query parameter
    const initialView = getInitialViewFromURL();
    switchView(initialView, { historyMode: "replace", focusHeading: false });

    return { switchView, getActiveView: () => activeView };
  }

  /* ------------------------------------------------------------------------
     2. PASSWORD VISIBILITY TOGGLES
     ------------------------------------------------------------------------ */
  function initPasswordToggles() {
    document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const inputId = btn.getAttribute("data-toggle-password");
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        const isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";
        btn.setAttribute("aria-pressed", String(isHidden));

        const baseLabel = inputId === "signup-confirm-password" ? "confirm password" : "password";
        btn.setAttribute("aria-label", isHidden ? `Hide ${baseLabel}` : `Show ${baseLabel}`);
      });
    });
  }

  /* ------------------------------------------------------------------------
     3. LOGIN FORM HANDLER
     ------------------------------------------------------------------------ */
  function initLoginForm() {
    const form = document.getElementById("login-form");
    const identifierInput = document.getElementById("login-identifier");
    const passwordInput = document.getElementById("login-password");
    const rememberInput = document.getElementById("login-remember");
    const submitBtn = document.getElementById("login-submit-btn");
    const banner = document.getElementById("login-banner");
    const idError = document.getElementById("login-identifier-error");
    const pwdError = document.getElementById("login-password-error");

    if (!form || !identifierInput || !passwordInput || !submitBtn) return;

    let isSubmitting = false;

    const checkIdentifier = () => {
      const res = V.validateIdentifier(identifierInput.value);
      V.setFieldState(identifierInput, idError, res.valid ? "valid" : "invalid", res.message);
      return res;
    };

    const checkPassword = () => {
      const res = V.validateLoginPassword(passwordInput.value);
      V.setFieldState(passwordInput, pwdError, res.valid ? "valid" : "invalid", res.message);
      return res;
    };

    identifierInput.addEventListener("blur", () => {
      if (identifierInput.value.trim()) checkIdentifier();
    });
    identifierInput.addEventListener("input", () => {
      if (identifierInput.closest(".form-group")?.classList.contains("is-invalid")) {
        checkIdentifier();
      }
      N.setBanner(banner, null);
    });

    passwordInput.addEventListener("blur", () => {
      if (passwordInput.value) checkPassword();
    });
    passwordInput.addEventListener("input", () => {
      if (passwordInput.closest(".form-group")?.classList.contains("is-invalid")) {
        checkPassword();
      }
      N.setBanner(banner, null);
    });

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (isSubmitting) return;

      const idCheck = checkIdentifier();
      const pwdCheck = checkPassword();

      if (!idCheck.valid || !pwdCheck.valid) {
        const firstInvalid = !idCheck.valid ? identifierInput : passwordInput;
        firstInvalid.focus();
        N.error("Please fix the highlighted fields before logging in.", "Login Validation");
        return;
      }

      isSubmitting = true;
      N.setBanner(banner, null);
      setButtonLoading(submitBtn, true, "Signing in...");

      try {
        const result = await AuthService.login({
          identifier: identifierInput.value.trim(),
          passwordLength: passwordInput.value.length, // Do not persist or log raw password
          remember: rememberInput ? rememberInput.checked : false,
        });

        // Clear password field after simulated request as good security hygiene
        passwordInput.value = "";
        V.setFieldState(passwordInput, pwdError, "idle");

        const noticeMessage = result.rememberPreference
          ? "Inputs passed validation. No real account was authenticated (backend not connected yet), and no credentials were stored."
          : "Inputs passed validation. No real account was authenticated because this is a frontend preview.";

        N.setBanner(banner, {
          type: "info",
          title: "Simulated Login Successful",
          message: noticeMessage,
        });
        N.success(
          "Demo login flow completed. No real session was created.",
          "Frontend Simulation"
        );
      } catch (_err) {
        N.setBanner(banner, {
          type: "error",
          title: "Unable to Complete Request",
          message: "Something went wrong while running the simulation. Please try again.",
        });
        N.error("Simulation error occurred. Please try again.");
      } finally {
        isSubmitting = false;
        setButtonLoading(submitBtn, false);
      }
    });
  }

  /* ------------------------------------------------------------------------
     4. SIGN UP / REGISTRATION FORM HANDLER + LIVE STRENGTH METER
     ------------------------------------------------------------------------ */
  function initSignupForm() {
    const form = document.getElementById("signup-form");
    const usernameInput = document.getElementById("signup-username");
    const usernameCounter = document.getElementById("username-counter");
    const emailInput = document.getElementById("signup-email");
    const passwordInput = document.getElementById("signup-password");
    const confirmInput = document.getElementById("signup-confirm-password");
    const termsInput = document.getElementById("signup-terms");
    const submitBtn = document.getElementById("signup-submit-btn");
    const banner = document.getElementById("signup-banner");

    const usernameError = document.getElementById("signup-username-error");
    const emailError = document.getElementById("signup-email-error");
    const passwordError = document.getElementById("signup-password-error");
    const confirmError = document.getElementById("signup-confirm-error");
    const confirmFeedback = document.getElementById("signup-confirm-feedback");
    const termsError = document.getElementById("signup-terms-error");

    const strengthBox = document.getElementById("password-strength-box");
    const strengthScore = document.getElementById("strength-score");
    const strengthLabel = document.getElementById("strength-label");
    const ruleItems = strengthBox ? strengthBox.querySelectorAll("[data-rule]") : [];

    if (
      !form ||
      !usernameInput ||
      !emailInput ||
      !passwordInput ||
      !confirmInput ||
      !termsInput ||
      !submitBtn
    ) {
      return;
    }

    let isSubmitting = false;

    function updateUsernameCounter() {
      if (!usernameCounter) return;
      const len = usernameInput.value.trim().length;
      usernameCounter.textContent = `${len}/20`;
      usernameCounter.classList.remove("is-valid", "is-invalid");
      if (len >= 3 && len <= 20 && V.validateUsername(usernameInput.value).valid) {
        usernameCounter.classList.add("is-valid");
      } else if (len > 0 && !V.validateUsername(usernameInput.value).valid) {
        usernameCounter.classList.add("is-invalid");
      }
    }

    function updatePasswordStrengthUI() {
      const evaluation = V.evaluatePasswordStrength(passwordInput.value);
      if (strengthBox) {
        strengthBox.setAttribute("data-strength", evaluation.level);
      }
      if (strengthScore) {
        strengthScore.textContent = `${evaluation.passedCount}/5`;
      }
      if (strengthLabel) {
        strengthLabel.textContent = evaluation.label;
      }
      ruleItems.forEach((item) => {
        const key = item.getAttribute("data-rule");
        item.classList.toggle("is-met", Boolean(evaluation.rules[key]));
      });
    }

    function checkUsername() {
      const res = V.validateUsername(usernameInput.value);
      V.setFieldState(usernameInput, usernameError, res.valid ? "valid" : "invalid", res.message);
      return res;
    }

    function checkEmail() {
      const res = V.validateEmail(emailInput.value);
      V.setFieldState(emailInput, emailError, res.valid ? "valid" : "invalid", res.message);
      return res;
    }

    function checkPassword() {
      const res = V.validateSignupPassword(passwordInput.value);
      V.setFieldState(passwordInput, passwordError, res.valid ? "valid" : "invalid", res.message);
      return res;
    }

    function checkConfirmPassword({ silentIfEmpty = false } = {}) {
      if (silentIfEmpty && !confirmInput.value) {
        V.setFieldState(confirmInput, confirmError, "idle");
        if (confirmFeedback) confirmFeedback.hidden = true;
        return { valid: false, message: "" };
      }

      const res = V.validateConfirmPassword(passwordInput.value, confirmInput.value);
      V.setFieldState(confirmInput, confirmError, res.valid ? "valid" : "invalid", res.message);

      if (confirmFeedback) {
        if (res.valid) {
          confirmFeedback.textContent = "Passwords match.";
          confirmFeedback.hidden = false;
        } else {
          confirmFeedback.textContent = "";
          confirmFeedback.hidden = true;
        }
      }
      return res;
    }

    function checkTerms() {
      const res = V.validateTerms(termsInput.checked);
      V.setFieldState(termsInput, termsError, res.valid ? "valid" : "invalid", res.message);
      return res;
    }

    // Live listeners
    usernameInput.addEventListener("input", () => {
      updateUsernameCounter();
      if (usernameInput.value.trim().length > 0) {
        checkUsername();
      } else {
        V.setFieldState(usernameInput, usernameError, "idle");
      }
      N.setBanner(banner, null);
    });
    usernameInput.addEventListener("blur", () => {
      if (usernameInput.value.trim()) checkUsername();
    });

    emailInput.addEventListener("blur", () => {
      if (emailInput.value.trim()) checkEmail();
    });
    emailInput.addEventListener("input", () => {
      if (emailInput.closest(".form-group")?.classList.contains("is-invalid")) {
        checkEmail();
      }
      N.setBanner(banner, null);
    });

    passwordInput.addEventListener("input", () => {
      updatePasswordStrengthUI();
      if (passwordInput.closest(".form-group")?.classList.contains("is-invalid")) {
        checkPassword();
      }
      if (confirmInput.value) {
        checkConfirmPassword({ silentIfEmpty: true });
      }
      N.setBanner(banner, null);
    });
    passwordInput.addEventListener("blur", () => {
      if (passwordInput.value) checkPassword();
    });

    confirmInput.addEventListener("input", () => {
      checkConfirmPassword({ silentIfEmpty: true });
      N.setBanner(banner, null);
    });
    confirmInput.addEventListener("blur", () => {
      if (confirmInput.value) checkConfirmPassword();
    });

    termsInput.addEventListener("change", () => {
      checkTerms();
    });

    // Reset strength meter helper
    function resetSignupVisuals() {
      form.reset();
      updateUsernameCounter();
      updatePasswordStrengthUI();
      [usernameInput, emailInput, passwordInput, confirmInput, termsInput].forEach((el) => {
        V.setFieldState(el, null, "idle");
      });
      [usernameError, emailError, passwordError, confirmError, termsError].forEach((el) => {
        if (el) {
          el.textContent = "";
          el.hidden = true;
        }
      });
      if (confirmFeedback) {
        confirmFeedback.textContent = "";
        confirmFeedback.hidden = true;
      }
      // Reset password inputs back to masked
      [passwordInput, confirmInput].forEach((input) => {
        input.type = "password";
        const toggle = document.querySelector(`[data-toggle-password="${input.id}"]`);
        if (toggle) {
          toggle.setAttribute("aria-pressed", "false");
          toggle.setAttribute(
            "aria-label",
            input.id === "signup-confirm-password" ? "Show confirm password" : "Show password"
          );
        }
      });
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (isSubmitting) return;

      const uCheck = checkUsername();
      const eCheck = checkEmail();
      const pCheck = checkPassword();
      const cCheck = checkConfirmPassword();
      const tCheck = checkTerms();

      const allValid = uCheck.valid && eCheck.valid && pCheck.valid && cCheck.valid && tCheck.valid;
      if (!allValid) {
        const firstInvalid = [
          [uCheck.valid, usernameInput],
          [eCheck.valid, emailInput],
          [pCheck.valid, passwordInput],
          [cCheck.valid, confirmInput],
          [tCheck.valid, termsInput],
        ].find(([valid]) => !valid)?.[1];
        if (firstInvalid) firstInvalid.focus();

        N.error("Please review and complete all required fields.", "Registration Validation");
        return;
      }

      isSubmitting = true;
      N.setBanner(banner, null);
      setButtonLoading(submitBtn, true, "Creating account...");

      try {
        const usernameVal = usernameInput.value.trim();
        await AuthService.register({
          username: usernameVal,
          email: emailInput.value.trim(),
          // Raw passwords are intentionally omitted from mock storage/logging
        });

        resetSignupVisuals();

        N.setBanner(banner, {
          type: "success",
          title: "Registration Simulation Complete",
          message: `All fields for "${usernameVal}" passed validation. No account was created or stored because backend integration is pending.`,
        });
        N.success(
          "Demo registration validated successfully. No credentials were saved.",
          "Account Preview Ready"
        );
      } catch (_err) {
        N.setBanner(banner, {
          type: "error",
          title: "Unable to Complete Registration",
          message: "An unexpected error occurred during simulation. Please try again.",
        });
        N.error("Could not complete simulated registration.");
      } finally {
        isSubmitting = false;
        setButtonLoading(submitBtn, false);
      }
    });
  }

  /* ------------------------------------------------------------------------
     5. FORGOT PASSWORD FORM HANDLER
     ------------------------------------------------------------------------ */
  function initForgotForm() {
    const form = document.getElementById("forgot-form");
    const emailInput = document.getElementById("forgot-email");
    const emailError = document.getElementById("forgot-email-error");
    const submitBtn = document.getElementById("forgot-submit-btn");
    const banner = document.getElementById("forgot-banner");
    const confirmation = document.getElementById("forgot-confirmation");
    const confirmedEmailEl = document.getElementById("forgot-confirmed-email");
    const resetAgainBtn = document.getElementById("forgot-reset-again-btn");

    if (!form || !emailInput || !submitBtn || !confirmation) return;

    let isSubmitting = false;

    const checkEmail = () => {
      const res = V.validateEmail(emailInput.value);
      V.setFieldState(emailInput, emailError, res.valid ? "valid" : "invalid", res.message);
      return res;
    };

    emailInput.addEventListener("blur", () => {
      if (emailInput.value.trim()) checkEmail();
    });
    emailInput.addEventListener("input", () => {
      if (emailInput.closest(".form-group")?.classList.contains("is-invalid")) {
        checkEmail();
      }
      N.setBanner(banner, null);
    });

    if (resetAgainBtn) {
      resetAgainBtn.addEventListener("click", () => {
        confirmation.hidden = true;
        form.hidden = false;
        form.reset();
        V.setFieldState(emailInput, emailError, "idle");
        N.setBanner(banner, null);
        emailInput.focus();
      });
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (isSubmitting) return;

      const emailCheck = checkEmail();
      if (!emailCheck.valid) {
        emailInput.focus();
        N.error("Please enter a valid email address.", "Reset Password");
        return;
      }

      isSubmitting = true;
      N.setBanner(banner, null);
      setButtonLoading(submitBtn, true, "Sending instructions...");

      try {
        const emailVal = emailInput.value.trim();
        await AuthService.requestPasswordReset(emailVal);

        if (confirmedEmailEl) {
          confirmedEmailEl.textContent = emailVal;
        }
        form.hidden = true;
        confirmation.hidden = false;

        N.success(
          "Reset flow simulated. No actual email has been sent.",
          "Recovery Simulation"
        );
      } catch (_err) {
        N.setBanner(banner, {
          type: "error",
          title: "Simulation Failed",
          message: "Unable to simulate password recovery right now. Please try again.",
        });
        N.error("Password reset simulation failed.");
      } finally {
        isSubmitting = false;
        setButtonLoading(submitBtn, false);
      }
    });
  }

  /* ------------------------------------------------------------------------
     6. ACCESSIBLE LEGAL MODAL (Terms & Conditions / Privacy Policy)
     ------------------------------------------------------------------------ */
  function initLegalModal() {
    const backdrop = document.getElementById("legal-modal-backdrop");
    const dialog = document.getElementById("legal-modal");
    const closeBtn = document.getElementById("legal-modal-close");
    const dismissBtn = document.getElementById("legal-modal-dismiss-btn");
    const agreeBtn = document.getElementById("legal-modal-agree-btn");
    const titleEl = document.getElementById("legal-modal-title");
    const subtitleEl = document.getElementById("legal-modal-subtitle");
    const modalTabs = document.querySelectorAll("[data-modal-doc]");
    const docTerms = document.getElementById("modal-doc-terms");
    const docPrivacy = document.getElementById("modal-doc-privacy");
    const modalBody = document.getElementById("legal-modal-body");
    const termsCheckbox = document.getElementById("signup-terms");

    if (!backdrop || !dialog || !titleEl || !docTerms || !docPrivacy) return;

    let lastFocused = null;
    let closeTimer = null;

    const DOC_COPY = {
      terms: {
        title: "Terms & Conditions",
        subtitle: "Draft placeholder policy for frontend review.",
      },
      privacy: {
        title: "Privacy Policy",
        subtitle: "How RG Boosting plans to handle account data.",
      },
    };

    function setActiveDoc(docKey) {
      const key = docKey === "privacy" ? "privacy" : "terms";
      titleEl.textContent = DOC_COPY[key].title;
      if (subtitleEl) subtitleEl.textContent = DOC_COPY[key].subtitle;

      docTerms.hidden = key !== "terms";
      docPrivacy.hidden = key !== "privacy";

      modalTabs.forEach((tab) => {
        const active = tab.getAttribute("data-modal-doc") === key;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", String(active));
      });

      if (modalBody) modalBody.scrollTop = 0;
    }

    function openModal(docKey, triggerEl) {
      window.clearTimeout(closeTimer);
      lastFocused = triggerEl || document.activeElement;
      setActiveDoc(docKey);

      backdrop.hidden = false;
      document.body.classList.add("modal-open");

      window.requestAnimationFrame(() => {
        backdrop.classList.add("is-open");
        if (closeBtn) closeBtn.focus();
      });
    }

    function closeModal() {
      backdrop.classList.remove("is-open");
      document.body.classList.remove("modal-open");

      const prefersReduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      closeTimer = window.setTimeout(() => {
        backdrop.hidden = true;
        if (lastFocused && typeof lastFocused.focus === "function") {
          lastFocused.focus();
        }
      }, prefersReduced ? 0 : 250);
    }

    function trapFocus(event) {
      if (event.key !== "Tab" || backdrop.hidden) return;
      const focusable = Array.from(
        dialog.querySelectorAll(
          'button:not([disabled]), [href], input:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
      ).filter((el) => el.offsetParent !== null);

      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];

      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }

    document.querySelectorAll("[data-open-modal]").forEach((trigger) => {
      trigger.addEventListener("click", () => {
        openModal(trigger.getAttribute("data-open-modal"), trigger);
      });
    });

    modalTabs.forEach((tab) => {
      tab.addEventListener("click", () => {
        setActiveDoc(tab.getAttribute("data-modal-doc"));
      });
    });

    if (closeBtn) closeBtn.addEventListener("click", closeModal);
    if (dismissBtn) dismissBtn.addEventListener("click", closeModal);
    if (agreeBtn) {
      agreeBtn.addEventListener("click", () => {
        if (termsCheckbox) {
          termsCheckbox.checked = true;
          termsCheckbox.dispatchEvent(new Event("change", { bubbles: true }));
        }
        closeModal();
        N.info("Terms & Conditions agreement checked.", "Policy Reviewed", 3000);
      });
    }

    backdrop.addEventListener("click", (event) => {
      if (event.target === backdrop) closeModal();
    });

    document.addEventListener("keydown", (event) => {
      if (backdrop.hidden) return;
      if (event.key === "Escape") {
        event.preventDefault();
        closeModal();
      } else {
        trapFocus(event);
      }
    });
  }

  /* ------------------------------------------------------------------------
     BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    createViewRouter();
    initPasswordToggles();
    initLoginForm();
    initSignupForm();
    initForgotForm();
    initLegalModal();
  });
})();
