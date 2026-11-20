<?php
// Turn on PHP "Output Buffering" (`ob_start()`) before anything else happens!
// Normally, as soon as PHP `echo`es HTML, the server starts streaming bytes to the browser,
// locking HTTP headers forever. Output buffering holds all generated HTML in a temporary memory
// buffer until `ob_end_flush()` at the very bottom of this file—allowing us to safely call
// `http_response_code(404)` even midway through rendering if a page view turns out to be missing!
ob_start(); 
/**
 * ============================================================================
 * STARDUST ENGINE CMS - CORE SPA ROUTER (`[RENAME_THIS_ROUTER].php`)
 * ============================================================================
 * 
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   This file is the "Front Controller" (the central brain) of the Stardust Engine CMS.
 *   In an old-fashioned website, visiting `/about.html` just opens a single file. In a
 *   Content Management System (CMS), EVERY page shares a common navigation bar, theme
 *   colors, optional sidebar, footer, and persistent audio player. Instead of copy-pasting
 *   that boilerplate into 50 files, every page request comes HERE, and this script stitches
 *   the final HTML page together on the fly!
 *
 * How do requests reach this file?
 *   1. On First Load (Hard Load): When a visitor types a URL or refreshes the browser,
 *      Nginx (in production) or `router.php` (locally) forwards the request here. PHP
 *      builds and returns the complete HTML document (Server-Side Rendering / SSR).
 *   2. On Link Clicks (Soft SPA Navigation): When the visitor clicks a link on the site,
 *      `assets/js/elara-spa.js` intercepts the click and calls `fetch(url)` in the
 *      background. That `fetch()` ALSO hits this exact PHP router! PHP returns the new
 *      HTML, and `elara-spa.js` swaps `#elara-layout-wrapper` without stopping any music.
 *
 * What data feeds into it?
 *   - `$_SERVER['REQUEST_URI']`: The URL path requested by the browser (e.g., `/project/radio`).
 *   - `data/settings.json` (or `data/settings.example.json`): Site-wide defaults (site name,
 *     default theme, active modules like `stardust-player`, default header/sidebar/footer maps).
 *   - `data/routes/*.json`: Route dictionaries mapping public URLs to PHP content views in `/pages/`,
 *     including `"common"` blocks that share settings across an entire section.
 *
 * What HTML/behavior does it output?
 *   Assembles a complete, WCAG-accessible HTML5 document in five layers:
 *     1. `includes/header.php` (`<!doctype html>`, `<head>` SEO/OpenGraph tags, top `<header>` navbar)
 *     2. `<div id="elara-layout-wrapper">` (the main content zone swapped during SPA navigation)
 *     3. Optional `<aside>` sidebar (`includes/components/sidebars/*.php`)
 *     4. `<main id="main-content">` containing the matched `/pages/*.php` view (or `errors/404.php`)
 *     5. `includes/footer.php` (`#elara-master-footer` + persistent `#global-player-zone` modules)
 * 
 * SECURITY NOTICE (PRODUCTION): 
 *   Automated internet bots constantly scan websites for `/index.php` or `/wp-login.php`.
 *   In production Nginx deployments, rename `[RENAME_THIS_DIR]` and `[RENAME_THIS_ROUTER].php`
 *   to custom names (for example, `/amanda/elara.php`) and update your Nginx `try_files`
 *   directive accordingly. For local development, run `php -S localhost:8000 router.php`
 *   from the repository root.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: ESTABLISH THE PROJECT ROOT PATH & NORMALIZE THE URL
// ----------------------------------------------------------------------------
// `defined('ROOT_PATH')` checks if a global PHP constant named `ROOT_PATH` already exists.
// Constants (created with `define()`) are like JavaScript `const` variables, except they are
// automatically accessible in EVERY included PHP file without needing `global` keywords.
// Since this router lives one folder deep inside `/[RENAME_THIS_DIR]/`, `dirname(__DIR__)`
// steps up one directory level to the main `stardust-engine-cms` root folder.
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// Extract ONLY the URL path (ignoring `?query=parameters` such as `?id=alpha`, which stay
// safely accessible inside PHP's `$_GET` superglobal for dynamic views to read later).
$request_uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Strip trailing slashes (e.g., `/project/` becomes `/project`) so developers don't have
// to define every URL twice in `routes.json`. We check `strlen($request_uri) > 1` so we
// don't accidentally strip the single `/` representing the homepage!
if (strlen($request_uri) > 1) {
    $request_uri = rtrim($request_uri, '/');
}

// ----------------------------------------------------------------------------
// STEP 2: LOAD & VALIDATE GLOBAL SITE SETTINGS (`data/settings.json`)
// ----------------------------------------------------------------------------
// Build the path to `data/settings.json`. If a developer just cloned the repository and
// hasn't created a custom `settings.json` yet, gracefully fall back to `settings.example.json`.
$settingsFile = ROOT_PATH . '/data/settings.json';
if (!file_exists($settingsFile)) {
    $settingsFile = ROOT_PATH . '/data/settings.example.json';
}

// If neither configuration file exists on disk, stop immediately with HTTP `500 Internal Server Error`.
// `die(...)` prints a message and halts PHP execution right away.
if (!file_exists($settingsFile)) {
    http_response_code(500);
    die('Critical Error: Configuration file (data/settings.json) missing.');
}

// `file_get_contents()` reads the entire JSON file into a raw text string.
// `json_decode(..., true)` parses that JSON string into PHP data—similar to `JSON.parse()` in JS!
// IMPORTANT PHP TIP: Passing `true` as the second argument tells PHP to return an "associative
// array" (`$settings['siteName']`) instead of a `stdClass` object (`$settings->siteName`).
$settings = json_decode(file_get_contents($settingsFile), true);

// If someone accidentally left a trailing comma or typo in `settings.json`, `json_decode()`
// returns `null` and sets an internal error code checked via `json_last_error()`.
if (json_last_error() !== JSON_ERROR_NONE || !is_array($settings)) {
    http_response_code(500);
    die('Critical Error: Invalid JSON syntax in settings.json');
}

// Pull top-level values out of `$settings`, providing sensible fallback strings via `??`
// in case any optional key was omitted from `settings.json`.
$siteName     = $settings['siteName'] ?? 'Stardust Engine CMS'; 
$projectSlug  = $settings['projectSlug'] ?? 'stardust-engine-cms'; 
$cdnBaseUrl   = rtrim($settings['cdnBaseUrl'] ?? '', '/');
$defaultTheme = $settings['defaultTheme'] ?? 'light'; 

// Detect whether the browser connected over encrypted `https://` or local `http://`,
// and read the domain/port (`localhost:8000` or `example.com`) to build full OpenGraph URLs.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';

// Build the master `$defaults` associative array.
// `array_merge($arrayA, $arrayB)` combines two arrays (like `{ ...a, ...b }` object spread in JS):
// keys in the second array overwrite matching keys in the first array.
$defaults = array_merge($settings['defaults'] ?? [], [
    'title'           => $siteName, 
    'theme'           => $defaultTheme,
    'site'            => $projectSlug,
    'ogImage'         => $cdnBaseUrl . ($settings['defaults']['ogImage'] ?? '/assets/images/og-default.svg'),
    'ogUrl'           => $scheme . '://' . $host . $request_uri,
    'navbarBrandLogo' => !empty($settings['defaults']['navbarBrandLogo']) ? ($cdnBaseUrl . $settings['defaults']['navbarBrandLogo']) : ''
]);

// ----------------------------------------------------------------------------
// STEP 3: RECURSIVELY DISCOVER, PARSE & MERGE ROUTE FILES (`data/routes/*.json`)
// ----------------------------------------------------------------------------
// Large sites can organize routes across dozens of JSON files in nested subfolders inside
// `data/routes/` (e.g., `data/routes/blog.json`, `data/routes/music/albums.json`).
$masterRoutes = [];
$routeFiles = [];

if (is_dir(ROOT_PATH . '/data/routes')) {
    // PHP's Standard PHP Library (SPL) iterators walk through every subfolder automatically:
    // 1. `RecursiveDirectoryIterator` opens `data/routes` (skipping `.` and `..` pseudo-folders).
    // 2. `RecursiveIteratorIterator` flattens nested subfolders into a single loopable list.
    // 3. `RegexIterator` filters that list down to files ending in `.json` (case-insensitive).
    $directory = new RecursiveDirectoryIterator(ROOT_PATH . '/data/routes', FilesystemIterator::SKIP_DOTS);
    $iterator  = new RecursiveIteratorIterator($directory);
    $regex     = new RegexIterator($iterator, '/^.+\.json$/i', RecursiveRegexIterator::GET_MATCH);

    foreach ($regex as $file) {
        // Skip template `.example.json` files whenever real `.json` route files exist.
        if (str_ends_with(strtolower($file[0]), '.example.json')) {
            continue;
        }
        // `$routeFiles[] = ...` appends an item to the end of an array (just like `.push()` in JS).
        $routeFiles[] = $file[0];
    }

    // Out-of-the-box fallback: if no active `.json` files exist yet, use `route.example.json`.
    if (empty($routeFiles) && file_exists(ROOT_PATH . '/data/routes/route.example.json')) {
        $routeFiles[] = ROOT_PATH . '/data/routes/route.example.json';
    }
}

// Loop over each discovered JSON route file and merge its routes into `$masterRoutes`.
foreach ($routeFiles as $file) {
    $jsonContent = file_get_contents($file);
    $fileData = json_decode($jsonContent, true);

    // If one route file has a JSON syntax typo, log the exact filename to the server error log
    // and skip (`continue`) just that broken file instead of crashing the whole website!
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("Stardust Engine Error: Invalid JSON in " . basename($file) . " - " . json_last_error_msg());
        continue;
    }

    if (is_array($fileData)) {
        // --- 3A. HIERARCHICAL "COMMON" ROUTE INHERITANCE (DRY = Don't Repeat Yourself) ---
        // Every route JSON file can define a top-level `"common": { ... }` block containing
        // shared defaults (like `"showSidebar": true`, `"sidebar": "sidebar-default"`, `"theme": "light"`).
        // Here we extract `"common"`, remove (`unset`) it so nobody can visit `/common` as a URL,
        // and merge it UNDER every individual route in the file:
        //   `array_merge($commonConfig, $routeConfig)`
        // Because `$routeConfig` is second, any key set on a specific route (like `"sidebar": false`
        // on `/project/about`) cleanly overrides the inherited `"common"` value!
        if (isset($fileData['common']) && is_array($fileData['common'])) {
            $commonConfig = $fileData['common'];
            unset($fileData['common']);

            foreach ($fileData as $routeKey => $routeConfig) {
                if (is_array($routeConfig)) {
                    $fileData[$routeKey] = array_merge($commonConfig, $routeConfig);
                }
            }
        }
        // Merge this file's routes into the master lookup dictionary (`$masterRoutes['/project']`, etc.).
        $masterRoutes = array_merge($masterRoutes, $fileData);
    }
}

/**
 * ----------------------------------------------------------------------------
 * HELPER FUNCTION: `resolveAsset($map, $currentUri)`
 * ----------------------------------------------------------------------------
 * How does URL-based layout inheritance work?
 * Suppose `settings.json` has `"sidebarMap": { "/project": "sidebar-default" }`,
 * and the user visits `/project/album-releases`.
 *   1st loop check: Is `"/project/album-releases"` in `$map`? No.
 *   `dirname()` steps up one folder level to `"/project"`.
 *   2nd loop check: Is `"/project"` in `$map`? YES! Returns `"sidebar-default"`.
 *   If nothing matches all the way up, it checks `'/'` (root fallback), or returns `null`.
 */
