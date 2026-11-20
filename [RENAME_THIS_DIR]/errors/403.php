<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - HTTP 403 "ACCESS DENIED" ERROR VIEW (`errors/403.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is an HTTP 403 Error?
 *   Every time your browser asks a web server for a URL, the server replies with a
 *   3-digit HTTP status code (`200` = OK, `404` = Not Found, `403` = Forbidden).
 *   A `403` means: "I know the folder or file exists, and you are NOT allowed to open it!"
 *   For example, trying to browse `/data/settings.json` or `/devops/` triggers this view.
 *
 * How do requests reach this file? (Dual-Mode Architecture!)
 *   This file is smart enough to run in TWO completely different situations:
 *   1. Inside the Router (`ROOT_PATH` IS already defined): If the main CMS router decides a
 *      user lacks permission, `header.php` and `<main>` have ALREADY been output, so this
 *      file only needs to print the inner `403` card HTML.
 *   2. Standalone Direct Invocation (`ROOT_PATH` is NOT defined): When `router.php` or Nginx's
 *      `error_page 403` rule invokes `403.php` directly before the CMS router ever ran,
 *      `$is_standalone` becomes `true`, and this file wraps itself in `includes/header.php`
 *      and `includes/footer.php` so the visitor still sees a fully styled, themed page!
 *
 * CRITICAL PHP HEADER RULE:
 *   `<?php` MUST start on Line 1 with zero whitespace or HTML comments above it so
 *   `http_response_code(403)` can set the HTTP response header without triggering a
 *   "headers already sent" error!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: DETECT STANDALONE MODE VS. ROUTER-EMBEDDED MODE
// ----------------------------------------------------------------------------
// `defined('ROOT_PATH')` returns `true` if the main router already ran, or `false`
// if the web server (Nginx or `router.php`) jumped straight into `errors/403.php`.
$is_standalone = !defined('ROOT_PATH');

if ($is_standalone) {
    // `__DIR__` is `/.../stardust-engine-cms/[RENAME_THIS_DIR]/errors`.
    // Stepping up two folders (`../../`) with `realpath()` resolves the clean CMS root directory.
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
    // Send the official HTTP `403 Forbidden` status header to the browser BEFORE any HTML output.
    http_response_code(403);
    // Set `$pageTitle` so `includes/header.php` renders a descriptive `<title>` tag in the browser tab.
    $pageTitle = "403 Access Denied | Stardust Engine CMS";
    // Render the global `<head>`, CSS stylesheets, and top navigation bar, then open `<main>`.
    require_once ROOT_PATH . '/includes/header.php';
    echo '<div class="container-fluid flex-grow-1 d-flex"><div class="row flex-grow-1"><main id="main-content" class="col-12 p-0">';
}
?>

<?php
/*
 * ----------------------------------------------------------------------------
 * STEP 2: RENDER THEMED 403 ERROR CARD (SHARED BY BOTH MODES)
 * ----------------------------------------------------------------------------
 * Notice how PHP lets us exit PHP mode above and write pure HTML5 markup using Bootstrap 5
 * flexbox utilities (`d-flex flex-column justify-content-center`) and semantic color tokens
 * (`text-warning`, `bg-body-tertiary`) that automatically adapt to Light and Dark Mode!
 */
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            
            <?php /* Decorative shield icon: `aria-hidden="true"` tells screen readers to skip reading the icon aloud. */ ?>
            <div class="mb-4">
                <i class="fa-solid fa-shield-halved fa-5x text-warning opacity-75" aria-hidden="true"></i>
            </div>

            <?php /* Primary heading (`<h1>`) announces the 403 error code; `<h2>` provides the human-readable status. */ ?>
            <h1 class="display-1 fw-bold text-warning mb-0" style="letter-spacing: 5px;">403</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-warning">>></span> ACCESS RESTRICTED
            </h2>
            
            <?php /* Diagnostic explanation card styled with adaptive Bootstrap CSS variables (`bg-body-tertiary`). */ ?>
            <div class="card bg-body-tertiary p-4 border-warning border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-warning fw-bold mb-2 border-bottom border-warning border-opacity-25 pb-2">
                    <i class="fa-solid fa-fingerprint me-2" aria-hidden="true"></i>Security Violation // Authorization Failed
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>ACCESS DENIED:</strong> You do not have the required permissions to view this directory or resource.</p>
                    <p class="mb-0 text-body-secondary small">If you believe you should have access, please check your authentication tokens or contact the system administrator.</p>
                </div>
            </div>
            
            <?php /* Safe escape hatch: standard `<a href="/">` link intercepted smoothly by `elara-spa.js`. */ ?>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="/" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-house me-2" aria-hidden="true"></i>Return Home
                </a>
            </div>

        </div>
    </div>
</div>

<?php
// ----------------------------------------------------------------------------
// STEP 3: CLOSE STANDALONE WRAPPER (ONLY IF OPENED IN STEP 1)
// ----------------------------------------------------------------------------
// If `$is_standalone` is false, the main router will close `</main>` and include `footer.php` itself!
if ($is_standalone) {
    echo '</main></div></div>';
    require_once ROOT_PATH . '/includes/footer.php';
}
?>
