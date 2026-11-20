<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - HTTP 404 "NOT FOUND" ERROR VIEW (`errors/404.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is an HTTP 404 Error?
 *   A `404 Not Found` HTTP status code tells the browser and search engines that
 *   nobody is home at the requested URL—for example, if a user mistypes `/projcet`
 *   instead of `/project`, or clicks an old broken link.
 *
 * How do requests reach this file? (Dual-Mode Architecture!)
 *   1. Inside the Router (Most Common): When `[RENAME_THIS_ROUTER].php` checks
 *      `data/routes/*.json` AND `/pages/` and finds no matching view, it sets
 *      `http_response_code(404)` and calls `require_once __DIR__ . '/errors/404.php'`
 *      right inside `<main id="main-content">`. Because `ROOT_PATH` is already defined,
 *      `$is_standalone` is `false`—so even a 404 page works smoothly with `elara-spa.js`
 *      and never interrupts your playing music!
 *   2. Standalone Fallback (`$is_standalone === true`): If Nginx or Apache invokes
 *      `404.php` directly (for example, on a missing static image rule), `ROOT_PATH`
 *      is not yet defined, so this file bootstraps `header.php` and `footer.php` itself.
 *
 * CRITICAL PHP HEADER RULE:
 *   Keep `<?php` on Line 1 with zero HTML/whitespace above it so `http_response_code(404)`
 *   can safely send HTTP headers when running in standalone mode.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: CHECK IF LOADED DIRECTLY BY WEB SERVER OR INSIDE THE CMS ROUTER
// ----------------------------------------------------------------------------
$is_standalone = !defined('ROOT_PATH');

if ($is_standalone) {
    // Define `ROOT_PATH` two levels up (`stardust-engine-cms` root) so `header.php` and
    // `footer.php` know where `/includes/` and `/data/` live on disk.
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
    // Emit HTTP 404 status header so Google/Bing never index a missing URL as a real page.
    http_response_code(404);
    $pageTitle = "404 Not Found | Stardust Engine CMS";
    require_once ROOT_PATH . '/includes/header.php';
    echo '<div class="container-fluid flex-grow-1 d-flex"><div class="row flex-grow-1"><main id="main-content" class="col-12 p-0">';
}
?>

<?php
// ----------------------------------------------------------------------------
// STEP 2: RENDER THEMED "SIGNAL LOST" 404 UI
// ----------------------------------------------------------------------------
// Styled with Bootstrap's adaptive danger palette (`text-danger`, `border-danger`)
// calibrated in `assets/css/root.css` to pass WCAG 2.1 AA contrast in Light & Dark Mode.
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            
            <?php // Satellite dish icon illustrating "Signal Lost"; hidden from screen readers via `aria-hidden="true"`. ?>
            <div class="mb-4">
                <i class="fa-solid fa-satellite-dish fa-5x text-danger opacity-50" aria-hidden="true"></i>
            </div>

            <h1 class="display-1 fw-bold text-danger mb-0" style="letter-spacing: 5px;">404</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-danger">>></span> SIGNAL LOST
            </h2>

            <?php // Friendly diagnostic box explaining common causes of a 404 in Stardust Engine CMS. ?>
            <div class="card bg-body-tertiary p-4 border-danger border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-danger fw-bold mb-2 border-bottom border-danger border-opacity-25 pb-2">
                    <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>System Alert // Routing Failure
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>ERROR:</strong> The requested resource could not be located on this server.</p>
                    <p class="mb-0 text-body-secondary small">This may be due to a broken link, a missing JSON route map, or the file has been moved or deleted.</p>
                </div>
            </div>

            <?php // Standard internal link back to `/`; `elara-spa.js` transitions home without a hard reload! ?>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="/" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-radar me-2" aria-hidden="true"></i>Return to Base
                </a>
            </div>

        </div>
    </div>
</div>

<?php
// ----------------------------------------------------------------------------
// STEP 3: CLOSE STANDALONE HTML SHELL IF NEEDED
// ----------------------------------------------------------------------------
if ($is_standalone) {
    echo '</main></div></div>';
    require_once ROOT_PATH . '/includes/footer.php';
}
?>
