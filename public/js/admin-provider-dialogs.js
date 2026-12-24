/** Native dialogs keep the background inert, including while confirming a discard. */
(() => {
  "use strict";

  const $ = (id) => document.getElementById(id);
  const store = window.RGAdminProvidersStore;

  function failure(code) {
    switch (code) {
      case "authentication": return "Authentication failed. Check the credentials and try again.";
      case "unauthorized": return "The provider denied access. Check the account permissions and try again.";
      case "timeout": return "The provider took too long to respond. Please try again.";
      case "network": return "The provider could not be reached. Check the API URL and try again.";
      case "restricted": return "The provider blocked this IP address. Check its access restrictions.";
      case "malformed": return "The provider returned an unexpected response. Check the API URL and retry.";
      case "busy": return "A connection test is in progress or just finished. Please wait a moment.";
      default: return "The connection could not be verified. Please try again.";
    }
  }

  function bindDismiss(dialog, dismiss) {
    let outside = false;
    dialog.addEventListener("cancel", (event) => {
      event.preventDefault();
      dismiss();
    });
    dialog.addEventListener("pointerdown", (event) => { outside = event.target === dialog; });
    dialog.addEventListener("click", (event) => {
      if ((outside && event.target === dialog) || event.target.closest("[data-ap-dismiss]")) dismiss();
      outside = false;
    });
  }

  function setBusy(dialog, button, busy, label) {
    dialog.querySelectorAll("button, input").forEach((control) => { control.disabled = busy; });
    button.setAttribute("aria-busy", String(busy));
    button.textContent = label;
  }

  function validationError(input) {
    const value = input.value.trim();
    if (!value) return `${input.labels[0].textContent} is required.`;
    if (input.type === "url") {
      try {
        const url = new URL(value);
        if (/^https?:\/\//i.test(value) && url.hostname) return "";
      } catch {
        // Report only a fixed validation message, not the submitted URL.
      }
      return "Enter a valid URL starting with https:// or http://.";
    }
    return "";
  }

  function initAdd(onAdded) {
    const dialog = $("ap-add-dialog");
    const discard = $("ap-discard-dialog");
    const form = $("ap-form");
    const fields = Array.from(form.querySelectorAll("input"));
    const key = $("ap-key");
    const reveal = $("ap-reveal");
    const submit = $("ap-submit");
    const error = $("ap-add-error");
    let trigger;
    let testing = false;
    let added = false;

    function showKey(visible) {
      key.type = visible ? "text" : "password";
      reveal.setAttribute("aria-label", visible ? "Hide API key" : "Show API key");
      reveal.firstElementChild.hidden = visible;
      reveal.lastElementChild.hidden = !visible;
    }

    function validate(input) {
      const message = validationError(input);
      input.setAttribute("aria-invalid", String(Boolean(message)));
      $(`${input.id}-error`).textContent = message;
      return !message;
    }

    function clearFields() {
      form.reset();
      showKey(false);
      error.hidden = true;
      fields.forEach((field) => {
        field.removeAttribute("aria-invalid");
        $(`${field.id}-error`).textContent = "";
      });
      submit.disabled = true;
    }

    function close() {
      discard.close();
      dialog.close();
      clearFields();
      if (added) onAdded();
      (trigger?.getClientRects().length ? trigger : $("ap-add")).focus({ preventScroll: true });
    }

    function requestClose() {
      if (testing) return;
      if (!form.hidden && fields.some((field) => field.value !== "")) {
        showKey(false);
        discard.showModal();
      } else {
        close();
      }
    }

    document.querySelectorAll("[data-ap-add]").forEach((button) => {
      button.addEventListener("click", () => {
        trigger = button;
        added = false;
        form.hidden = false;
        $("ap-add-result").hidden = true;
        dialog.showModal();
        form.querySelector(".an-modal-body").scrollTop = 0;
      });
    });
    bindDismiss(dialog, requestClose);
    bindDismiss(discard, () => discard.close());
    $("ap-discard").addEventListener("click", close);
    reveal.addEventListener("click", () => showKey(key.type === "password"));
    window.addEventListener("pagehide", clearFields);

    fields.forEach((field) => {
      field.addEventListener("blur", () => validate(field));
      field.addEventListener("input", () => {
        error.hidden = true;
        if (field.hasAttribute("aria-invalid")) validate(field);
        submit.disabled = testing || fields.some(validationError);
      });
    });
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (testing || form.hidden) return;
      const invalid = fields.filter((field) => !validate(field));
      if (invalid.length) {
        submit.disabled = true;
        invalid[0].focus();
        return;
      }
      testing = true;
      error.hidden = true;
      showKey(false);
      setBusy(dialog, submit, true, "Testing Connection...");
      let result;
      try {
        result = await store.add({
          name: $("ap-provider-name").value.trim(), apiUrl: $("ap-url").value.trim(), apiKey: key.value,
        });
      } catch {
        result = { error: "unknown" };
      } finally {
        testing = false;
        setBusy(dialog, submit, false, "Save & Test Connection");
      }
      if (result.error) {
        error.textContent = (store.isPreview ? "Simulated result: " : "") + failure(result.error);
        error.hidden = false;
        error.scrollIntoView({ block: "nearest" });
        submit.focus({ preventScroll: true });
        return;
      }
      clearFields();
      added = result.confirmed === true;
      form.hidden = true;
      $("ap-result-title").textContent = added ? "Provider added" : "Form preview complete";
      $("ap-result-message").textContent = added
        ? "The connection was verified and the provider was saved."
        : "The form is valid. No connection was tested and no provider was saved.";
      $("ap-add-result").hidden = false;
      $("ap-done").focus();
    });
  }

  function initControls() {
    const dialog = $("ap-control-dialog");
    const trigger = $("ap-control");
    const confirm = $("ap-confirm");
    const feedback = $("ap-control-feedback");
    const error = $("ap-control-error");
    const wait = $("ap-control-wait");
    let current;
    let reviewed;
    let busy = false;

    function close() {
      if (busy) return;
      dialog.close();
      trigger.focus({ preventScroll: true });
    }

    function updateConfirmation() {
      if (!dialog.open || busy) return;
      const stale = current.id !== reviewed.id || current.providerStatus !== reviewed.providerStatus
        || current.linkedServicesCount !== reviewed.linkedServicesCount || current.name !== reviewed.name;
      const testing = current.connectionStatus === "checking";
      const cooldown = store.cooldown(current);
      const blocked = current.providerStatus === "inactive" && (testing || cooldown > 0);
      confirm.disabled = stale || blocked;
      wait.hidden = !confirm.disabled;
      const message = stale ? "Provider details changed. Cancel and review them again before continuing."
        : testing ? "A connection check is in progress." : `You can retry in ${cooldown}s.`;
      if (!wait.hidden && wait.textContent !== message) wait.textContent = message;
    }

    function render(provider) {
      if (provider.id !== current?.id || provider.providerStatus !== current.providerStatus) feedback.hidden = true;
      current = provider;
      const active = provider.providerStatus === "active";
      trigger.classList.toggle("ap-danger", active);
      trigger.classList.toggle("btn-primary", !active);
      $("ap-control-label").textContent = active ? "Deactivate Provider" : "Activate Provider";
      $("ap-control-description").textContent = active
        ? "Deactivation stops new order assignments and service imports."
        : "New assignments and imports are paused. Reactivation requires a verified connection.";
      updateConfirmation();
    }

    trigger.addEventListener("click", () => {
      reviewed = current;
      const active = current.providerStatus === "active";
      const count = current.linkedServicesCount;
      $("ap-control-title").textContent = active ? "Deactivate Provider" : "Reactivate Provider";
      $("ap-control-name").textContent = current.name;
      $("ap-linked-count").textContent = `${count.toLocaleString("en-US")} linked service${count === 1 ? "" : "s"}`;
      $("ap-deactivate-copy").hidden = !active;
      $("ap-reactivate-copy").hidden = active;
      confirm.textContent = active ? "Confirm Deactivation" : "Confirm Reactivation";
      confirm.classList.toggle("ap-danger", active);
      confirm.classList.toggle("btn-primary", !active);
      error.hidden = true;
      dialog.showModal();
      $("ap-control-copy").scrollTop = 0;
      updateConfirmation();
    });
    bindDismiss(dialog, close);
    confirm.addEventListener("click", async () => {
      if (busy || confirm.disabled) return;
      const activating = reviewed.providerStatus === "inactive";
      const label = confirm.textContent;
      trigger.disabled = busy = true;
      error.hidden = feedback.hidden = wait.hidden = true;
      setBusy(dialog, confirm, true, activating ? "Testing Connection..." : "Deactivating...");
      let result;
      try {
        result = await store.run(reviewed.id, activating ? "activate" : "deactivate");
      } catch {
        result = { error: "unknown" };
      } finally {
        trigger.disabled = busy = false;
        setBusy(dialog, confirm, false, label);
        updateConfirmation();
      }
      // Back/Forward may have left this provider while confirmation was pending.
      if (!dialog.open) return;
      if (result.error) {
        error.textContent = activating ? failure(result.error) : "Deactivation could not be confirmed. Please try again.";
        error.hidden = false;
        error.scrollIntoView({ block: "nearest" });
        dialog.querySelector("[autofocus]").focus({ preventScroll: true });
        return;
      }
      close();
      if (result.preview) {
        feedback.textContent = activating
          ? "Preview only. The provider remains inactive until the server verifies its connection."
          : "Deactivated in this preview only. No live services were changed.";
      } else {
        feedback.textContent = activating
          ? "Provider reactivated. Linked services remain inactive until enabled in Services Management."
          : "Provider and linked services deactivated. Existing orders are unchanged.";
      }
      feedback.hidden = false;
    });
    return { render, updateConfirmation };
  }

  window.RGAdminProviderDialogs = Object.freeze({ initAdd, initControls });
})();
