<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - HTTP 504 "GATEWAY TIMEOUT" VIEW (`errors/504.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is an HTTP 504 Gateway Timeout Error?
 *   When Nginx forwards a request to PHP-FPM (or an upstream API), it starts a
 *   stopwatch (often 30 or 60 seconds). If the backend script hangs in an infinite
 *   loop or waits too long on a slow external network call, Nginx stops waiting and
 *   returns `504 Gateway Timeout` (`error_page 504` in `nginx.conf.example`).
 *
 * How do requests reach this file?
 *   Either standalone via Nginx's `error_page` directive (`$is_standalone === true`)
 *   or included inside `<main>` by the CMS router (`$is_standalone === false`).
 *
 * CRITICAL PHP HEADER RULE:
 *   Keep `<?php` on Line 1 with zero HTML/whitespace above it so `http_response_code(504)`
 *   can safely emit the HTTP status header before any HTML leaves the server.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: DETECT STANDALONE MODE & EMIT HTTP 504 STATUS HEADER
// ----------------------------------------------------------------------------
$is_standalone = !defined('ROOT_PATH');

if ($is_standalone) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
    http_response_code(504);
    $pageTitle = "504 Gateway Timeout | Stardust Engine CMS";
    require_once ROOT_PATH . '/includes/header.php';
    echo '<div class="container-fluid flex-grow-1 d-flex"><div class="row flex-grow-1"><main id="main-content" class="col-12 p-0">';
}
?>

<?php
// ----------------------------------------------------------------------------
// STEP 2: RENDER THEMED 504 GATEWAY TIMEOUT CARD
// ----------------------------------------------------------------------------
// Notice `&gt;&gt;` below: in HTML, `>` can be written as the HTML entity `&gt;` ("greater than")
// so browsers never confuse decorative `>>` prompt arrows with closing HTML `<tag>` brackets.
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            <div class="mb-4">
                <i class="fa-solid fa-hourglass-half fa-5x text-secondary opacity-75" aria-hidden="true"></i>
            </div>
            <h1 class="display-1 fw-bold text-secondary mb-0" style="letter-spacing: 5px;">504</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-secondary">&gt;&gt;</span> GATEWAY TIMEOUT
            </h2>
            <div class="card bg-body-tertiary p-4 border-secondary border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-secondary fw-bold mb-2 border-bottom border-secondary border-opacity-25 pb-2">
                    <i class="fa-solid fa-stopwatch me-2" aria-hidden="true"></i>Connection Latency // Request Dropped
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>TIMEOUT:</strong> The server did not receive a timely response from the upstream application.</p>
                    <p class="mb-0 text-body-secondary small">Please retry your request in a moment.</p>
                </div>
            </div>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="/" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-rotate-right me-2" aria-hidden="true"></i>Return Home
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// ----------------------------------------------------------------------------
// STEP 3: CLOSE STANDALONE SHELL IF OPENED IN STEP 1
// ----------------------------------------------------------------------------
if ($is_standalone) {
    echo '</main></div></div>';
    require_once ROOT_PATH . '/includes/footer.php';
}
?>
