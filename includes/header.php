<?php
/**
 * =========================================================================================
 * STARDUST ENGINE CMS - GLOBAL DOCUMENT HEAD & TOP NAVBAR (`includes/header.php`)
 * =========================================================================================
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   Every HTML web page starts with `<!doctype html>`, `<html lang="en">`, a `<head>` block
 *   (invisible metadata for browsers, search engines, and social media previews), and the
 *   visible top `<header>` navigation bar. Instead of repeating these ~450 lines in every
 *   page inside `/pages/`, our router (`[RENAME_THIS_ROUTER].php`) includes `header.php`
 *   once at the top of every rendered response!
 *
 * How do requests reach this file, and what variables feed into it?
 *   Included via `require_once ROOT_PATH . '/includes/header.php'` inside `[RENAME_THIS_ROUTER].php`
 *   (or inside standalone `errors/*.php` pages). Because PHP `require_once` shares variable
 *   scope with its caller, this file reads `$settings`, `$pageConfig`, `$pageTitle`,
 *   `$currentPageTheme`, `$ogTitle`, `$ogDescription`, `$ogImage`, `$ogUrl`, and `$currentHeaderMenu`.
 *
 * Key Web Concepts Demonstrated Inside This File:
 *   1. XSS Protection with `htmlspecialchars()`: Converts `<`, `>`, `"`, `&` into safe HTML
 *      entities so untrusted or special characters can never break attributes or inject `<script>` tags.
 *   2. SEO, OpenGraph (`og:*`), Twitter Cards, & Schema.org JSON-LD: Gives Discord, iMessage,
 *      Slack, LinkedIn, X/Twitter, and Google rich link preview cards with titles & images!
 *   3. Zero-FOUC Theme Bootstrapping: Runs a tiny synchronous JavaScript IIFE inside `<head>`
 *      BEFORE `<body>` paints, setting `data-bs-theme="dark"` or `"light"` in 0ms so users in
 *      Dark Mode never get blinded by a white flash on initial page load!
 *   4. Accessibility First: Includes a keyboard "Skip to Main Content" link (`#main-content`),
 *      ARIA attributes (`aria-label`, `aria-expanded`, `aria-hidden`), and Elara `#page-loader`.
 *
 * CRITICAL PHP HEADER RULE:
 *   Keep `<?php` on Line 1 with zero whitespace or HTML comments above it!
 * =========================================================================================
 */

// -----------------------------------------------------------------------------------------
// STEP 1: RESOLVE SITE CONTEXT & FORCED DARK MODE CHECK
// -----------------------------------------------------------------------------------------
// Grab the current site slug and theme name passed down from `[RENAME_THIS_ROUTER].php`.
$site  = $currentSite ?? 'default';
$theme = $currentPageTheme ?? 'light';

// Check if this page's theme (e.g., `"dark"`, `"space-theme"`, `"terminal"`) appears in
// `settings.json`'s `"forceDarkThemes"` list. Notice `in_array($needle, $haystack, true)`:
// passing `true` as the 3rd argument enforces STRICT type checking (`===` instead of loose `==`),
// a PHP best practice just like preferring `===` over `==` in JavaScript!
$dark_themes = $settings['forceDarkThemes'] ?? ['dark'];
$force_dark_mode = in_array($theme, $dark_themes, true);

// -----------------------------------------------------------------------------------------
// STEP 2: BUILD SAFE CSS `font-family` STACK FROM JSON ARRAY
// -----------------------------------------------------------------------------------------
// `settings.json` (or a route override) stores `"brandFont": ["system-ui", "-apple-system", "sans-serif"]`.
$font_stack = $pageConfig['brandFont'] ?? $settings['brandFont'] ?? ['system-ui', 'sans-serif'];

if (!is_array($font_stack) || empty($font_stack)) { 
    $font_stack = ['system-ui', 'sans-serif']; 
}

