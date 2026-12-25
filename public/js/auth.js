/**
 * RG Boosting Authentication — UI Controller & PHP API Adapter
 * Pure Vanilla JavaScript (ES6+)
 *
 * SECURITY NOTICE:
 * - Authentication is performed by the PHP API under /api/auth/*.php.
 * - Passwords are sent only inside the JSON POST body over the current origin.
 * - NEVER stores passwords, emails, or credentials in localStorage/sessionStorage.
 * - All state-changing requests carry the session CSRF token in X-CSRF-Token.
 */

(() => {
  "use strict";

  const V = window.RGValidation;
  const N = window.RGNotifications;

  /* ------------------------------------------------------------------------
     AUTH CONFIGURATION (injected by login.php into window.RG_AUTH_CONFIG)
     ------------------------------------------------------------------------ */
  const AUTH_CONFIG = Object.assign(
    {
      csrfToken: "",
      apiBase: "/api/auth",
      dashboardUrl: "/dashboard.php",
      initialView: "",
    },
    window.RG_AUTH_CONFIG || {}
  );

  function readMeta(name) {
    const el = document.querySelector(`meta[name="${name}"]`);
    return el ? el.getAttribute("content") || "" : "";
  }

  function getCsrfToken() {
    return AUTH_CONFIG.csrfToken || readMeta("csrf-token");
  }

  class ApiError extends Error {
    constructor(message, { status = 0, code = "error", errors = {}, payload = null } = {}) {
      super(message);
      this.name = "ApiError";
      this.status = status;
      this.code = code;
      this.errors = errors || {};
      this.payload = payload;
    }
  }

  /* ------------------------------------------------------------------------
     REAL BACKEND API ADAPTER (PHP + MySQL)
     ------------------------------------------------------------------------ */
  const AuthService = {
    async request(endpoint, payload, { timeoutMs = 15000 } = {}) {
      const controller = new AbortController();
      const timeoutId = window.setTimeout(() => controller.abort(), timeoutMs);

      try {
        const response = await fetch(`${AUTH_CONFIG.apiBase}/${endpoint}`, {
          method: "POST",
          credentials: "same-origin",
          cache: "no-store",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-Token": getCsrfToken(),
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify(payload),
          signal: controller.signal,
        });

        let data = null;
        const text = await response.text();
        if (text) {
          try {
            data = JSON.parse(text);
          } catch (_parseErr) {
            throw new ApiError("The server returned an unexpected response. Please try again.", {
              status: response.status,
              code: "invalid_response",
            });
          }
        }

        if (!response.ok || !data || data.success !== true) {
          const message =
            (data && typeof data.message === "string" && data.message) ||
            "The request could not be completed. Please try again.";
          throw new ApiError(message, {
            status: response.status,
            code: (data && data.code) || "request_failed",
            errors: (data && data.errors) || {},
            payload: data,
          });
        }

        if (data.csrfToken && typeof data.csrfToken === "string") {
          AUTH_CONFIG.csrfToken = data.csrfToken;
        }
        return data;
      } catch (err) {
        if (err instanceof ApiError) throw err;
        if (err && err.name === "AbortError") {
          throw new ApiError("The request timed out. Please check your connection and try again.", {
            code: "timeout",
          });
        }
        throw new ApiError("Unable to reach the server. Please check your connection and try again.", {
          code: "network_error",
        });
      } finally {
        window.clearTimeout(timeoutId);
      }
    },

    async login(payload) {
      return this.request("login.php", {
        identifier: payload.identifier,
        password: payload.password,
      });
    },

    async register(payload) {
      return this.request("register.php", {
        username: payload.username,
        email: payload.email,
        password: payload.password,
        confirmPassword: payload.confirmPassword,
        terms: Boolean(payload.terms),
      });
    },

    async requestPasswordReset(email) {
      return this.request("forgot-password.php", { email });
    },
  };

  const VIEW_META = {
    login: { title: "Login | RG Boosting", headingId: "heading-login" },
    signup: { title: "Create Account | RG Boosting", headingId: "heading-signup" },
    forgot: { title: "Forgot Password | RG Boosting", headingId: "heading-forgot" },
  };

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

    // Initialize from server-injected view, then the ?view= query parameter
    const initialView = normalizeView(
      AUTH_CONFIG.initialView || getInitialViewFromURL()
    );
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
    const submitBtn = document.getElementById("login-submit-btn");
    const banner = document.getElementById("login-banner");
    const suspendedNotice = document.getElementById("login-suspended-notice");
    const suspendedReasonEl = document.getElementById("login-suspended-reason");
    const idError = document.getElementById("login-identifier-error");
    const pwdError = document.getElementById("login-password-error");

    if (!form || !identifierInput || !passwordInput || !submitBtn) return;

    let isSubmitting = false;

    const hideSuspendedNotice = () => {
      if (suspendedNotice) suspendedNotice.hidden = true;
      if (suspendedReasonEl) suspendedReasonEl.textContent = "";
    };

    const showSuspendedNotice = (reason) => {
      N.setBanner(banner, null);
      if (suspendedReasonEl) {
        suspendedReasonEl.textContent = reason || "No reason provided.";
      }
      if (suspendedNotice) suspendedNotice.hidden = false;
    };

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
      hideSuspendedNotice();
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

      hideSuspendedNotice();

      const idCheck = checkIdentifier();
      const pwdCheck = checkPassword();

      if (!idCheck.valid || !pwdCheck.valid) {
        const firstInvalid = !idCheck.valid ? identifierInput : passwordInput;
        firstInvalid.focus();
        N.error("Please fix the highlighted fields before logging in.", "Login Validation");
        return;
      }

      // Frontend mock account status check (Phase 4 suspension notice preview).
      const usersSource = window.RGAdminUsersSource;
      if (usersSource && typeof usersSource.findByIdentifier === "function") {
        const mockUser = usersSource.findByIdentifier(identifierInput.value.trim());
        if (mockUser && mockUser.accountStatus === "suspended") {
          const reason = typeof usersSource.getSuspensionReason === "function"
            ? usersSource.getSuspensionReason(mockUser.userId)
            : mockUser.suspensionReason;
          showSuspendedNotice(reason);
          passwordInput.value = "";
          V.setFieldState(passwordInput, pwdError, "idle");
          return;
        }
      }

      isSubmitting = true;
      N.setBanner(banner, null);
      setButtonLoading(submitBtn, true, "Signing in...");

      try {
        const result = await AuthService.login({
          identifier: identifierInput.value.trim(),
          password: passwordInput.value,
        });

        // Clear password field after the request as good security hygiene
        passwordInput.value = "";
        V.setFieldState(passwordInput, pwdError, "idle");
        N.setBanner(banner, {
          type: "success",
          title: "Login Successful",
          message: "Redirecting you to your dashboard...",
        });
        N.success("Welcome back! Opening your dashboard.", "Signed In");

        window.setTimeout(() => {
          window.location.assign((result && result.redirect) || AUTH_CONFIG.dashboardUrl || "/dashboard.php");
        }, 450);
      } catch (err) {
        const fieldErrors = err && err.errors ? err.errors : {};

        if (fieldErrors.identifier) {
          V.setFieldState(identifierInput, idError, "invalid", fieldErrors.identifier);
        }
        if (fieldErrors.password) {
          V.setFieldState(passwordInput, pwdError, "invalid", fieldErrors.password);
        }

        if (fieldErrors.identifier || fieldErrors.password) {
          const firstInvalid = fieldErrors.identifier ? identifierInput : passwordInput;
          firstInvalid.focus();
        }

        if (err && err.code === "csrf_failed") {
          N.setBanner(banner, {
            type: "warning",
            title: "Session Expired",
            message: "Your security token is no longer valid. Refreshing the page to get a new one...",
          });
          window.setTimeout(() => window.location.reload(), 1400);
          return;
        }

        N.setBanner(banner, {
          type: "error",
          title: err && err.code === "rate_limited" ? "Too Many Attempts" : "Unable to Sign In",
          message: (err && err.message) || "Unable to complete login. Please try again.",
        });
        N.error((err && err.message) || "Unable to complete login. Please try again.", "Login Failed");
        passwordInput.value = "";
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
        const result = await AuthService.register({
          username: usernameVal,
          email: emailInput.value.trim(),
          password: passwordInput.value,
          confirmPassword: confirmInput.value,
          terms: Boolean(termsInput.checked),
        });

        passwordInput.value = "";
        confirmInput.value = "";
        updatePasswordStrengthUI();

        N.setBanner(banner, {
          type: "success",
          title: "Account Created",
          message: `Welcome to RG Boosting, ${usernameVal}! Redirecting you to your dashboard...`,
        });
        N.success("Your account is ready. Opening your dashboard.", "Registration Complete");

        window.setTimeout(() => {
          window.location.assign((result && result.redirect) || AUTH_CONFIG.dashboardUrl || "/dashboard.php");
        }, 500);
      } catch (err) {
        const fieldErrors = err && err.errors ? err.errors : {};

        if (fieldErrors.username) {
          V.setFieldState(usernameInput, usernameError, "invalid", fieldErrors.username);
        }
        if (fieldErrors.email) {
          V.setFieldState(emailInput, emailError, "invalid", fieldErrors.email);
        }
        if (fieldErrors.password) {
          V.setFieldState(passwordInput, passwordError, "invalid", fieldErrors.password);
        }
        if (fieldErrors.confirmPassword) {
          V.setFieldState(confirmInput, confirmError, "invalid", fieldErrors.confirmPassword);
        }
        if (fieldErrors.terms) {
          V.setFieldState(termsInput, termsError, "invalid", fieldErrors.terms);
        }

        const fieldMap = [
          ["username", usernameInput],
          ["email", emailInput],
          ["password", passwordInput],
          ["confirmPassword", confirmInput],
          ["terms", termsInput],
        ];
        const firstInvalid = fieldMap.find(([key]) => fieldErrors[key]);
        if (firstInvalid) firstInvalid[1].focus();

        if (err && err.code === "csrf_failed") {
          N.setBanner(banner, {
            type: "warning",
            title: "Session Expired",
            message: "Your security token is no longer valid. Refreshing the page to get a new one...",
          });
          window.setTimeout(() => window.location.reload(), 1400);
          return;
        }

        N.setBanner(banner, {
          type: "error",
          title: err && err.code === "duplicate_account" ? "Account Already Exists" : "Unable to Complete Registration",
          message: (err && err.message) || "An unexpected error occurred during registration. Please try again.",
        });
        N.error(
          (err && err.message) || "Could not complete registration.",
          err && err.code === "duplicate_account" ? "Duplicate Account" : "Registration Failed"
        );
        confirmInput.value = "";
        passwordInput.value = "";
        updatePasswordStrengthUI();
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
      setButtonLoading(submitBtn, true, "Checking availability...");

      try {
        const emailVal = emailInput.value.trim();
        await AuthService.requestPasswordReset(emailVal);

        // Recovery endpoint confirmed email delivery is active (future phase).
        if (confirmedEmailEl) {
          confirmedEmailEl.textContent = emailVal;
        }
        form.hidden = true;
        confirmation.hidden = false;

        N.success(
          "If an account exists for that email, reset instructions have been sent.",
          "Check Your Email"
        );
      } catch (err) {
        if (err && err.code === "csrf_failed") {
          N.setBanner(banner, {
            type: "warning",
            title: "Session Expired",
            message: "Your security token is no longer valid. Refreshing the page to get a new one...",
          });
          window.setTimeout(() => window.location.reload(), 1400);
          return;
        }

        if (err && err.code === "recovery_unavailable") {
          const titleEl = document.getElementById("forgot-confirmation-title");
          const textEl = document.getElementById("forgot-confirmation-text");
          if (titleEl) titleEl.textContent = "Password recovery is not yet available";
          if (textEl) {
            textEl.textContent =
              (err && err.message) ||
              "Email delivery is not configured yet, so no reset email was sent. Please contact support for assistance.";
          }
          form.hidden = true;
          confirmation.hidden = false;
          N.setBanner(banner, {
            type: "warning",
            title: "Recovery Not Available",
            message: (err && err.message) || "Password recovery is not yet available.",
          });
          N.warning("No reset email was sent. Password recovery is not configured yet.", "Recovery Unavailable");
          return;
        }

        if (err && err.errors && err.errors.email) {
          V.setFieldState(emailInput, emailError, "invalid", err.errors.email);
          emailInput.focus();
        }

        N.setBanner(banner, {
          type: "error",
          title: "Recovery Request Failed",
          message: (err && err.message) || "Unable to process the password recovery request right now. Please try again.",
        });
        N.error((err && err.message) || "Password recovery request failed.", "Reset Password");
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
        subtitle: "Terms for using RG Boosting.",
      },
      privacy: {
        title: "Privacy Policy",
        subtitle: "How RG Boosting handles account data.",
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
