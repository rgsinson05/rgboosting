/**
 * RG Boosting Authentication — Reusable Validation & Password Strength Utilities
 * Pure Vanilla JavaScript (ES6+)
 */

(() => {
  "use strict";

  const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const USERNAME_REGEX = /^[A-Za-z0-9_]{3,20}$/;
  const PASSWORD_MAX_BYTES = 1024;
  const utf8Encoder = typeof TextEncoder === "function" ? new TextEncoder() : null;

  function utf8ByteLength(value) {
    if (utf8Encoder) {
      return utf8Encoder.encode(value).length;
    }
    return unescape(encodeURIComponent(value)).length;
  }

  function validateEmail(rawEmail) {
    const value = String(rawEmail || "").trim();
    if (!value) {
      return { valid: false, message: "Please enter your email address." };
    }
    if (value.length > 254 || !EMAIL_REGEX.test(value)) {
      return { valid: false, message: "Please enter a valid email address (e.g. name@example.com)." };
    }
    return { valid: true, message: "" };
  }

  function validateUsername(rawUsername) {
    const value = String(rawUsername || "").trim();
    if (!value) {
      return { valid: false, message: "Please choose a username." };
    }
    if (value.length < 3) {
      return { valid: false, message: "Username must be at least 3 characters long." };
    }
    if (value.length > 20) {
      return { valid: false, message: "Username must not exceed 20 characters." };
    }
    if (!USERNAME_REGEX.test(value)) {
      return {
        valid: false,
        message: "Use only letters, numbers, and underscores (no spaces or special characters).",
      };
    }
    return { valid: true, message: "" };
  }

  /**
   * Smart identifier validator for Login (Email OR Username).
   */
  function validateIdentifier(rawValue) {
    const value = String(rawValue || "").trim();
    if (!value) {
      return { valid: false, message: "Please enter your email address or username." };
    }
    if (value.includes("@")) {
      const emailCheck = validateEmail(value);
      return emailCheck.valid
        ? { valid: true, mode: "email", message: "" }
        : { valid: false, mode: "email", message: emailCheck.message };
    }
    const usernameCheck = validateUsername(value);
    if (!usernameCheck.valid) {
      return {
        valid: false,
        mode: "username",
        message: "Enter a valid username (3–20 chars: letters, numbers, _) or email address.",
      };
    }
    return { valid: true, mode: "username", message: "" };
  }

  function validateLoginPassword(rawPassword) {
    const value = String(rawPassword || "");
    if (!value) {
      return { valid: false, message: "Please enter your password." };
    }
    if (value.length < 8) {
      return { valid: false, message: "Password must be at least 8 characters long." };
    }
    if (utf8ByteLength(value) > PASSWORD_MAX_BYTES) {
      return { valid: false, message: `Password must not exceed ${PASSWORD_MAX_BYTES} bytes.` };
    }
    return { valid: true, message: "" };
  }

  function checkPasswordRules(rawPassword) {
    const value = String(rawPassword || "");
    const rules = {
      minLength: value.length >= 8,
      uppercase: /[A-Z]/.test(value),
      lowercase: /[a-z]/.test(value),
      number: /[0-9]/.test(value),
      special: /[^A-Za-z0-9\s]/.test(value),
    };
    const passedCount = Object.values(rules).filter(Boolean).length;
    return {
      ...rules,
      passedCount,
      allPassed: passedCount === 5,
    };
  }

  /**
   * Live password strength evaluation producing Weak / Fair / Good / Strong states.
   */
  function evaluatePasswordStrength(rawPassword) {
    const value = String(rawPassword || "");
    const rules = checkPasswordRules(value);

    if (!value) {
      return {
        level: "empty",
        label: "Not set",
        passedCount: 0,
        rules,
      };
    }

    if (rules.passedCount <= 2) {
      return {
        level: "weak",
        label: "Weak",
        passedCount: rules.passedCount,
        rules,
      };
    }

    if (rules.passedCount === 3) {
      return {
        level: "fair",
        label: "Fair",
        passedCount: rules.passedCount,
        rules,
      };
    }

    if (rules.passedCount === 4) {
      return {
        level: "good",
        label: "Good",
        passedCount: rules.passedCount,
        rules,
      };
    }

    return {
      level: "strong",
      label: "Strong",
      passedCount: rules.passedCount,
      rules,
    };
  }

  function validateSignupPassword(rawPassword) {
    const value = String(rawPassword || "");
    if (!value) {
      return { valid: false, message: "Please create a password." };
    }
    const rules = checkPasswordRules(value);
    if (!rules.minLength) {
      return { valid: false, message: "Password must be at least 8 characters long." };
    }
    if (!rules.uppercase) {
      return { valid: false, message: "Include at least one uppercase letter (A–Z)." };
    }
    if (!rules.lowercase) {
      return { valid: false, message: "Include at least one lowercase letter (a–z)." };
    }
    if (!rules.number) {
      return { valid: false, message: "Include at least one number (0–9)." };
    }
    if (!rules.special) {
      return { valid: false, message: "Include at least one special character (e.g. !@#$%)." };
    }
    if (utf8ByteLength(value) > PASSWORD_MAX_BYTES) {
      return { valid: false, message: `Password must not exceed ${PASSWORD_MAX_BYTES} bytes.` };
    }
    return { valid: true, message: "" };
  }

  function validateConfirmPassword(password, confirmPassword) {
    const pwd = String(password || "");
    const confirm = String(confirmPassword || "");
    if (!confirm) {
      return { valid: false, message: "Please confirm your password." };
    }
    if (pwd !== confirm) {
      return { valid: false, message: "Passwords do not match." };
    }
    return { valid: true, message: "" };
  }

  function validateTerms(isChecked) {
    if (!isChecked) {
      return {
        valid: false,
        message: "You must agree to the Terms & Conditions to create an account.",
      };
    }
    return { valid: true, message: "" };
  }

  /**
   * Apply accessible inline validation state to a form field container.
   * @param {HTMLElement} inputEl
   * @param {HTMLElement|null} errorEl
   * @param {'idle'|'valid'|'invalid'} state
   * @param {string} [message]
   */
  function setFieldState(inputEl, errorEl, state, message = "") {
    if (!inputEl) return;
    const group = inputEl.closest(".form-group");

    if (group) {
      group.classList.remove("is-valid", "is-invalid");
      if (state === "valid") group.classList.add("is-valid");
      if (state === "invalid") group.classList.add("is-invalid");
    }

    if (state === "invalid") {
      inputEl.setAttribute("aria-invalid", "true");
    } else if (state === "valid") {
      inputEl.setAttribute("aria-invalid", "false");
    } else {
      inputEl.removeAttribute("aria-invalid");
    }

    if (errorEl) {
      if (state === "invalid" && message) {
        errorEl.textContent = message;
        errorEl.hidden = false;
      } else {
        errorEl.textContent = "";
        errorEl.hidden = true;
      }
    }
  }

  window.RGValidation = Object.freeze({
    validateEmail,
    validateUsername,
    validateIdentifier,
    validateLoginPassword,
    checkPasswordRules,
    evaluatePasswordStrength,
    validateSignupPassword,
    validateConfirmPassword,
    validateTerms,
    setFieldState,
  });
})();