// In CSS, generic font keywords (`sans-serif`, `system-ui`, `monospace`) MUST NOT be wrapped in
// quotes, whereas named multi-word fonts (`'Space Grotesk'`) SHOULD be wrapped in quotes!
// `array_map()` works just like `.map()` in JavaScript, transforming each font item in the array,
// and `implode(', ', ...)` works just like `.join(', ')` in JavaScript!
$css_font_parts = array_map(function($font) {
    $generics = ['serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui'];
    return in_array(strtolower($font), $generics, true) ? $font : "'$font'";
}, $font_stack);

$brand_font_css = implode(', ', $css_font_parts);

// -----------------------------------------------------------------------------------------
// STEP 3: COLLECT CRITICAL ABOVE-THE-FOLD LOGO IMAGES FOR `<link rel="preload">`
// -----------------------------------------------------------------------------------------
// Preloading the navbar logo tells the browser to start downloading it immediately alongside CSS
// so the top navigation bar never pops in late (improving Largest Contentful Paint / LCP).
$critical_images = [];
if (!empty($pageConfig['navbarBrandLogo'])) {
    $critical_images[] = $pageConfig['navbarBrandLogo'];
} elseif (!empty($navbarBrandLogo)) {
    $critical_images[] = $navbarBrandLogo;
}
if (!empty($pageConfig['navbarBrandLogoDark'])) {
    $critical_images[] = $pageConfig['navbarBrandLogoDark'];
}

