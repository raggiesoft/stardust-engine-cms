<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - HTTP 500 "INTERNAL SERVER ERROR" VIEW (`errors/500.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is an HTTP 500 Error?
 *   While `4xx` codes (`403`, `404`) mean something was wrong with the browser's
 *   request (wrong URL or forbidden folder), `5xx` codes (`500`–`505`) mean something
 *   went wrong on the SERVER itself—such as an uncaught PHP exception, a missing file
 *   dependency, or a broken configuration.
 *
 * How do requests reach this file?
 *   1. Via Nginx `error_page 500` (Standalone Mode): If a PHP script crashes fatally,
 *      Nginx catches the `500` failure and renders this safety-net page directly.
 *   2. Via the CMS Router: If a route explicitly maps `"view": "errors/500"`, the
 *      router sets `http_response_code(500)` and includes this file inside `<main>`.
 *
 * MAINTENANCE & SAFETY RULE:
 *   Keep `<?php` on Line 1 (no HTML above `<?php`) and keep PHP logic in this file
 *   minimal and rock-solid—since this file IS the crash safety net, a syntax error
 *   here would leave Nginx no choice but to show a plain white browser error screen!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: DETECT STANDALONE INVOCATION & SEND HTTP 500 STATUS CODE
// ----------------------------------------------------------------------------
// `!defined('ROOT_PATH')` tells us the main router did not load this file; Nginx/Apache
// invoked it directly as an error document, so we bootstrap `ROOT_PATH`, `header.php`, and `<main>`.
$is_standalone = !defined('ROOT_PATH');

if ($is_standalone) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
    http_response_code(500);
    $pageTitle = "500 System Failure | Stardust Engine CMS";
    require_once ROOT_PATH . '/includes/header.php';
    echo '<div class="container-fluid flex-grow-1 d-flex"><div class="row flex-grow-1"><main id="main-content" class="col-12 p-0">';
}
?>

<?php
// ----------------------------------------------------------------------------
// STEP 2: RENDER THEMED 500 DIAGNOSTIC CARD
// ----------------------------------------------------------------------------
// Notice we NEVER print sensitive internal stack traces or database/server passwords to
// public visitors (which would be a security vulnerability); instead we display a clean
// message advising the developer to inspect the private PHP server error logs.
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            
            <div class="mb-4">
                <i class="fa-solid fa-server fa-5x text-danger opacity-75" aria-hidden="true"></i>
            </div>

            <h1 class="display-1 fw-bold text-danger mb-0" style="letter-spacing: 5px;">500</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-danger">>></span> INTERNAL SERVER ERROR
            </h2>
            
            <div class="card bg-body-tertiary p-4 border-danger border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-danger fw-bold mb-2 border-bottom border-danger border-opacity-25 pb-2">
                    <i class="fa-solid fa-bug me-2" aria-hidden="true"></i>System Failure // Execution Halted
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>FATAL EXCEPTION:</strong> The server encountered an unexpected condition that prevented it from fulfilling the request.</p>
                    <p class="mb-0 text-body-secondary small">Please check the PHP error logs. This is typically caused by a syntax error, a missing variable, or a misconfigured include path.</p>
                </div>
            </div>
            
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="/" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-power-off me-2" aria-hidden="true"></i>Manual Restart
                </a>
            </div>

        </div>
    </div>
</div>

<?php
// ----------------------------------------------------------------------------
// STEP 3: CLOSE STANDALONE WRAPPER IF OPENED ABOVE
// ----------------------------------------------------------------------------
if ($is_standalone) {
    echo '</main></div></div>';
    require_once ROOT_PATH . '/includes/footer.php';
}
?>
