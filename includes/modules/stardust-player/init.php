<?php
/**
 * =========================================================================================
 * STARDUST ENGINE CMS - AUDIO PLAYER MODULE BOOTSTRAPPER (`stardust-player/init.php`)
 * =========================================================================================
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file, and how does it get loaded?
 *   In `data/settings.json`, `"activeModules": ["stardust-player"]` tells `includes/footer.php`
 *   to look for `includes/modules/stardust-player/init.php` and include it at the very bottom
 *   of `<body>`—OUTSIDE of `#elara-layout-wrapper` and `#elara-master-footer`!
 *
 * What does it output?
 *   1. Opens `<div id="global-player-zone" class="fixed-bottom" ...>` and includes `sticky-player.php`
 *      (the floating HTML audio card + `#lyricsModal` dialog).
 *   2. Outputs `<script src=".../stardust-player.js?v=1.0.0"></script>` to boot the JavaScript
 *      audio engine.
 *   3. Initializes `window.STARDUST_PLAYLIST = window.STARDUST_PLAYLIST || [];` so any page script
 *      can safely read or populate the global playlist array without `undefined` errors.
 *
 * CLEVER CSS HIT-BOX TRICK (`pointer-events: none` vs `pointer-events: auto`):
 *   Bootstrap's `.fixed-bottom` stretches `#global-player-zone` 100% across the entire bottom
 *   width of your browser window (`left: 0; right: 0; bottom: 0;`). Even though our player card
 *   is only `max-width: 600px` wide on the left, an invisible full-width `<div>` at `z-index: 1050`
 *   would normally block mouse clicks on footer links on the right side of the screen!
 *   Setting `pointer-events: none;` on this outer wrapper makes the invisible empty space 100%
 *   click-through, while `sticky-player.php` restores `pointer-events: auto;` on just the visible
 *   player card and modal!
 * =========================================================================================
 */

// -----------------------------------------------------------------------------------------
// STEP 1: INJECT PERSISTENT HTML PLAYER SHELL (`sticky-player.php`)
// -----------------------------------------------------------------------------------------
// `__DIR__` points to `/.../includes/modules/stardust-player`, keeping this module self-contained.
$playerUI = __DIR__ . '/sticky-player.php';
if (file_exists($playerUI)) {
    echo '<div id="global-player-zone" class="fixed-bottom" style="z-index: 1050; pointer-events: none;">';
    include $playerUI;
    echo '</div>';
}

// -----------------------------------------------------------------------------------------
// STEP 2: RESOLVE JAVASCRIPT ENGINE PATH (LOCAL OUT-OF-THE-BOX DEFAULT VS. OPTIONAL CDN)
// -----------------------------------------------------------------------------------------
// Notice in `router.php` (Step 3), static `.js` files inside `/includes/modules/` are allowed
// through directly, while `.php` files inside `/includes/components/` are blocked—so loading
// `/includes/modules/stardust-player/stardust-player.js` works immediately with zero extra setup!
$preferCdn = false;
$jsVersion = '1.0.0';

if ($preferCdn && !empty($cdnBaseUrl)) {
    $jsPath = rtrim($cdnBaseUrl, '/') . '/assets/js/stardust-player.js';
} else {
    $jsPath = '/includes/modules/stardust-player/stardust-player.js';
}
?>

<!-- STEP 3: Load the Stardust Player JavaScript Engine (`?v=1.0.0` busts stale browser caches when upgrading versions) -->
<script src="<?php echo htmlspecialchars($jsPath); ?>?v=<?php echo $jsVersion; ?>"></script>

<!-- STEP 4: Ensure `window.STARDUST_PLAYLIST` exists as a valid Array in global `window` scope -->
<script>
    // JAVASCRIPT 101: `a || b` returns `a` if `a` is truthy (already an array), or `[]` if `undefined`.
    window.STARDUST_PLAYLIST = window.STARDUST_PLAYLIST || [];
</script>