// -----------------------------------------------------------------------------------------
// STEP 4: RESOLVE CANONICAL & SOCIAL SHARE METADATA FALLBACKS
// -----------------------------------------------------------------------------------------
// Ensure every metadata variable has a valid value even when `header.php` is loaded directly
// by a standalone error page (`errors/404.php`, `errors/500.php`) where the router didn't run!
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$resolvedCanonicalUrl = $ogUrl ?? ($scheme . '://' . $host . $requestPath);
$resolvedSiteName = $settings['siteName'] ?? 'Stardust Engine CMS';
$resolvedTitle = $pageTitle ?? $resolvedSiteName;
$resolvedOgTitle = $ogTitle ?? $resolvedTitle;
$resolvedOgDesc = $ogDescription ?? 'A blazing-fast, zero-database flat-file CMS powered by PHP 8.5 and the Elara Vanilla JS SPA Router.';
$resolvedOgImage = $ogImage ?? ($scheme . '://' . $host . '/assets/images/og-default.svg');
// Infer the image MIME type from the URL path extension (with optional router overrides)
// so Facebook, Discord, and LinkedIn know the image format and dimensions before fetching pixels.
$resolvedOgImgPath = strtolower((string)parse_url($resolvedOgImage, PHP_URL_PATH));
$resolvedOgImageType = $ogImageType ?? (
    str_ends_with($resolvedOgImgPath, '.svg') ? 'image/svg+xml' :
    (str_ends_with($resolvedOgImgPath, '.png') ? 'image/png' :
    (str_ends_with($resolvedOgImgPath, '.webp') ? 'image/webp' : 'image/jpeg'))
);
$resolvedOgImageWidth  = (int)($ogImageWidth ?? 1200);
$resolvedOgImageHeight = (int)($ogImageHeight ?? 630);
?>
<!doctype html>
<?php // `lang="en"` tells screen readers which pronunciation dictionary to use; `data-bs-theme="dark"` is injected server-side only when forced by route config. ?>
<html lang="en" class="h-100" <?php echo $force_dark_mode ? 'data-bs-theme="dark"' : ''; ?>>
  <head>
    
    <?php 
    /**
     * -------------------------------------------------------------------------------------
     * OPTIONAL ANALYTICS INTEGRATION (`data/settings.json`)
     * -------------------------------------------------------------------------------------
     * Disabled (`"enabled": false`) out of the box for complete privacy! Only outputs the
     * Google Analytics `gtag.js` snippet if an administrator explicitly turns it on and
     * supplies a `trackingId` in `data/settings.json`. Notice PHP's `if (...): ... endif;`
     * alternative syntax, which makes conditional HTML blocks clean and easy to read!
     */
    if (
        isset($settings['analytics']['enabled']) && 
        $settings['analytics']['enabled'] === true &&
        !empty($settings['analytics']['trackingId'])
    ): 
    ?>
        <!-- Google tag (gtag.js) + Social Click-ID (`fbclid`) Attribution -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($settings['analytics']['trackingId']); ?>"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('js', new Date());
          (function () {
            var cfg = {};
            var socialEvt = null;
            try {
              var u = new URL(window.location.href);
              var sp = u.searchParams;
              var ref = (document.referrer || '').toLowerCase();
              var fbSrc = ref.indexOf('instagram.com') !== -1 ? 'instagram' : (ref.indexOf('threads.net') !== -1 ? 'threads' : 'facebook');
              var clickMap = [
                ['fbclid', fbSrc, 'social'],
                ['mibextid', 'facebook', 'social'],
                ['sfnsn', 'facebook', 'social'],
                ['fb_source', 'facebook', 'social'],
                ['fb_ref', 'facebook', 'social'],
                ['igshid', 'instagram', 'social'],
                ['igsh', 'instagram', 'social'],
                ['ttclid', 'tiktok', 'social'],
                ['li_fat_id', 'linkedin', 'social'],
                ['twclid', 'x', 'social'],
                ['rdt_cid', 'reddit', 'social'],
                ['msclkid', 'bing', 'cpc']
              ];
              for (var i = 0; i < clickMap.length; i++) {
                if (sp.has(clickMap[i][0])) {
                  if (!sp.has('utm_source')) cfg.campaign_source = clickMap[i][1];
                  if (!sp.has('utm_medium')) cfg.campaign_medium = clickMap[i][2];
                  if (!sp.has('utm_campaign')) cfg.campaign_name = clickMap[i][1] + '_share';
                  socialEvt = { social_network: clickMap[i][1], click_id_param: clickMap[i][0], landing_path: u.pathname || '/' };
                  break;
                }
              }
              var noiseKeys = ['fbclid', 'mibextid', 'sfnsn', 'fb_action_ids', 'fb_action_types', 'fb_source', 'fb_ref', 'igshid', 'igsh', 'ttclid', 'li_fat_id', 'twclid', 'rdt_cid', 'msclkid'];
              var stripped = false;
              for (var j = 0; j < noiseKeys.length; j++) {
                if (sp.has(noiseKeys[j])) { sp.delete(noiseKeys[j]); stripped = true; }
              }
              if (stripped) {
                var cleanQuery = sp.toString();
                var cleanRel = u.pathname + (cleanQuery ? '?' + cleanQuery : '') + u.hash;
                cfg.page_location = u.origin + cleanRel;
                var cleanBar = function () {
                  try { if (window.history && typeof window.history.replaceState === 'function') window.history.replaceState(window.history.state, '', cleanRel); } catch (e2) {}
                };
                if (document.readyState === 'complete') cleanBar();
                else window.addEventListener('load', cleanBar, { once: true });
              }
            } catch (e) {}
            gtag('config', '<?php echo htmlspecialchars($settings['analytics']['trackingId']); ?>', cfg);
            if (socialEvt) gtag('event', 'social_click_arrival', socialEvt);
          })();
        </script>
    <?php endif; ?>

    <!-- Character encoding (`utf-8` supports international accents & emoji) and mobile responsive scaling -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Primary Browser Tab Title & Search Engine Snippet Description -->
    <!-- SECURITY NOTE: `htmlspecialchars()` escapes `<`, `>`, `&`, and `"` to prevent Cross-Site Scripting (XSS)! -->
    <title><?php echo htmlspecialchars($resolvedTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($resolvedOgDesc); ?>">
    
    <!-- Open Graph (`og:*`) Protocol Tags: Read by Discord, iMessage, Slack, Facebook, and LinkedIn when someone pastes a link! -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($resolvedSiteName); ?>">
    <meta property="og:locale" content="en_US">
    <meta property="og:logo" content="https://assets.raggiesoft.com/common/images/favicons/web-app-manifest-512x512.png">
    <meta property="og:title" content="<?php echo htmlspecialchars($resolvedOgTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($resolvedOgDesc); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($resolvedOgImage); ?>">
    <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($resolvedOgImage); ?>">
    <meta property="og:image:type" content="<?php echo htmlspecialchars($resolvedOgImageType); ?>">
    <meta property="og:image:width" content="<?php echo $resolvedOgImageWidth; ?>">
    <meta property="og:image:height" content="<?php echo $resolvedOgImageHeight; ?>">
    <meta property="og:image:alt" content="<?php echo htmlspecialchars($resolvedOgTitle . ' — ' . $resolvedSiteName); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($resolvedCanonicalUrl); ?>">

    <!-- Twitter / X Large Summary Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($resolvedOgTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($resolvedOgDesc); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($resolvedOgImage); ?>">
    <meta name="twitter:image:alt" content="<?php echo htmlspecialchars($resolvedOgTitle . ' — ' . $resolvedSiteName); ?>">

    <!-- Canonical URL: Tells search engines the single official URL for this page to prevent duplicate-URL penalties -->
    <link rel="canonical" href="<?php echo htmlspecialchars($resolvedCanonicalUrl); ?>">

    <?php
    /**
     * -------------------------------------------------------------------------------------
     * STRUCTURED DATA INJECTION (Schema.org JSON-LD)
     * -------------------------------------------------------------------------------------
     * Search engines understand machine-readable JSON-LD (`application/ld+json`) far more
     * reliably than scraping HTML tags. `json_encode(..., JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)`
     * serializes our PHP `$schema` associative array into clean JSON without escaping `/` as `\/`.
     */
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "WebPage",
        "name" => $resolvedTitle,
        "description" => $resolvedOgDesc,
        "url" => $resolvedCanonicalUrl
    ];
    ?>
    <script type="application/ld+json">
        <?php echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
    </script>

    <?php
    /**
     * -------------------------------------------------------------------------------------
     * CORE CSS ASSET QUEUE (CASCADE ORDER MATTERS!)
     * -------------------------------------------------------------------------------------
     * Why load Bootstrap FIRST and our `/assets/css/*.css` files SECOND?
     * The "C" in CSS stands for "Cascading": when two rules have equal specificity, the rule
     * loaded LATER wins! Loading Bootstrap 5.3.8 first gives us the responsive 12-column grid,
     * cards, and modals, and loading `root.css` -> `extras.css` afterward lets our custom
     * WCAG-compliant color variables cleanly override Bootstrap's defaults!
     */
    ?>
    <!-- 1. Bootstrap 5.3.8 Core CSS & Bootstrap Icons 1.11.3 (Free Public CDN — works immediately out-of-the-box) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">

    <!-- 2. Font Awesome Icons (Uses custom Pro Kit if configured in `data/settings.json`, otherwise Free 6.7.2 CDN) -->
    <?php if (!empty($settings['fontAwesomeKit'])): ?>
        <script src="<?php echo htmlspecialchars($settings['fontAwesomeKit']); ?>" crossorigin="anonymous"></script>
    <?php else: ?>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet" crossorigin="anonymous" referrerpolicy="no-referrer">
    <?php endif; ?>

    <!-- 3. Optional Web Awesome Web Components Kit (If configured in `data/settings.json`) -->
    <?php if (!empty($settings['webAwesomeKit'])): ?>
        <script src="<?php echo htmlspecialchars($settings['webAwesomeKit']); ?>" crossorigin="anonymous"></script>
    <?php endif; ?>

    <!-- 4. Local Stardust Engine 5-File Stylesheet Suite -->
    <link href="/assets/css/root.css" rel="stylesheet">
    <link href="/assets/css/safety-net.css" rel="stylesheet">
    <link href="/assets/css/header.css" rel="stylesheet">
    <link href="/assets/css/footer.css" rel="stylesheet">
    <link href="/assets/css/extras.css" rel="stylesheet">

    <?php 
    // 5. Optional route-specific CSS theme stylesheet override from `data/routes/*.json`
    if (!empty($currentPageTheme) && $currentPageTheme !== 'light' && $currentPageTheme !== 'dark' && $currentPageTheme !== '/assets/css/root.css'): ?>
        <link href="<?php echo htmlspecialchars($currentPageTheme); ?>" rel="stylesheet">
    <?php endif; ?>

    <?php 
    // Emit `<link rel="preload" as="image">` tags for critical brand logos collected in Step 3
    foreach ($critical_images as $imgUrl): ?>
        <?php if ($imgUrl): ?><link rel="preload" as="image" href="<?php echo htmlspecialchars($imgUrl); ?>"><?php endif; ?>
    <?php endforeach; ?>
    
    <!-- Mobile Safari / Chrome address-bar tint colors matching our Light (`#f8f9fa`) and Dark (`#0b0f19`) surfaces -->
    <meta name="theme-color" content="#f8f9fa" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b0f19" media="(prefers-color-scheme: dark)">

    <!-- Load the Elara Vanilla JS SPA Router (`defer` downloads in parallel without blocking HTML parsing, then runs right before `DOMContentLoaded`) -->
    <script src="/assets/js/elara-spa.js" defer></script>    
    
    <style>
        /* Apply the dynamically computed `brandFont` stack from `settings.json` */
        .brand-font { font-family: <?php echo $brand_font_css; ?> !important; }
        
        /* --- Elara Full-Screen Pre-Loader Overlay (`#page-loader`) --- */
        /* Covers the viewport (`position: fixed; z-index: 99999`) during initial boot or slow SPA network jumps,
         * then fades out smoothly (`opacity: 0; pointer-events: none`) once `.loader-hidden` is added. */
        #page-loader {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: var(--bs-body-bg); color: var(--bs-body-color);
            z-index: 99999; display: flex; flex-direction: column; justify-content: center; align-items: center;
            opacity: 1; visibility: visible; transition: opacity 0.35s ease-in-out, visibility 0s 0s;
        }
        #page-loader.loader-hidden {
            opacity: 0; visibility: hidden; pointer-events: none; transition: opacity 0.35s ease-in-out, visibility 0s 0.35s;
        }
        .loader-progress-container {
            width: 280px; height: 4px; margin-top: 20px; position: relative; overflow: hidden;
            background-color: rgba(var(--bs-secondary-rgb), 0.2); border-radius: 2px;
        }
        .loader-progress-bar {
            height: 100%; width: 0%; transition: width 0.2s ease;
            background-color: var(--bs-primary); box-shadow: 0 0 10px var(--bs-primary);
        }
        
        /* --- Corporate Logo Filtering Options --- */
        .navbar-brand-corporate-img { mix-blend-mode: multiply; }
        [data-bs-theme="dark"] .navbar-brand-corporate-img {
            filter: invert(1) grayscale(100%); mix-blend-mode: screen;
        }

        /* --- Custom Animated 3-Bar Hamburger Menu Icon (Morphs into an "X" when expanded!) --- */
        /* Notice `.navbar-toggler:focus-visible`: shows a clear 2px blue focus ring when a keyboard
         * user presses `Tab` onto the menu button, satisfying WCAG 2.1 AA Focus Visible (2.4.7)! */
        .navbar-toggler { border: none; padding: 0.5rem; }
        .navbar-toggler:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: 2px; box-shadow: none; }
        
        .hamburger-icon {
            width: 28px;
            height: 20px;
            position: relative;
            transform: rotate(0deg);
            transition: .35s ease-in-out;
            cursor: pointer;
        }

        .hamburger-icon span {
            display: block;
            position: absolute;
            height: 2px;
            width: 100%;
            background: var(--bs-body-color); 
            border-radius: 9px;
            opacity: 1;
            left: 0;
            transform: rotate(0deg);
            transition: .25s ease-in-out;
        }

        /* Closed state: three parallel horizontal bars at 0px, 9px, and 18px */
        .hamburger-icon span:nth-child(1) { top: 0px; }
        .hamburger-icon span:nth-child(2) { top: 9px; }
        .hamburger-icon span:nth-child(3) { top: 18px; }

        /* Open state (`aria-expanded="true"` toggled automatically by Bootstrap Collapse JS):
         * Bar 1 & Bar 3 move to the middle (`top: 9px`) and rotate +/-135deg into an "X",
         * while Bar 2 slides off-screen and fades out (`opacity: 0`)! */
        .navbar-toggler[aria-expanded="true"] .hamburger-icon span:nth-child(1) {
            top: 9px;
            transform: rotate(135deg);
        }
        .navbar-toggler[aria-expanded="true"] .hamburger-icon span:nth-child(2) {
            opacity: 0;
            left: -60px;
        }
        .navbar-toggler[aria-expanded="true"] .hamburger-icon span:nth-child(3) {
            top: 9px;
            transform: rotate(-135deg);
        }

        /* --- Dual-Image Light/Dark Logo Toggling (`.theme-img-light` / `.theme-img-dark`) --- */
        /* Lets you supply two separate crisp SVG/PNG logos (`navbarBrandLogo` + `navbarBrandLogoDark`)
         * and swaps visibility purely via CSS with zero JavaScript flicker! */
        .theme-img-light { display: inline-block !important; }
        .theme-img-dark { display: none !important; }
        [data-bs-theme="dark"] .theme-img-light { display: none !important; }
        [data-bs-theme="dark"] .theme-img-dark { display: inline-block !important; }

        @media (prefers-color-scheme: dark) {
            html:not([data-bs-theme="light"]) .theme-img-light { display: none !important; }
            html:not([data-bs-theme="light"]) .theme-img-dark { display: inline-block !important; }
        }
    </style>

    <script>
    /**
     * -------------------------------------------------------------------------------------
     * SYNCHRONOUS CLIENT-SIDE THEME INITIALIZER (ZERO-FOUC PATTERN)
     * -------------------------------------------------------------------------------------
     * JAVASCRIPT 101 CONCEPT — WHY IS THIS `<script>` IN `<head>` WITHOUT `defer`?
     *   Normally we put `defer` on scripts so HTML renders first. THIS tiny script is the one
     *   famous exception in modern web engineering! Because it runs synchronously BEFORE `<body>`
     *   is painted on screen, it checks `localStorage.getItem('theme')` (or OS Dark Mode via
     *   `window.matchMedia('(prefers-color-scheme: dark)')`) and stamps `data-bs-theme="dark"`
     *   onto `<html>` BEFORE the very first frame is drawn—preventing a blinding white flash!
     *
     *   Also notice `(function() { ... })();` — this is an **IIFE** (Immediately Invoked Function
     *   Expression). Wrapping variables inside `(function(){ ... })()` keeps `isForcedByServer`,
     *   `getPreferredTheme`, and `setTheme` strictly private so they don't pollute `window`!
     */
    (function() {
        // Remember if PHP already forced `data-bs-theme="dark"` on `<html>` for this specific route.
        const isForcedByServer = document.documentElement.hasAttribute('data-bs-theme');
        
        const getPreferredTheme = () => {
            // Wrap `localStorage` in `try/catch` because strict browser privacy modes (like Safari Private
            // Browsing with all cookies blocked) can throw a `SecurityError` when touching `localStorage`.
            try {
                const storedTheme = localStorage.getItem('theme');
                if (storedTheme === 'light' || storedTheme === 'dark') return storedTheme;
            } catch (e) {}
            // If the user hasn't manually clicked the Theme toggle yet, follow their OS Dark/Light setting!
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        };
        
        const setTheme = theme => {
            if (!isForcedByServer) {
                document.documentElement.setAttribute('data-bs-theme', theme);
            }
        };
        
        // Apply immediately before `<body>` renders!
        setTheme(getPreferredTheme());
        
        // Listen live if the user's laptop automatically switches from Light -> Dark at sunset!
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            try {
                const storedTheme = localStorage.getItem('theme');
                if (storedTheme !== 'light' && storedTheme !== 'dark') setTheme(getPreferredTheme());
            } catch (e) {
                setTheme(getPreferredTheme());
            }
        });
    })();
    </script>
  </head>
  
  <?php // Flexbox Sticky-Footer Shell: `d-flex flex-column min-vh-100` makes `<body>` at least 100% of the screen height so `<footer class="mt-auto">` always sits neatly at the bottom even on short pages! ?>
  <body class="d-flex flex-column min-vh-100">
    
    <!-- WCAG 2.1 AA Bypass Block (2.4.1): Invisible until a keyboard user presses `Tab`, allowing them to jump straight past the navbar to `#main-content`! -->
    <a href="#main-content" class="rs-skip-link visually-hidden-focusable p-3 m-2 bg-primary text-white rounded position-fixed start-0 top-0 text-decoration-none fw-bold shadow" style="z-index: 10000;">
        Skip to Main Content
    </a>
    
    <!-- Elara Page Loading Overlay (`aria-hidden="true"` keeps decorative loading telemetry silent on screen readers) -->
    <div id="page-loader" aria-hidden="true">
        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h4 class="text-uppercase fw-bold brand-font" style="letter-spacing: 2px;">
            <?php echo htmlspecialchars($pageConfig['siteName'] ?? $settings['siteName'] ?? 'Stardust Engine'); ?>
        </h4>
        <div class="loader-progress-container">
            <div class="loader-progress-bar" id="loader-bar"></div>
        </div>
        <div class="text-secondary font-monospace small mt-2" id="loader-text">&gt; INITIALIZING...</div>
    </div>
    
    <script>
    /**
     * -------------------------------------------------------------------------------------
     * PRE-LOADER PROGRESS BAR ORCHESTRATOR
     * -------------------------------------------------------------------------------------
     * Listens for custom events dispatched by `assets/js/elara-spa.js`:
     *   - `'elara:navigating'`: Reveals `#page-loader` and smoothly eases `#loader-bar` toward 95%.
     *   - `'elara:loaded'`: Snaps `#loader-bar` to 100% and fades out `#page-loader` via `.loader-hidden`.
     */
    (function() {
        const loader = document.getElementById('page-loader');
        const bar = document.getElementById('loader-bar');
        const text = document.getElementById('loader-text');
        let progress = 0;
        let progressInterval;

        // Asymptotic "Zeno's Paradox" progress curve: moves briskly at first, slowing down near 95%
        // so the bar never freezes awkwardly if a slow 3G mobile network takes an extra second.
        function startHeartbeat() {
            if (progressInterval) clearInterval(progressInterval);
            progress = 15; 
            if (bar) { bar.style.width = '15%'; bar.style.opacity = '1'; }
            
            progressInterval = setInterval(() => {
                let step = (95 - progress) / 40; 
                if (step < 0.2) step = 0.2; 
                progress += step; 
                if (progress > 95) progress = 95; 
                if (bar) bar.style.width = progress + '%';
                
                if (text) {
                    if (progress < 35) text.innerText = "> ESTABLISHING UPLINK...";
                    else if (progress < 65) text.innerText = "> RESOLVING JSON ROUTE...";
                    else text.innerText = "> HYDRATING VIEW...";
                }
            }, 40);
        }

        // Complete the bar to 100% and fade out the overlay cleanly.
        function finishLoad() {
            if (progressInterval) clearInterval(progressInterval);
            if (bar) bar.style.width = '100%';
            if (text) text.innerText = "> READY.";
            
            setTimeout(() => { 
                if (loader) loader.classList.add('loader-hidden'); 
                setTimeout(() => { 
                    if (bar) { bar.style.width = '0%'; bar.style.opacity = '0'; }
                }, 350);
            }, 150);
        }

        // Triggered at the start of `navigateTo()` in `elara-spa.js`
        document.addEventListener('elara:navigating', () => {
            if (loader) {
                loader.classList.remove('loader-hidden');
                if (text) text.innerText = "> INITIALIZING JUMP...";
                startHeartbeat();
            }
        });

        // Triggered at the end of `navigateTo()` in `elara-spa.js`
        document.addEventListener('elara:loaded', finishLoad);

        // `pageshow` with `event.persisted === true` handles Safari/Chrome's Back-Forward Cache (bfcache),
        // ensuring the loader is hidden if the browser restores a cached page snapshot.
        window.addEventListener('pageshow', (event) => {
            if (event.persisted && loader) loader.classList.add('loader-hidden');
        });

        // Hide the initial hard-load overlay as soon as the DOM is ready!
        document.addEventListener('DOMContentLoaded', () => {
            if (loader && !loader.classList.contains('loader-hidden')) {
                startHeartbeat();
                finishLoad();
            }
        });
        
        window.addEventListener('load', finishLoad);
    })();
    </script>
    
    <!-- =====================================================================================
         PRIMARY GLOBAL NAVIGATION HEADER (`<header>` — SWAPPED BY `elara-spa.js` ON NAVIGATION)
         ===================================================================================== -->
    <header>
      <nav class="navbar navbar-expand-md sticky-top border-bottom bg-body" aria-label="Primary Navigation">
        <div class="container">
            
            <!-- Brand Link & Optional Dual Light/Dark Logo Images -->
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo htmlspecialchars($pageConfig['navbarBrandLink'] ?? $navbarBrandLink ?? '/'); ?>">
                <?php 
                $logoLight = $pageConfig['navbarBrandLogo'] ?? $settings['navbarBrandLogo'] ?? $navbarBrandLogo ?? '';
                $logoDark  = $pageConfig['navbarBrandLogoDark'] ?? '';
                ?>
                
                <?php if (!empty($logoLight) && !empty($logoDark)): ?>
                    <img src="<?php echo htmlspecialchars($logoLight); ?>" 
                        alt="<?php echo htmlspecialchars($pageConfig['navbarBrandAlt'] ?? 'Logo'); ?>" 
                        height="30" width="30"
                        class="theme-img-light align-text-top <?php echo htmlspecialchars($pageConfig['navbarBrandClass'] ?? ''); ?>">
                    
                    <img src="<?php echo htmlspecialchars($logoDark); ?>" 
                        alt="<?php echo htmlspecialchars($pageConfig['navbarBrandAlt'] ?? 'Logo Dark'); ?>" 
                        height="30" width="30"
                        class="theme-img-dark align-text-top <?php echo htmlspecialchars($pageConfig['navbarBrandClass'] ?? ''); ?>">
                <?php elseif (!empty($logoLight)): ?>
                    <img src="<?php echo htmlspecialchars($logoLight); ?>" 
                        alt="<?php echo htmlspecialchars($pageConfig['navbarBrandAlt'] ?? 'Logo'); ?>" 
                        height="30" width="30"
                        class="align-text-top <?php echo htmlspecialchars($pageConfig['navbarBrandClass'] ?? ''); ?>">
                <?php else: ?>
                    <?php // Default rocket icon shown out-of-the-box when no custom image logo is set in `settings.json` ?>
                    <i class="fa-solid fa-rocket text-primary" aria-hidden="true"></i>
                <?php endif; ?>
                
                <span class="fw-bold text-uppercase brand-font">
                    <?php
                    // `strip_tags(..., '<span>')` strips any dangerous HTML tags while allowing benign `<span>` color accents in brand text.
                    echo strip_tags($pageConfig['navbarBrandText'] ?? $settings['siteName'] ?? 'Stardust Engine', '<span>');
                    ?>
                </span>
            </a>
                    
          <!-- Mobile Hamburger Toggle Button: Collapses/expands `#navbarCollapse` on screens narrower than `md` (768px) -->
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
             <div class="hamburger-icon" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>
          </button>
          
          <!-- Collapsible Navigation Menu Slot: Dynamically includes `header-default.php` (or a route's custom `headerMenu`) -->
          <div class="collapse navbar-collapse" id="navbarCollapse">
            <?php 
                if (isset($currentHeaderMenu) && file_exists($currentHeaderMenu)) {
                    include $currentHeaderMenu;
                } else {
                    $defaultHeader = ROOT_PATH . '/includes/components/headers/header-default.php';
                    if (file_exists($defaultHeader)) { include $defaultHeader; }
                }
            ?>
          </div>
        </div>
      </nav>
    </header>
