<?php
/**
 * =========================================================================================
 * STARDUST ENGINE CMS - GLOBAL FOOTER & PERSISTENT MODULE LOADER (`includes/footer.php`)
 * =========================================================================================
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   Included at the very bottom of `[RENAME_THIS_ROUTER].php` (and standalone error views),
 *   `footer.php` closes out the HTML document initiated by `includes/header.php` and
 *   performs four vital jobs:
 *     1. Renders `<footer id="elara-master-footer">` (containing a customizable visual footer
 *        component like `footer-default.php` plus a site-wide copyright/attribution band).
 *     2. Runs the **Stardust Module Loader** (`$settings['activeModules']`), which injects
 *        persistent global UI modules—specifically `includes/modules/stardust-player/init.php`
 *        (`#global-player-zone`)—OUTSIDE of `#elara-layout-wrapper` and `#elara-master-footer`
 *        so audio playback survives every SPA page click!
 *     3. Loads Bootstrap 5.3.8's JavaScript bundle (for navbar collapse, dropdowns, and modals).
 *     4. Attaches a single delegated click listener on `document.body` for `[data-stardust-theme-toggle]`
 *        so Light/Dark Mode toggling works across every page without ever losing its event listener!
 *
 * CRITICAL PHP HEADER RULE:
 *   Keep `<?php` on Line 1 with zero HTML/whitespace above it!
 * =========================================================================================
 */

// -----------------------------------------------------------------------------------------
// STEP 1: RESOLVE THE VISUAL FOOTER COMPONENT (`includes/components/footers/*.php`)
// -----------------------------------------------------------------------------------------
// Just like headers and sidebars, a route in `data/routes/*.json` can specify a custom
// `"footer": "footer-custom"` override, or inherit from `settings.json`'s `"footerMap"` via
// `resolveAsset()`, falling back safely to `footer-default.php`.
if (isset($pageConfig['footer'])) {
    $footerFile = $pageConfig['footer'];
} else {
    $footerMap = $settings['footerMap'] ?? [];
    $footerFile = resolveAsset($footerMap, $request_uri) ?? 'footer-default';
}

$currentFooter = ROOT_PATH . '/includes/components/footers/' . $footerFile . '.php';
if (!file_exists($currentFooter)) {
    $currentFooter = ROOT_PATH . '/includes/components/footers/footer-default.php';
}

// -----------------------------------------------------------------------------------------
// STEP 2: CHECK IF THE CURRENT ROUTE FORCES DARK MODE
// -----------------------------------------------------------------------------------------
// Exposed as `$isDarkTheme` for both `#global-legal-band` below AND `sticky-player.php` (`#lyricsModal`).
$dark_themes = $settings['forceDarkThemes'] ?? ['dark'];
$isDarkTheme = (isset($currentPageTheme) && in_array($currentPageTheme, $dark_themes, true));
?>

<?php // `id="elara-master-footer"` is the 3rd zone swapped by `elara-spa.js`; `mt-auto` pushes it to the bottom of our `min-vh-100` flex `<body>`! ?>
<footer id="elara-master-footer" class="mt-auto">
    <!-- Slot 1: Customizable multi-column visual footer (`footer-default.php` by default) -->
    <div id="visual-footer-container">
        <?php 
        if (file_exists($currentFooter)) {
            include $currentFooter; 
        }
        ?>
    </div>

    <!-- Slot 2: Global Legal, Copyright Year (`date("Y")`), & Quick Architecture Links Band -->
    <div id="global-legal-band" class="bg-body-secondary border-top py-3 position-relative z-1" <?php echo $isDarkTheme ? 'data-bs-theme="dark"' : ''; ?>>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 text-center text-lg-start small text-body mb-3 mb-lg-0">
                    <div>
                        <?php // `date("Y")` prints the current 4-digit year on the server automatically—never manually update copyright years again! ?>
                        <span class="fw-bold">&copy; <?php echo date("Y"); ?> <?php echo htmlspecialchars($settings['siteName'] ?? 'Stardust Engine CMS'); ?>.</span>
                        <span class="mx-2 opacity-50 d-none d-lg-inline">|</span>
                        
                        <span class="d-block d-lg-inline mt-1 mt-lg-0" style="font-size: 0.9em;">
                            <?php // `rel="noopener noreferrer"` is a web security best practice on `target="_blank"` links so external tabs cannot inspect `window.opener`. ?>
                            Powered by <a href="https://github.com/raggiesoft/stardust-engine-cms" target="_blank" rel="noopener noreferrer" class="text-decoration-none link-body-emphasis border-bottom fw-bold">The Stardust Engine CMS</a>
                        </span>
                    </div>
                    <div class="mt-1 text-body-secondary" style="font-size: 0.85em;">
                        Open-source flat-file architecture released under the MIT License.
                    </div>
                </div>
                
                <!-- Quick Architecture & Demo Links -->
                <div class="col-lg-6 text-center text-lg-end small mt-2 mt-lg-0">
                    <a href="/project" class="text-decoration-none link-body-emphasis me-3">Documentation</a>
                    <a href="/project/album-releases" class="text-decoration-none link-body-emphasis me-3">Audio Module</a>
                    <a href="https://github.com/raggiesoft/stardust-engine-cms" target="_blank" rel="noopener noreferrer" class="text-decoration-none link-body-emphasis">GitHub</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- 
