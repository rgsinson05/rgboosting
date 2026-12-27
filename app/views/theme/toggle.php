<?php

declare(strict_types=1);

/**
 * RG Boosting — Reusable Sun/Moon Morphing Theme Toggle Button.
 * Pure inline SVG (works with or without Lucide) with a true mask-based morph:
 * - Moon rotates 90deg while morphing into a sun
 * - Sun rays gradually appear/disappear
 * - Accessible tooltip (desktop hover only) & screen reader label updated by theme.js
 *
 * Optional:
 *   $themeToggleId    string  Optional id attribute
 *   $themeToggleClass string  Optional extra class names
 */

$rgToggleIdAttr = '';
if (isset($themeToggleId) && is_string($themeToggleId) && $themeToggleId !== '') {
    $rgToggleIdAttr = ' id="' . rg_e($themeToggleId) . '"';
}
$rgToggleExtraClass = '';
if (isset($themeToggleClass) && is_string($themeToggleClass) && trim($themeToggleClass) !== '') {
    $rgToggleExtraClass = ' ' . rg_e(trim($themeToggleClass));
}
$rgMaskId = 'rg-theme-moon-mask-' . (string) (($GLOBALS['__rg_theme_toggle_seq'] = ($GLOBALS['__rg_theme_toggle_seq'] ?? 0) + 1));
?>
<button
  type="button"<?= $rgToggleIdAttr ?>
  class="rg-theme-toggle<?= $rgToggleExtraClass ?>"
  data-theme-toggle
  aria-label="Switch to Dark Mode"
  aria-pressed="false"
  data-tooltip="Switch to Dark Mode"
>
  <svg
    class="rg-theme-icon"
    viewBox="0 0 24 24"
    width="20"
    height="20"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <mask id="<?= rg_e($rgMaskId) ?>">
      <rect x="0" y="0" width="24" height="24" fill="#FFFFFF" />
      <circle class="rg-moon-cutout" cx="17" cy="7" r="6" fill="#000000" />
    </mask>
    <circle
      class="rg-sun-moon-core"
      cx="12"
      cy="12"
      r="5.5"
      fill="currentColor"
      stroke="none"
      mask="url(#<?= rg_e($rgMaskId) ?>)"
    />
    <g class="rg-sun-rays">
      <line x1="12" y1="2.2" x2="12" y2="4.2" />
      <line x1="12" y1="19.8" x2="12" y2="21.8" />
      <line x1="2.2" y1="12" x2="4.2" y2="12" />
      <line x1="19.8" y1="12" x2="21.8" y2="12" />
      <line x1="5.07" y1="5.07" x2="6.49" y2="6.49" />
      <line x1="17.51" y1="17.51" x2="18.93" y2="18.93" />
      <line x1="18.93" y1="5.07" x2="17.51" y2="6.49" />
      <line x1="6.49" y1="17.51" x2="5.07" y2="18.93" />
    </g>
  </svg>
</button>
<?php
unset($themeToggleId, $themeToggleClass, $rgToggleIdAttr, $rgToggleExtraClass, $rgMaskId);
