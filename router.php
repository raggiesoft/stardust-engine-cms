<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - LOCAL DEVELOPMENT SERVER ROUTER (`router.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   When a website runs in production on a cloud server, a dedicated web server
 *   program called Nginx sits in front of PHP, serves images/CSS directly, blocks
 *   private folders, and forwards page URLs (like `/project`) to our CMS router.
 *   On your laptop, you don't want to install and configure Nginx just to test code!
 *   PHP includes a built-in mini web server (`php -S localhost:8000 router.php`),
 *   and THIS file teaches that mini server how to mimic our production Nginx rules.
 *
 * How do requests reach this file?
 *   Every single HTTP request your browser makes to `http://localhost:8000/...`
 *   (whether it is a web page like `/project`, a stylesheet like `/assets/css/root.css`,
 *   or an image) passes through `router.php` FIRST.
 *
 * What data feeds into it, and what does it output?
 *   - Input: PHP's `$_SERVER['REQUEST_URI']` superglobal (the URL path the browser asked for).
 *   - Output:
 *       1. A `403 Access Denied` error page if someone tries to peek inside private folders.
 *       2. `return false;` for real static files (CSS, JS, images), which is a special signal
 *          telling PHP's built-in server: "Serve this file directly off the hard drive!"
 *       3. Otherwise, it hands control over to the main Stardust Engine router to build
 *          and output the full HTML web page.
 *
 * CRITICAL PHP RULE:
 *   Notice that `<?php` is on Line 1 with ZERO spaces or HTML `<!-- comments -->` above it.
 *   In PHP, HTTP status codes (like `http_response_code(403)`) must be sent BEFORE a single
 *   character of HTML or whitespace leaves the server, or PHP will throw a "headers already
 *   sent" warning. Always keep top-of-file documentation inside `<?php ... ?>`!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: READ & CLEAN THE REQUESTED URL PATH
// ----------------------------------------------------------------------------
// - `$_SERVER` is a built-in PHP "superglobal" associative array (similar to a JavaScript
//   object `{ key: value }`) automatically populated with details about the incoming HTTP request.
// - `$_SERVER['REQUEST_URI'] ?? '/'` uses the "null coalescing operator" (`??`): if `REQUEST_URI`
//   exists, use it; otherwise fall back to `'/'` (the homepage).
// - `parse_url(..., PHP_URL_PATH)` strips off any `?id=alpha` query string at the end of the URL
//   so `/project/dynamic-directory?id=alpha` cleanly becomes `/project/dynamic-directory`.
// - `?: '/'` is the "Elvis operator": if `parse_url` returns an empty/false value, use `'/'`.
// - `urldecode(...)` converts URL-encoded characters (like `%20` for spaces) back into normal text
//   so we can accurately check if a matching file exists on disk.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// `__DIR__` is a PHP "magic constant" holding the exact folder path where `router.php` lives
// (with no trailing slash). In PHP, the dot `.` concatenates (joins) strings together—just like
// `+` does for strings in JavaScript! So `$requestedFile` becomes the full local file path.
$requestedFile = __DIR__ . $uri;

// ----------------------------------------------------------------------------
// STEP 2: SECURITY GATE — BLOCK DIRECT BROWSER ACCESS TO PRIVATE FOLDERS
// ----------------------------------------------------------------------------
// Even on a local server, we mirror `nginx.conf.example` so internal PHP partials (`/includes/`),
// raw configuration JSON (`/data/`), deployment scripts (`/devops/`), and Git history (`/.git`)
// cannot be opened directly in a browser URL bar.
// - `preg_match(...)` tests `$uri` against a Regular Expression (`#...#i`, where `i` means
//   case-insensitive and `^/` means "starts at the root slash").
if (preg_match('#^/(includes/components|includes/header\.php|includes/footer\.php|data|devops|\.git)#i', $uri)) {
    // Set the HTTP status code in the response header to `403 Forbidden` so browsers,
    // search engines, and developer tools know access was intentionally denied.
    http_response_code(403);
    // `require` loads and executes another PHP file right here. Unlike `include`, if the
    // required file is missing, PHP halts immediately with a fatal error for safety.
    require __DIR__ . '/[RENAME_THIS_DIR]/errors/403.php';
    // Returning `true` tells PHP's built-in CLI server: "We already handled this request!"
    return true;
}

// ----------------------------------------------------------------------------
// STEP 3: STATIC ASSET PASSTHROUGH (CSS, JS, SVG, IMAGES, SAMPLE JSON/MD)
// ----------------------------------------------------------------------------
// When `header.php` asks the browser to load `<link href="/assets/css/root.css">` or
// `<script src="/assets/js/elara-spa.js">`, we do NOT want to treat that CSS/JS file
// like an HTML web page!
// - `$uri !== '/'`: Never treat the root homepage folder itself as a static file.
// - `is_file($requestedFile)`: Checks the hard drive to confirm a real file exists at that path.
// - `!str_ends_with(strtolower($requestedFile), '.php')`: Ensures `.php` scripts are NEVER
//   served as plain downloadable source code or executed outside our router.
if ($uri !== '/' && is_file($requestedFile) && !str_ends_with(strtolower($requestedFile), '.php')) {
    // Special rule of `php -S`: returning `false` from a router script instructs PHP's
    // built-in web server to serve the static file directly with the right MIME type
    // (`text/css`, `application/javascript`, `image/svg+xml`, etc.).
    return false;
}

// ----------------------------------------------------------------------------
// STEP 4: FRONT CONTROLLER DELEGATION (ALL CLEAN WEB PAGE URLS)
// ----------------------------------------------------------------------------
// If the request wasn't blocked in Step 2 and wasn't a static asset in Step 3, it's a
// clean page route (like `/`, `/project`, `/project/album-releases`, or a 404 typo).
// Hand the request off to the core Stardust Engine front-controller router!
require __DIR__ . '/[RENAME_THIS_DIR]/[RENAME_THIS_ROUTER].php';