======================================================================
STEP 3: STARDUST PERSISTENT MODULE LOADER (`$settings['activeModules']`)
======================================================================
CRITICAL SPA ARCHITECTURE DETAIL:
Look at WHERE this PHP block sits in the HTML document:
  - `<header>` is ABOVE `#elara-layout-wrapper` (swapped by `elara-spa.js`)
  - `<div id="elara-layout-wrapper">` is the main body (swapped by `elara-spa.js`)
  - `<footer id="elara-master-footer">` just closed on line 78 (swapped by `elara-spa.js`)
  - Everything rendered HERE sits OUTSIDE all three swap zones!
So when `stardust-player/init.php` outputs `<div id="global-player-zone">`, that player
lives permanently in `<body>` for your entire browsing session!
 Also notice `basename($module)`: strips any `../` path traversal characters as a security guard.
-->
<?php 
if (isset($settings['activeModules']) && is_array($settings['activeModules'])) {
    foreach ($settings['activeModules'] as $module) {
        $moduleInitPath = ROOT_PATH . "/includes/modules/" . basename($module) . "/init.php";
        if (file_exists($moduleInitPath)) {
            include $moduleInitPath;
        }
    }
}
?>

<!-- STEP 4: Bootstrap 5.3.8 JS Bundle (Includes Popper.js — powers mobile navbar collapse, dropdown menus, and the `#lyricsModal` dialog) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

<!-- STEP 5: Global Delegated Theme Switcher & Optional Analytics SPA Hook -->
<script>
(function() {
    /**
     * JAVASCRIPT 101 — PREVENTING "GHOST DOM" BUGS WITH EVENT DELEGATION:
     * Why not write `document.querySelector('[data-stardust-theme-toggle]').addEventListener('click', ...)`?
     * Because the Theme button in `header-default.php` AND the Theme button on `pages/home.php`
     * get destroyed and replaced with brand-new HTML elements whenever `elara-spa.js` swaps
     * `header` or `#elara-layout-wrapper`! Listeners attached directly to destroyed elements
     * become "Ghost DOM" listeners that never fire again.
     *
     * Instead, we attach ONE click listener to `document.body` (guarded by `window.__STARDUST_THEME_DELEGATED`
     * so it can never be registered twice) and check `e.target.closest(...)` on each click!
     */
    if (!window.__STARDUST_THEME_DELEGATED) {
        window.__STARDUST_THEME_DELEGATED = true;

        document.body.addEventListener('click', function(e) {
            const toggleBtn = e.target.closest('#btn-theme-toggle, [data-stardust-theme-toggle]');
            if (!toggleBtn) return;

            e.preventDefault();
            const htmlEl = document.documentElement;
            // Read current active theme on `<html>` and flip `'dark'` <-> `'light'`.
            const currentTheme = htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            // 1. Update `<html data-bs-theme="...">` -> CSS variables in `root.css` repaint the whole UI immediately!
            htmlEl.setAttribute('data-bs-theme', newTheme);
            // 2. Persist the user's choice in `localStorage` so future visits and SPA swaps remember it.
            try {
                localStorage.setItem('theme', newTheme);
            } catch (err) {}

            // 3. Keep the persistent `#lyricsModal` synchronized if it had a server-rendered `data-bs-theme` attribute.
            const lyricsModal = document.getElementById('lyricsModal');
            if (lyricsModal) {
                lyricsModal.setAttribute('data-bs-theme', newTheme);
            }
        });
    }

    // Whenever `elara-spa.js` finishes a soft page swap (`elara:loaded`), notify Google Analytics
    // (ONLY if the site owner explicitly enabled `gtag` in `data/settings.json`).
    document.addEventListener('elara:loaded', function() {
        if (typeof gtag === 'function') {
            gtag('config', '<?php echo htmlspecialchars($settings['analytics']['trackingId'] ?? ''); ?>', {
                'page_path': window.location.pathname
            });
        }
    });
})();
</script>

<?php 
// Optional per-route external scripts configured via `"scripts": ["/assets/js/custom.js"]` in `data/routes/*.json`
if (isset($pageConfig['scripts']) && is_array($pageConfig['scripts'])): ?>
    <?php foreach ($pageConfig['scripts'] as $script): ?>
        <script src="<?php echo htmlspecialchars($script); ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