if (!function_exists('resolveAsset')) {
    function resolveAsset($map, $currentUri) {
        if (!is_array($map)) return null;
        $path = rtrim(parse_url($currentUri, PHP_URL_PATH) ?: '/', '/');
        while ($path !== '' && $path !== '.' && $path !== '/') {
            if (isset($map[$path])) return $map[$path];
            $path = dirname($path);
            // Normalize Windows backslashes (`\`) to web forward slashes (`/`) for cross-OS safety.
            $path = str_replace('\\', '/', $path);
        }
        if (isset($map['/'])) return $map['/'];
        return null;
    }
}

// ----------------------------------------------------------------------------
// STEP 4: SMART ROUTER RESOLUTION (JSON LOOKUP -> ZERO-CONFIG AUTO-DISCOVERY)
// ----------------------------------------------------------------------------

// A. First, look up the requested URL path in our merged `$masterRoutes` dictionary.
//    For example, if `$request_uri` is `'/project/secret-page'`, `$pageConfig` receives
//    `['view' => 'pages/projects/literally-any-name', 'title' => ...]` from `routes.json`.
$pageConfig = $masterRoutes[$request_uri] ?? [];

// B. Zero-Config Auto-Discovery Fallback:
//    If the developer didn't write a JSON entry in `routes.json`, check if a matching `.php`
//    file physically exists inside `/pages/`!
//    - Request `/` checks `pages/home.php`
//    - Request `/contact` checks `pages/contact.php`
//    - Request `/blog` (a folder) checks `pages/blog/overview.php` or `pages/blog/home.php`
//      (Notice we use `overview.php` instead of `index.php` as part of Stardust's convention!)
if (!isset($pageConfig['view'])) {
    $potentialPath = ($request_uri === '/') ? 'pages/home' : 'pages' . $request_uri;
    
    if (file_exists(ROOT_PATH . '/' . $potentialPath . '.php')) {
        $pageConfig['view'] = $potentialPath;
    } elseif (is_dir(ROOT_PATH . '/' . $potentialPath)) {
        if (file_exists(ROOT_PATH . '/' . $potentialPath . '/overview.php')) {
            $pageConfig['view'] = $potentialPath . '/overview';
            $isIndexPage = true;
        } elseif (file_exists(ROOT_PATH . '/' . $potentialPath . '/home.php')) {
            $pageConfig['view'] = $potentialPath . '/home';
            $isIndexPage = true;
        }
    }
}

