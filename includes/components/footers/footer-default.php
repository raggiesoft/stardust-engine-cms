<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - DEFAULT VISUAL FOOTER (`includes/components/footers/footer-default.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   Included inside `<div id="visual-footer-container">` by `includes/footer.php`
 *   whenever no custom route-level `"footer"` override is set in `data/routes/*.json`.
 *   Renders a responsive 3-column sitemap & brand summary band right above the global
 *   copyright/legal bar.
 *
 * SEMANTIC HTML5 & ACCESSIBILITY NOTE:
 *   Notice the outer tag on Line 28 is a `<div>`, NOT `<footer>`! Why?
 *   Because `includes/footer.php` ALREADY opened `<footer id="elara-master-footer">`.
 *   Nesting a `<footer>` inside another `<footer>` violates HTML5 landmark rules and
 *   causes screen readers to announce redundant "contentinfo" regions!
 * ============================================================================
 */
?>
<div class="bg-body-tertiary border-top py-5">
    <div class="container">
        <?php // Bootstrap 12-column grid (`row gy-4` adds vertical gutter spacing when columns stack vertically on phones) ?>
        <div class="row gy-4">
            
            <!-- Column 1 (4/12 width on large desktops, 6/12 on tablets): Brand Identity & Tagline -->
            <div class="col-lg-4 col-md-6">
                <a href="/" class="d-flex align-items-center mb-3 link-body-emphasis text-decoration-none">
                    <i class="fa-solid fa-rocket me-2 fs-4 text-primary" aria-hidden="true"></i>
                    <span class="fs-5 fw-bold text-uppercase brand-font">Stardust Engine</span>
                </a>
                <p class="text-body-secondary small mb-3">
                    A blazing-fast, zero-database flat-file CMS powered by the Elara Vanilla JS SPA Router and PHP 8.5.
                </p>
                <div class="small text-body-secondary">
                    <i class="fa-solid fa-microchip me-1 text-primary" aria-hidden="true"></i> Built for speed, accessibility, and independence.
                </div>
            </div>

            <!-- Column 2: Quick Sitemap Links to All Included Sample Routes (handled smoothly by `elara-spa.js`) -->
            <div class="col-lg-4 col-md-6">
                <?php // Heading hierarchy note: uses `<h2>` styled visually like `<h6>` (`.h6`) so document heading levels never skip from `<h1>` straight to `<h6>`! ?>
                <h2 class="h6 fw-bold text-uppercase mb-3">Included Demo Routes</h2>
                <ul class="nav flex-column small gap-2">
                    <li class="nav-item"><a href="/project" class="nav-link p-0 text-body-secondary">Project Overview (DRY Inheritance)</a></li>
                    <li class="nav-item"><a href="/project/about" class="nav-link p-0 text-body-secondary">About Page (Layout Override)</a></li>
                    <li class="nav-item"><a href="/project/album-releases" class="nav-link p-0 text-body-secondary">Audio Player &amp; Tracklist Showcase</a></li>
                    <li class="nav-item"><a href="/project/radio" class="nav-link p-0 text-body-secondary">Radio Stream &amp; Markdown Parser</a></li>
                    <li class="nav-item"><a href="/project/dynamic-directory" class="nav-link p-0 text-body-secondary">Dynamic Directory Auto-Indexer</a></li>
                </ul>
            </div>

            <!-- Column 3: Configuration Pointers & External GitHub Link -->
            <div class="col-lg-4 col-md-12 text-lg-end">
                <h2 class="h6 fw-bold text-uppercase mb-3">Developer Resources</h2>
                <p class="small text-body-secondary mb-3">
                    Explore the route schema in <code>/data/routes/routes.json</code> or customize global settings in <code>/data/settings.json</code>.
                </p>
                <div class="d-flex justify-content-lg-end gap-2">
                    <a href="https://github.com/raggiesoft/stardust-engine-cms" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary rounded-pill px-3" aria-label="View Stardust Engine CMS on GitHub">
                        <i class="fa-brands fa-github me-1" aria-hidden="true"></i>GitHub Repository
                    </a>
                </div>
            </div>
            
        </div>
    </div>
</div>
