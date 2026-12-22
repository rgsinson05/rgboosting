/**
 * RG Boosting — My Account & Settings Interactions
 * Pure Vanilla JavaScript (ES6+), CSP-safe (no inline handlers, textContent only).
 *
 * Frontend-only simulation:
 * - No SQL mutations, backend API requests, or real credential changes.
 * - Passwords are NEVER logged to console, placed in URLs, or stored in browser storage.
 */

(() => {
  "use strict";

  const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    "input:not([disabled])",
    "select:not([disabled])",
    "textarea:not([disabled])",
    "[tabindex]:not([tabindex='-1'])",
  ].join(", ");

  const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function notify(type, message, title) {
    if (window.RGNotifications && typeof window.RGNotifications[type] === "function") {
      window.RGNotifications[type](message, title);
    }
  }

  /**
   * Generate 1-2 uppercase initials from a username.
   */
  function generateInitials(username) {
    const cleaned = String(username || "").trim();
    if (!cleaned) return "RG";

    const parts = cleaned.split(/[\s._-]+/).filter(Boolean);
    if (parts.length >= 2) {
      return (Array.from(parts[0])[0] + Array.from(parts[1])[0]).toUpperCase();
    }
    return Array.from(cleaned).slice(0, 2).join("").toUpperCase();
  }

  /**
   * Create an accessible modal controller with focus trap, Escape,
   * backdrop click, inert toggling, and focus restoration.
   */
  function createModalController({ backdropId, modalId, triggerId, closeIds = [], onOpen, onClose }) {
    const backdrop = document.getElementById(backdropId);
    const modal = document.getElementById(modalId);
    const trigger = document.getElementById(triggerId);
    if (!backdrop || !modal || !trigger) return null;

    let isOpen = false;
    let lastFocused = null;

    if ("inert" in backdrop) {
      backdrop.inert = true;
    }

    const open = () => {
      if (isOpen) return;
      isOpen = true;
      lastFocused = document.activeElement;

      if (typeof onOpen === "function") {
        onOpen();
      }

      if ("inert" in backdrop) {
        backdrop.inert = false;
      }
      backdrop.setAttribute("aria-hidden", "false");
      trigger.setAttribute("aria-expanded", "true");
      document.body.classList.add("modal-open");

      window.requestAnimationFrame(() => {
        backdrop.classList.add("is-open");
        const firstInput = modal.querySelector("input:not([disabled])");
        if (firstInput && typeof firstInput.focus === "function") {
          firstInput.focus({ preventScroll: true });
        } else {
          modal.focus({ preventScroll: true });
        }
      });
    };

    const close = () => {
      if (!isOpen) return;
      isOpen = false;

      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
      trigger.setAttribute("aria-expanded", "false");
      document.body.classList.remove("modal-open");

      if ("inert" in backdrop) {
        backdrop.inert = true;
      }

      if (typeof onClose === "function") {
        onClose();
      }

      if (lastFocused && typeof lastFocused.focus === "function") {
        lastFocused.focus({ preventScroll: true });
      }
      lastFocused = null;
    };

    trigger.addEventListener("click", open);

    closeIds.forEach((id) => {
      const btn = document.getElementById(id);
      if (btn) {
        btn.addEventListener("click", close);
      }
    });

    backdrop.addEventListener("click", (event) => {
      if (event.target === backdrop) {
        close();
      }
    });

    document.addEventListener("keydown", (event) => {
      if (!isOpen) return;

      if (event.key === "Escape") {
        event.preventDefault();
        close();
        return;
      }

      if (event.key !== "Tab") return;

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
    });

    return { open, close, isOpen: () => isOpen };
  }

  function setFieldError(inputEl, errorEl, message) {
    if (!inputEl || !errorEl) return;
    if (message) {
      inputEl.classList.add("is-invalid");
      inputEl.classList.remove("is-valid");
      inputEl.setAttribute("aria-invalid", "true");
      errorEl.textContent = message;
      errorEl.hidden = false;
    } else {
      inputEl.classList.remove("is-invalid");
      inputEl.removeAttribute("aria-invalid");
      errorEl.textContent = "";
      errorEl.hidden = true;
    }
  }

  /* ------------------------------------------------------------------------
     1. MY ACCOUNT — PROFILE CARD & EDIT PROFILE MODAL
     ------------------------------------------------------------------------ */
  function initMyAccount() {
    const profileCard = document.getElementById("acct-profile-card");
    const form = document.getElementById("acct-edit-form");
    if (!profileCard || !form) return;

    const cardAvatar = document.getElementById("acct-avatar");
    const cardUsername = document.getElementById("acct-username");
    const cardEmail = document.getElementById("acct-email");
    const detailUsername = document.getElementById("acct-detail-username");
    const detailEmail = document.getElementById("acct-detail-email");

    const usernameInput = document.getElementById("acct-edit-username");
    const emailInput = document.getElementById("acct-edit-email");
    const usernameError = document.getElementById("acct-edit-username-error");
    const emailError = document.getElementById("acct-edit-email-error");
    const previewAvatar = document.getElementById("acct-edit-avatar-preview");

    const currentProfile = {
      username: (detailUsername && detailUsername.textContent ? detailUsername.textContent : "").trim(),
      email: (detailEmail && detailEmail.textContent ? detailEmail.textContent : "").trim(),
    };

    const syncNavbarProfile = (username, email, initials) => {
      const displayName = username ? username.charAt(0).toUpperCase() + username.slice(1) : "Client";
      const navAvatar = document.querySelector("#profile-toggle-btn .profile-avatar");
      const navName = document.querySelector("#profile-toggle-btn .profile-name");
      const dropAvatar = document.querySelector("#profile-dropdown-menu .profile-avatar");
      const dropName = document.querySelector("#profile-dropdown-menu .profile-dropdown-name");
      const dropEmail = document.querySelector("#profile-dropdown-menu .profile-dropdown-email");
      const toggleBtn = document.getElementById("profile-toggle-btn");

      if (navAvatar) navAvatar.textContent = initials;
      if (dropAvatar) dropAvatar.textContent = initials;
      if (navName) navName.textContent = displayName;
      if (dropName) dropName.textContent = displayName;
      if (dropEmail) dropEmail.textContent = email;
      if (toggleBtn) toggleBtn.setAttribute("aria-label", `Account menu for ${displayName}`);
    };

    const validateUsername = () => {
      const value = usernameInput.value.trim();
      if (!value) {
        setFieldError(usernameInput, usernameError, "Username is required.");
        return false;
      }
      if (value.length < 3) {
        setFieldError(usernameInput, usernameError, "Username must be at least 3 characters.");
        return false;
      }
      setFieldError(usernameInput, usernameError, "");
      return true;
    };

    const validateEmail = () => {
      const value = emailInput.value.trim();
      if (!value) {
        setFieldError(emailInput, emailError, "Email address is required.");
        return false;
      }
      if (!EMAIL_PATTERN.test(value)) {
        setFieldError(emailInput, emailError, "Please enter a valid email address.");
        return false;
      }
      setFieldError(emailInput, emailError, "");
      return true;
    };

    const updateAvatarPreview = () => {
      if (!previewAvatar) return;
      const value = usernameInput.value.trim() || currentProfile.username;
      previewAvatar.textContent = generateInitials(value);
    };

    const modal = createModalController({
      backdropId: "acct-edit-backdrop",
      modalId: "acct-edit-modal",
      triggerId: "acct-edit-profile-btn",
      closeIds: ["acct-edit-close", "acct-edit-cancel"],
      onOpen: () => {
        usernameInput.value = currentProfile.username;
        emailInput.value = currentProfile.email;
        setFieldError(usernameInput, usernameError, "");
        setFieldError(emailInput, emailError, "");
        updateAvatarPreview();
      },
      onClose: () => {
        setFieldError(usernameInput, usernameError, "");
        setFieldError(emailInput, emailError, "");
      },
    });

    usernameInput.addEventListener("input", () => {
      updateAvatarPreview();
      if (usernameInput.classList.contains("is-invalid")) {
        validateUsername();
      }
    });

    emailInput.addEventListener("input", () => {
      if (emailInput.classList.contains("is-invalid")) {
        validateEmail();
      }
    });

    form.addEventListener("submit", (event) => {
      event.preventDefault();

      const okUser = validateUsername();
      const okEmail = validateEmail();

      if (!okUser || !okEmail) {
        notify("error", "Please fix the highlighted profile fields.", "Validation Error");
        if (!okUser) {
          usernameInput.focus();
        } else {
          emailInput.focus();
        }
        return;
      }

      const nextUsername = usernameInput.value.trim();
      const nextEmail = emailInput.value.trim();
      const nextInitials = generateInitials(nextUsername);

      currentProfile.username = nextUsername;
      currentProfile.email = nextEmail;

      if (cardAvatar) cardAvatar.textContent = nextInitials;
      if (cardUsername) cardUsername.textContent = nextUsername;
      if (cardEmail) cardEmail.textContent = nextEmail;
      if (detailUsername) detailUsername.textContent = nextUsername;
      if (detailEmail) detailEmail.textContent = nextEmail;
      syncNavbarProfile(nextUsername, nextEmail, nextInitials);

      notify(
        "success",
        "Profile updated in this preview. Changes are not saved to the server yet.",
        "Profile Updated"
      );

      if (modal) {
        modal.close();
      }
    });
  }

  /* ------------------------------------------------------------------------
     2. SETTINGS — CHANGE PASSWORD MODAL
     ------------------------------------------------------------------------ */
  function initSettings() {
    const form = document.getElementById("acct-password-form");
    if (!form) return;

    const currentInput = document.getElementById("pw-current");
    const newInput = document.getElementById("pw-new");
    const confirmInput = document.getElementById("pw-confirm");
    const submitBtn = document.getElementById("acct-password-submit");

    const currentError = document.getElementById("pw-current-error");
    const newError = document.getElementById("pw-new-error");
    const confirmError = document.getElementById("pw-confirm-error");

    const strengthBox = document.getElementById("pw-strength-box");
    const strengthLabel = document.getElementById("pw-strength-label");

    const reqItems = {
      length: document.querySelector('[data-pw-req="length"]'),
      upper: document.querySelector('[data-pw-req="upper"]'),
      lower: document.querySelector('[data-pw-req="lower"]'),
      number: document.querySelector('[data-pw-req="number"]'),
      special: document.querySelector('[data-pw-req="special"]'),
    };

    const touched = {
      current: false,
      next: false,
      confirm: false,
    };

    const evaluatePasswordRules = (value) => ({
      length: value.length >= 8,
      upper: /[A-Z]/.test(value),
      lower: /[a-z]/.test(value),
      number: /[0-9]/.test(value),
      special: /[^A-Za-z0-9]/.test(value),
    });

    const resetPasswordToggles = () => {
      form.querySelectorAll(".acct-pw-toggle").forEach((btn) => {
        const targetId = btn.getAttribute("data-toggle-password");
        const input = targetId ? document.getElementById(targetId) : null;
        if (input) {
          input.type = "password";
        }
        btn.classList.remove("is-visible");
        btn.setAttribute("aria-pressed", "false");
        btn.setAttribute("aria-label", "Show password");
      });
    };

    const updateStrengthMeter = (rules, value) => {
      if (!strengthBox || !strengthLabel) return;
      const metCount = Object.values(rules).filter(Boolean).length;

      if (!value) {
        strengthBox.removeAttribute("data-strength");
        strengthLabel.textContent = "—";
        return;
      }

      let level = "weak";
      let label = "Weak";
      if (metCount === 5) {
        level = "strong";
        label = "Strong";
      } else if (metCount >= 4) {
        level = "good";
        label = "Good";
      } else if (metCount >= 2) {
        level = "fair";
        label = "Fair";
      }

      strengthBox.setAttribute("data-strength", level);
      strengthLabel.textContent = label;
    };

    const updateValidationState = (forceShowAll = false) => {
      const currentVal = currentInput.value;
      const newVal = newInput.value;
      const confirmVal = confirmInput.value;

      const rules = evaluatePasswordRules(newVal);
      const allRulesMet = Object.values(rules).every(Boolean);

      Object.keys(reqItems).forEach((key) => {
        const el = reqItems[key];
        if (el) {
          el.classList.toggle("is-met", Boolean(rules[key]));
        }
      });

      updateStrengthMeter(rules, newVal);

      // Current password validation
      const currentOk = currentVal.length > 0;
      if (forceShowAll || touched.current) {
        setFieldError(currentInput, currentError, currentOk ? "" : "Current password is required.");
      } else {
        setFieldError(currentInput, currentError, "");
      }

      // New password validation
      let newErrMsg = "";
      if (!newVal) {
        newErrMsg = "New password is required.";
      } else if (!allRulesMet) {
        newErrMsg = "New password must satisfy all requirements below.";
      } else if (currentOk && newVal === currentVal) {
        newErrMsg = "New password must be different from your current password.";
      }
      const newOk = newErrMsg === "";
      if (forceShowAll || touched.next) {
        setFieldError(newInput, newError, newErrMsg);
        newInput.classList.toggle("is-valid", newOk);
      } else {
        setFieldError(newInput, newError, "");
        newInput.classList.toggle("is-valid", newOk && newVal.length > 0);
      }

      // Confirm password validation
      let confirmErrMsg = "";
      if (!confirmVal) {
        confirmErrMsg = "Please confirm your new password.";
      } else if (confirmVal !== newVal) {
        confirmErrMsg = "Passwords do not match.";
      }
      const confirmOk = confirmErrMsg === "";
      if (forceShowAll || touched.confirm) {
        setFieldError(confirmInput, confirmError, confirmErrMsg);
        confirmInput.classList.toggle("is-valid", confirmOk);
      } else {
        setFieldError(confirmInput, confirmError, "");
        confirmInput.classList.toggle("is-valid", confirmOk && confirmVal.length > 0);
      }

      const formValid = currentOk && newOk && confirmOk;
      if (submitBtn) {
        submitBtn.disabled = !formValid;
        submitBtn.setAttribute("aria-disabled", formValid ? "false" : "true");
      }

      return { formValid, currentOk, newOk, confirmOk };
    };

    const resetPasswordForm = () => {
      form.reset();
      currentInput.value = "";
      newInput.value = "";
      confirmInput.value = "";
      touched.current = false;
      touched.next = false;
      touched.confirm = false;
      [currentInput, newInput, confirmInput].forEach((input) => {
        input.classList.remove("is-valid", "is-invalid");
        input.removeAttribute("aria-invalid");
      });
      resetPasswordToggles();
      updateValidationState(false);
    };

    const modal = createModalController({
      backdropId: "acct-password-backdrop",
      modalId: "acct-password-modal",
      triggerId: "acct-change-password-btn",
      closeIds: ["acct-password-close", "acct-password-cancel"],
      onOpen: resetPasswordForm,
      onClose: resetPasswordForm,
    });

    form.querySelectorAll(".acct-pw-toggle").forEach((btn) => {
      btn.addEventListener("click", () => {
        const targetId = btn.getAttribute("data-toggle-password");
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) return;

        const reveal = input.type === "password";
        input.type = reveal ? "text" : "password";
        btn.classList.toggle("is-visible", reveal);
        btn.setAttribute("aria-pressed", reveal ? "true" : "false");
        btn.setAttribute("aria-label", reveal ? "Hide password" : "Show password");
      });
    });

    currentInput.addEventListener("input", () => {
      touched.current = true;
      updateValidationState(false);
    });
    currentInput.addEventListener("blur", () => {
      touched.current = true;
      updateValidationState(false);
    });

    newInput.addEventListener("input", () => {
      touched.next = true;
      if (confirmInput.value.length > 0) {
        touched.confirm = true;
      }
      updateValidationState(false);
    });
    newInput.addEventListener("blur", () => {
      touched.next = true;
      updateValidationState(false);
    });

    confirmInput.addEventListener("input", () => {
      touched.confirm = true;
      updateValidationState(false);
    });
    confirmInput.addEventListener("blur", () => {
      touched.confirm = true;
      updateValidationState(false);
    });

    form.addEventListener("submit", (event) => {
      event.preventDefault();

      touched.current = true;
      touched.next = true;
      touched.confirm = true;
      const result = updateValidationState(true);

      if (!result.formValid) {
        notify("error", "Please satisfy all password requirements before submitting.", "Validation Error");
        if (!result.currentOk) {
          currentInput.focus();
        } else if (!result.newOk) {
          newInput.focus();
        } else {
          confirmInput.focus();
        }
        return;
      }

      // Frontend-only simulation: never log, store, or transmit password values.
      notify("success", "Password updated successfully!", "Security");

      if (modal) {
        modal.close(); // Triggers resetPasswordForm() and clears all password inputs
      } else {
        resetPasswordForm();
      }
    });
  }

  /* ------------------------------------------------------------------------
     3. BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initMyAccount();
    initSettings();
  });
})();