// C. Sidebar Intelligence & Auto-Title Generation:
//    Once we know a valid view exists, decide whether to show a left-hand `<aside>` sidebar.
if (isset($pageConfig['view'])) {
    $sidebarMap = $settings['sidebarMap'] ?? [];
    
    // Shorthand support: setting `"sidebar": false` or `"sidebar": "none"` in `routes.json`
    // (like `/project/about` does!) explicitly turns off the sidebar for a full-width page.
    if (array_key_exists('sidebar', $pageConfig) && ($pageConfig['sidebar'] === false || $pageConfig['sidebar'] === 'none')) {
        $pageConfig['showSidebar'] = false;
        $pageConfig['sidebar'] = 'sidebar-default';
    } elseif (!isset($pageConfig['sidebar'])) {
        // Otherwise, climb the URL hierarchy in `settings.json`'s `sidebarMap` to find one.
        $resolvedSidebar = resolveAsset($sidebarMap, $request_uri);
        if ($resolvedSidebar) $pageConfig['sidebar'] = $resolvedSidebar;
    }

    // If `showSidebar` still wasn't explicitly set to true/false, infer a smart default.
    if (!isset($pageConfig['showSidebar'])) {
        if (isset($pageConfig['sidebar']) && $pageConfig['sidebar'] !== 'sidebar-default') {
             $pageConfig['showSidebar'] = true;
        } elseif (!empty($isIndexPage)) {
            $pageConfig['showSidebar'] = false;
        }
    }

    // If an auto-discovered page has no `"title"` in JSON, turn the URL slug (e.g., `album-releases`)
    // into human-friendly Title Case (`Album Releases | Stardust Engine CMS`).
    if (!isset($pageConfig['title'])) {
        $slug = basename($request_uri);
        $pageConfig['title'] = ($slug === '' || $slug === 'index.php')
            ? 'Home | ' . $siteName
            : ucwords(str_replace('-', ' ', $slug)) . ' | ' . $siteName;
    }
}

