<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - DECOUPLED VIEW MAPPING DEMO (`pages/projects/literally-any-name.php`)
 * ============================================================================
 * 
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * Why is this file humorously named `literally-any-name.php` while its URL is `/project/secret-page`?
 *   In beginner PHP tutorials without a router, URLs are glued 1-to-1 to filenames:
 *   if your boss asks you to rename a URL from `/pricing-v2` to `/plans`, you have to
 *   rename physical `.php` files and risk breaking `include` paths everywhere!
 *
 *   In Stardust Engine CMS, `data/routes/routes.json` acts like a switchboard:
 *     `"/project/secret-page": { "view": "pages/projects/literally-any-name", ... }`
 *   When a browser asks for `/project/secret-page`, `[RENAME_THIS_ROUTER].php` looks up
 *   that key in `$masterRoutes`, appends `.php` to `"view"` (NOTE: never write `.php` inside
 *   `"view"` in `routes.json`, or the router would look for `.php.php`!), and renders THIS file!
 *   You can redesign public marketing URLs anytime in `routes.json` without renaming a single PHP file.
 * ============================================================================
 */
?>

<div class="container py-4">
    
    <!-- Semantic Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="/project" class="text-decoration-none">Project</a></li>
        <li class="breadcrumb-item active" aria-current="page">Decoupled Route Mapping</li>
      </ol>
    </nav>

    <!-- Page Heading -->
    <div class="row mb-5">
        <div class="col-12">
            <h1 class="display-5 fw-bold text-body-emphasis mb-3">Decoupled Route Architecture</h1>
            <p class="lead text-body-secondary">
                You are currently viewing a physical file named <code>pages/projects/literally-any-name.php</code>, while your browser URL remains clean and semantic at <code>/project/secret-page</code>.
            </p>
        </div>
    </div>

    <!-- Two-Column Side-by-Side Comparison: Public URL vs. Internal View Path -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100 border-secondary-subtle shadow-sm bg-body-tertiary">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">
                        <i class="fa-solid fa-link text-primary me-2" aria-hidden="true"></i>The Public URL
                    </h2>
                    <p>
                        In a traditional flat-file CMS, visiting <code>/project/secret-page</code> requires a folder named <code>project</code> containing a file named <code>secret-page.php</code>. 
                    </p>
                    <p class="mb-0">
                        The Stardust Engine front-controller completely decouples public URLs from physical filesystem paths.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 border-secondary-subtle shadow-sm bg-body-tertiary">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">
                        <i class="fa-solid fa-file-code text-success me-2" aria-hidden="true"></i>The JSON Route Map
                    </h2>
                    <p>
                        Because the engine resolves routes via <code>data/routes/*.json</code>, you can organize your internal PHP view fragments however best suits your engineering workflow.
                    </p>
                    <p class="mb-0">
                        Simply map the public route key to any relative view path inside your JSON route file.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Reference Code Block (`<pre><code>` preserves exact JSON indentation & line breaks) -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card shadow-sm border-secondary-subtle">
                <div class="card-header bg-body-tertiary fw-bold font-monospace">
                    <i class="fa-solid fa-code me-2 text-primary" aria-hidden="true"></i>data/routes/routes.json
                </div>
                <div class="card-body p-0">
<pre class="m-0 p-4 font-monospace bg-dark text-light overflow-auto" style="border-bottom-left-radius: var(--bs-card-inner-border-radius); border-bottom-right-radius: var(--bs-card-inner-border-radius);">
<code>"/project/secret-page": {
  "view": "pages/projects/literally-any-name",
  "title": "Decoupled Architecture | Stardust Engine CMS",
  "ogDescription": "Demonstrating how public URLs detach cleanly from physical file names."
}</code>
</pre>
                </div>
            </div>
        </div>
    </div>

</div>
