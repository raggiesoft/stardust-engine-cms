<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - HTTP 502 "BAD GATEWAY" ERROR VIEW (`errors/502.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is an HTTP 502 Bad Gateway Error?
 *   In production, two separate programs work as a team on the server:
 *     1. Nginx (the front-door traffic cop that accepts browser connections)
 *     2. PHP-FPM (the PHP engine that executes `.php` scripts behind the scenes)
 *   Nginx acts as a "gateway" forwarding `.php` requests to PHP-FPM. If PHP-FPM is
 *   restarting or drops the connection unexpectedly, Nginx receives an invalid
 *   response and serves a `502 Bad Gateway` page (`nginx.conf.example`).
 *
 * How do requests reach this file?
 *   Either standalone via web server `error_page 502` rules (`$is_standalone === true`)
 *   or embedded inside the CMS router during diagnostics (`$is_standalone === false`).
 *
 * CRITICAL PHP HEADER RULE:
 *   Keep `<?php` on Line 1 with zero HTML/whitespace before it so `http_response_code(502)`
 *   can cleanly send the HTTP status header.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: STANDALONE ENVIRONMENT CHECK & HTTP 502 HEADER
// ----------------------------------------------------------------------------
$is_standalone = !defined('ROOT_PATH');

if ($is_standalone) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
    http_response_code(502);
    $pageTitle = "502 Bad Gateway | Stardust Engine CMS";
    require_once ROOT_PATH . '/includes/header.php';
    echo '<div class="container-fluid flex-grow-1 d-flex"><div class="row flex-grow-1"><main id="main-content" class="col-12 p-0">';
}
?>

<?php
/*
 * ----------------------------------------------------------------------------
 * STEP 2: RENDER THEMED 502 UPSTREAM GATEWAY NOTICE
 * ----------------------------------------------------------------------------
 * Notice the "Retry Connection" button uses `href="javascript:location.reload();"`.
 * In `assets/js/elara-spa.js`, Guard Clause 2 explicitly ignores `javascript:` URLs so the
 * browser executes a genuine full-page refresh to test if the upstream gateway recovered!
 */
?>
<div class="container py-5 d-flex flex-column justify-content-center" style="min-height: 70vh;">
    <div class="row justify-content-center text-center">
        <div class="col-lg-8">
            
            <?php /* Network icon illustrating upstream connection state; hidden from screen readers via `aria-hidden="true"`. */ ?>
            <div class="mb-4">
                <i class="fa-solid fa-network-wired fa-5x text-warning opacity-75" aria-hidden="true"></i>
            </div>

            <h1 class="display-1 fw-bold text-warning mb-0" style="letter-spacing: 5px;">502</h1>
            <h2 class="h3 text-uppercase text-body-secondary font-monospace mb-4">
                <span class="text-warning">>></span> BAD GATEWAY
            </h2>
            
            <div class="card bg-body-tertiary p-4 border-warning border-opacity-50 text-start mb-5 mx-auto shadow-sm" style="max-width: 600px;">
                <div class="text-warning fw-bold mb-2 border-bottom border-warning border-opacity-25 pb-2">
                    <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>Network Error // Upstream Proxy
                </div>
                <div class="text-body">
                    <p class="mb-2"><strong>UPLINK FAILED:</strong> The server, while acting as a gateway or proxy, received an invalid response from the upstream server.</p>
                    <p class="mb-0 text-body-secondary small">This usually indicates an issue with PHP-FPM or the underlying application socket. Please try refreshing your connection.</p>
                </div>
            </div>
            
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="javascript:location.reload();" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fa-solid fa-rotate-right me-2" aria-hidden="true"></i>Retry Connection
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