// ----------------------------------------------------------------------------
// STEP 5: ASSEMBLE FINAL CONFIGURATION & RENDER COMPOSITE HTML LAYOUT
// ----------------------------------------------------------------------------
// Merge `$pageConfig` over `$defaults` so every expected variable is guaranteed to exist.
// Note: If no route matched in Step 4A or 4B, `$defaults['view']` is `'errors/404'`.
$config = array_merge($defaults, $pageConfig);

// Set the proper HTTP status code when rendering error views so browsers and SEO crawlers
// don't mistake a missing page for a `200 OK` valid page!
if (($config['view'] ?? '') === 'errors/500') {
    http_response_code(500);
} elseif (($config['view'] ?? '') === 'errors/404') {
    http_response_code(404);
}

// Unpack `$config` entries into clean top-level PHP variables.
// WHY? In PHP, any file loaded below with `require_once` or `include` (like `header.php`,
// `pages/home.php`, and `footer.php`) runs in this exact variable scope and can read
// `$pageTitle`, `$cdnBaseUrl`, `$ogDescription`, etc. directly!
$pageTitle        = $config['title'] ?? $siteName;
$currentPageTheme = $config['pageTheme'] ?? ($config['theme'] ?? 'light');
$showSidebar      = !empty($config['showSidebar']);
$currentSite      = $config['site'] ?? $projectSlug;
$ogTitle          = $config['ogTitle'] ?? $pageTitle;
$ogDescription    = $config['ogDescription'] ?? '';
$ogImage          = $config['ogImage'] ?? '';
$ogUrl            = $config['ogUrl'] ?? ($scheme . '://' . $host . $request_uri);
$navbarBrandLogo  = $config['navbarBrandLogo'] ?? '';
$navbarBrandText  = $config['navbarBrandText'] ?? $siteName;
$navbarBrandLink  = $config['navbarBrandLink'] ?? '/';
$navbarBrandAlt   = $config['navbarBrandAlt'] ?? 'Site Logo';
$navbarBrandClass = $config['navbarBrandClass'] ?? '';

