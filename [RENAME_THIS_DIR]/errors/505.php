<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - LEGACY 50X TIMEOUT FALLBACK VIEW (`errors/505.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file, and why is it named `505.php` while showing `504`?
 *   In older Apache/Nginx server templates, `505.php` was mapped as a catch-all
 *   fallback view for upstream gateway timeouts (`504 Gateway Timeout`). Rather
 *   than breaking older server configurations that still point `ErrorDocument` to
 *   `errors/505.php`, this file is preserved for backwards compatibility and
 *   explicitly sends `http_response_code(504)` with a "Gateway Timeout" card.
 *
 * How do requests reach this file?
 *   Loaded either standalone by web server error directives (`$is_standalone === true`)
 *   or included inside `<main>` by the CMS router (`$is_standalone === false`).
 *
 * CRITICAL PHP HEADER RULE:
 *   `<?php` must stay on Line 1 with zero HTML/whitespace above it so `http_response_code(504)`
 *   can transmit HTTP status headers cleanly before any HTML output begins.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: STANDALONE ENVIRONMENT CHECK & HTTP 504 STATUS HEADER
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
// STEP 2: RENDER THEMED CONNECTION LATENCY / TIMEOUT CARD
// ----------------------------------------------------------------------------
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            
            <div class="mb-4">
                <i class="fa-solid fa-hourglass-half fa-5x text-secondary opacity-75" aria-hidden="true"></i>
            </div>

            <h1 class="display-1 fw-bold text-secondary mb-0" style="letter-spacing: 5px;">504</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-secondary">>></span> GATEWAY TIMEOUT
            </h2>
            
            <div class="card bg-body-tertiary p-4 border-secondary border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-secondary fw-bold mb-2 border-bottom border-secondary border-opacity-25 pb-2">
                    <i class="fa-solid fa-stopwatch me-2" aria-hidden="true"></i>Connection Latency // Request Dropped
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>TIMEOUT:</strong> The server did not receive a timely response from the upstream application.</p>
                    <p class="mb-0 text-body-secondary small">This typically occurs when a backend process stalls or external APIs take too long to respond. Please try your request again later.</p>
                </div>
            </div>
            
            <?php // `javascript:location.reload()` forces a full browser reload rather than an SPA soft transition. ?>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="javascript:location.reload();" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-rotate-right me-2" aria-hidden="true"></i>Re-Establish Link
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
