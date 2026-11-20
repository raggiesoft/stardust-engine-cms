<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - DEFAULT NAVBAR MENU (`includes/components/headers/header-default.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   While `includes/header.php` builds the outer `<head>` and `<nav class="navbar">`
 *   frame, THIS component renders the actual `<ul>` list of clickable navigation links
 *   ("Home", "Examples & Demos" dropdown, "GitHub", and the Light/Dark "Theme" button)
 *   injected inside `<div id="navbarCollapse">`.
 *
 * Why separate `header-default.php` from `includes/header.php`?
 *   Because a large website might host multiple distinct sections or sub-brands! Any
 *   route or `"common"` block in `data/routes/*.json` can specify `"headerMenu": "header-docs"`
 *   to swap in a completely different navigation menu without duplicating `<head>` SEO logic.
 *
 * How do active highlights stay updated during SPA navigation?
 *   Every time you click a link, `elara-spa.js` fetches the freshly rendered HTML from PHP
 *   (where `$request_uri` now matches the new URL!) and swaps the `<header>` element—so
 *   both the visual `.active.fw-bold` highlight AND the screen-reader `aria-current="page"`
 *   attribute automatically track whichever page you are viewing!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: INSPECT THE CURRENT URL TO COMPUTE ACTIVE LINK STATES
// ----------------------------------------------------------------------------
// Parse the clean URL path (without `?query=params`) and strip trailing slashes on subpaths.
$request_uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (strlen($request_uri) > 1) {
    $request_uri = rtrim($request_uri, '/');
}

// Boolean flags used in ternary expressions (`$isHome ? 'active fw-bold' : ''`) inside the HTML below:
// - `$isHome` is `true` on `/` (or `/home`).
// - `str_starts_with($request_uri, '/project')` (introduced in PHP 8.0, just like JS `.startsWith()`)
//   highlights the parent "Examples & Demos" dropdown whenever ANY `/project/*` demo route is open!
$isHome = ($request_uri === '/' || $request_uri === '/home');
$isProject = str_starts_with($request_uri, '/project');
?>

<?php // `ms-auto` ("margin-start: auto" in Flexbox) pushes the entire navigation list neatly to the right side of the navbar! ?>
<ul class="navbar-nav ms-auto mb-2 mb-md-0 align-items-md-center gap-md-1">
  
  <!-- 1. Primary Home Link (`aria-current="page"` tells screen readers "this link is the page you are currently on") -->
  <li class="nav-item">
    <a class="nav-link <?php echo $isHome ? 'active fw-bold' : ''; ?>" <?php echo $isHome ? 'aria-current="page"' : ''; ?> href="/">
        <i class="fa-solid fa-house me-1 text-primary" aria-hidden="true"></i>Home
    </a>
  </li>

  <!-- 2. Bootstrap 5 Dropdown Menu Showcasing All Included Architecture & Audio Demos -->
  <?php // Notice `data-bs-toggle="dropdown"` on the `<a>` below: `elara-spa.js` Guard Clause 1 detects `data-bs-toggle` and lets Bootstrap open the menu instead of navigating! ?>
  <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle <?php echo $isProject ? 'active fw-bold' : ''; ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fa-solid fa-compass me-1 text-primary" aria-hidden="true"></i>Examples &amp; Demos
    </a>
    <ul class="dropdown-menu dropdown-menu-end shadow border-secondary-subtle">
      <li><h6 class="dropdown-header text-uppercase small fw-bold">Routing &amp; Inheritance</h6></li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project' ? 'active' : ''; ?>" href="/project">
            <i class="fa-solid fa-diagram-project fa-fw me-2 text-primary" aria-hidden="true"></i>Project Overview (Common Config)
        </a>
      </li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project/about' ? 'active' : ''; ?>" href="/project/about">
            <i class="fa-solid fa-Sliders fa-fw me-2 text-info" aria-hidden="true"></i>Sub-Directory Override (<code>/about</code>)
        </a>
      </li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project/dynamic-directory' ? 'active' : ''; ?>" href="/project/dynamic-directory">
            <i class="fa-solid fa-folder-tree fa-fw me-2 text-success" aria-hidden="true"></i>Auto-Indexing Directory Scanner
        </a>
      </li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project/secret-page' ? 'active' : ''; ?>" href="/project/secret-page">
            <i class="fa-solid fa-mask fa-fw me-2 text-warning" aria-hidden="true"></i>Decoupled Route Mapping
        </a>
      </li>
      <li><hr class="dropdown-divider"></li>
      <li><h6 class="dropdown-header text-uppercase small fw-bold">Built-In Media Modules</h6></li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project/album-releases' ? 'active' : ''; ?>" href="/project/album-releases">
            <i class="fa-solid fa-compact-disc fa-fw me-2 text-primary" aria-hidden="true"></i>Stardust Audio Player &amp; Tracklist
        </a>
      </li>
      <li>
        <a class="dropdown-item <?php echo $request_uri === '/project/radio' ? 'active' : ''; ?>" href="/project/radio">
            <i class="fa-solid fa-tower-broadcast fa-fw me-2 text-danger" aria-hidden="true"></i>Live Radio &amp; Parsedown Demo
        </a>
      </li>
    </ul>
  </li>

  <!-- 3. External GitHub Source Link (`elara-spa.js` Guard Clause 3 & 4 ignore `target="_blank"` and external origins) -->
  <li class="nav-item">
    <a class="nav-link" href="https://github.com/raggiesoft/stardust-engine-cms" target="_blank" rel="noopener noreferrer">
        <i class="fa-brands fa-github me-1" aria-hidden="true"></i>GitHub
    </a>
  </li>

  <!-- 4. Light / Dark Mode Theme Toggle Button -->
  <?php // Uses the custom `data-stardust-theme-toggle` attribute listened to via global event delegation in `includes/footer.php`! ?>
  <li class="nav-item ms-md-2 mt-2 mt-md-0">
    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-stardust-theme-toggle aria-label="Toggle Light or Dark Color Theme">
        <i class="fa-solid fa-circle-half-stroke me-1" aria-hidden="true"></i>Theme
    </button>
  </li>

</ul>