// Resolve the physical file paths for the top navigation menu (`header-*.php`)
// and contextual sidebar (`sidebar-*.php`).
if (isset($pageConfig['headerMenu'])) {
    $headerFile = $pageConfig['headerMenu'];
} else {
    $headerMap  = $settings['headerMap'] ?? [];
    $headerFile = resolveAsset($headerMap, $request_uri) ?? 'header-default';
}
$currentHeaderMenu = ROOT_PATH . '/includes/components/headers/' . $headerFile . '.php';
$currentSidebar    = ROOT_PATH . '/includes/components/sidebars/' . ($config['sidebar'] ?? 'sidebar-default') . '.php';

// --- LAYER 1: OUTPUT GLOBAL `<head>` & TOP `<header>` NAVBAR ---
// `require_once` loads `includes/header.php` (ensuring it is never accidentally included twice).
require_once ROOT_PATH . '/includes/header.php';

// --- LAYER 2: OPEN `#elara-layout-wrapper` (THE SPA SWAP ZONE!) ---
// CRITICAL SPA CONNECTION: Look at `id="elara-layout-wrapper"` below!
// When a user clicks a link, `assets/js/elara-spa.js` fetches the next page and replaces
// THIS `<div id="elara-layout-wrapper">` in the live browser DOM while leaving `#global-player-zone`
// in `footer.php` completely untouched—that's why music keeps playing across pages!
echo '<div id="elara-layout-wrapper" class="container-fluid flex-grow-1 d-flex p-0">';
echo '  <div class="row flex-grow-1 m-0 w-100">';

// --- LAYER 3: OUTPUT OPTIONAL `<aside>` SIDEBAR + OPEN `<main id="main-content">` ---
// Accessibility note: `id="main-content"` and `tabindex="-1"` allow both the "Skip to Main Content"
// keyboard link in `header.php` AND `elara-spa.js` (`mainContent.focus()`) to move screen-reader
// focus straight to the new page's content after every navigation!
if ($showSidebar && file_exists($currentSidebar)) {
    // Two-column responsive Bootstrap grid: sidebar takes 3/12 columns on medium screens (`col-md-3`)
    // and 2/12 on large screens (`col-lg-2`), hidden on mobile (`d-none d-md-block`), while `<main>`
    // takes the remaining 9 or 10 columns.
    echo '    <aside class="col-md-3 col-lg-2 d-none d-md-block bg-body-tertiary border-end p-3" aria-label="Section Navigation">';
    require_once $currentSidebar;
    echo '    </aside>';
    echo '    <main id="main-content" class="col-md-9 col-lg-10 p-4" tabindex="-1" style="outline:none;">';
} else {
    // Full-width single-column layout (`col-12`) when `showSidebar` is false (e.g., `/` or `/project/about`).
    echo '    <main id="main-content" class="col-12 p-0" tabindex="-1" style="outline:none;">'; 
}

// --- LAYER 4: INJECT THE PAGE VIEW (OR 404 NOT FOUND FALLBACK) ---
// Check that the target `.php` view file actually exists under `ROOT_PATH` before requiring it.
if (!empty($config['view']) && file_exists(ROOT_PATH . '/' . $config['view'] . '.php')) {
    require_once ROOT_PATH . '/' . $config['view'] . '.php';
} else {
    // Because `ob_start()` is active at the top of this file, we can still cleanly set
    // `http_response_code(404)` right here even though `header.php` was already echoed into the buffer!
    http_response_code(404);
    if (file_exists(__DIR__ . '/errors/404.php')) {
        require_once __DIR__ . '/errors/404.php';
    } else {
        echo '<div class="container py-5"><h1>404 Not Found</h1></div>';
    }
}

// Close `<main>`, `.row`, and `#elara-layout-wrapper`.
echo '    </main>'; 
echo '  </div>'; 
echo '</div>'; 

// --- LAYER 5: OUTPUT GLOBAL FOOTER & PERSISTENT MODULES (AUDIO PLAYER) ---
require_once ROOT_PATH . '/includes/footer.php';

// Flush (send) the completed HTML buffer from server memory out to the browser!
ob_end_flush();
?>
