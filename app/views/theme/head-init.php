<?php

declare(strict_types=1);

/**
 * RG Boosting — Early theme initialization partial.
 * Outputs a CSP-nonce inline script in <head> before stylesheets/body render
 * to apply the saved or system-preferred theme without any flash.
 *
 * Storage priority: localStorage -> sessionStorage -> System Preference -> light.
 * Initial-only: does not listen to prefers-color-scheme changes after load.
 * Never uses cookies, URL parameters, window.name, or IndexedDB.
 */
?>
<script nonce="<?= rg_e(rg_csp_nonce()) ?>">
(function () {
  var KEY = "rg_theme";
  var theme = null;

  try {
    var ls = window.localStorage.getItem(KEY);
    if (ls === "light" || ls === "dark") theme = ls;
  } catch (e) {}

  if (!theme) {
    try {
      var ss = window.sessionStorage.getItem(KEY);
      if (ss === "light" || ss === "dark") theme = ss;
    } catch (e) {}
  }

  if (!theme) {
    try {
      if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
        theme = "dark";
      } else if (window.matchMedia && window.matchMedia("(prefers-color-scheme: light)").matches) {
        theme = "light";
      }
    } catch (e) {}
  }

  if (theme !== "light" && theme !== "dark") {
    theme = "light";
  }

  var root = document.documentElement;
  root.setAttribute("data-theme", theme);
  root.style.colorScheme = theme;

  var meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute("content", theme === "light" ? "#F0F6FF" : "#070B14");
  }
})();
</script>
