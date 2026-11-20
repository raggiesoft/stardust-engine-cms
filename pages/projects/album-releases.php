<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - ALBUM RELEASE DEMO VIEW (`pages/projects/album-releases.php`)
 * ============================================================================
 * 
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file, and how does Component Composition work in PHP?
 *   Mapped to `/project/album-releases` in `data/routes/routes.json`, this page is
 *   remarkably short (~85 lines) even though it renders a complete streaming store
 *   selector, Schema.org `MusicAlbum` JSON-LD, interactive tracklist, Markdown lyrics
 *   viewer, and persistent audio player integration!
 *
 *   HOW? Because of **Component Composition**:
 *     1. We set `$storeProps = [...]` and `include` `includes/components/store-button.php`.
 *     2. We set `$album_path_web = '/assets/json/sample-album'` and `include`
 *        `includes/components/_tracklist-downloader.php`.
 *   To create 20 different album pages on your own site, each page only needs to change
 *   `$storeProps` and `$album_path_web`—zero duplicated tracklist or player code!
 *
 * TRY THIS LIVE IN YOUR BROWSER:
 *   Click **Play** on Track 1 ("Orbital Handshake"), then click any link in the left
 *   sidebar (`Project Overview`, `About`, `Decoupled View Mapping`). Watch the entire
 *   page swap instantaneously via `elara-spa.js` while the music in `#global-player-zone`
 *   never drops a single beat!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: CONFIGURE PROPS FOR `store-button.php`
// ----------------------------------------------------------------------------
// Notice `'apparel' => ''` is intentionally blank: `store-button.php` checks `!empty($url)`
// and automatically hides empty links while rendering `'vinyl'` and `'cd'`!
$storeProps = [
    'type'    => 'album',
    'size'    => 'medium',
    'spotify' => 'sample-spotify-id',
    'apple'   => 'sample-apple-id',
    'amazon'  => 'sample-amazon-id',
    'youtube' => 'sample-youtube-id',
    'vinyl'   => 'https://example.com/store/vinyl-edition',
    'cd'      => 'https://example.com/store/cd-edition',
    'apparel' => '' // Leave blank to hide the apparel link
];

// ----------------------------------------------------------------------------
// STEP 2: POINT `_tracklist-downloader.php` TO OUR BUNDLED SAMPLE ALBUM FOLDER
// ----------------------------------------------------------------------------
// `/assets/json/sample-album` ships right inside the repository with `album.json`, `tracks.json`,
// `album-art.svg`, and 3 `.md` lyric sheets in `lyrics/` so everything works offline out-of-the-box!
$album_path_web = '/assets/json/sample-album';
?>

<div class="container py-4">
    
    <!-- Semantic Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="/project" class="text-decoration-none">Project</a></li>
        <li class="breadcrumb-item active" aria-current="page">Neon Horizon (Audio Demo)</li>
      </ol>
    </nav>

    <div class="row mb-5 align-items-center">
        <!-- Left Column (4/12 on tablets+): Square 1:1 Album Cover Art (`aspect-ratio: 1/1; object-fit: cover;`) -->
        <div class="col-md-4 mb-4 mb-md-0">
            <img src="<?php echo htmlspecialchars($album_path_web); ?>/album-art.svg" 
                 alt="Neon Horizon Sample Album Cover" 
                 class="img-fluid rounded-3 shadow-lg w-100 border border-secondary-subtle"
                 style="aspect-ratio: 1/1; object-fit: cover;">
        </div>
        
        <!-- Right Column (8/12 on tablets+): Album Title, Instructions, & Reusable Store Button Component -->
        <div class="col-md-8 px-md-4">
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1 mb-2 font-monospace">
                PERSISTENT SPA AUDIO MODULE DEMO
            </span>
            <h1 class="display-5 fw-bold text-body-emphasis mb-1">Neon Horizon</h1>
            <h2 class="h4 text-body-secondary mb-3">Horizon Synth Collective</h2>
            
            <p class="lead text-body-secondary mb-4">
                Click <strong>Play</strong> on any track below to launch the floating Sticky Audio Player, then click any link in the sidebar or header—notice how audio playback continues without interruption as the Elara SPA router swaps the page!
            </p>

            <!-- Reusable Component #1: Streaming & Physical Merch Split Dropdown (`$storeProps` passed via shared PHP scope) -->
            <div class="mb-3">
                <?php include ROOT_PATH . '/includes/components/store-button.php'; ?>
            </div>
        </div>
    </div>

    <!-- Reusable Component #2: Interactive Tracklist, JSON-LD Injector, & `stardust-player.js` Playlist Dispatcher -->
    <div class="row">
        <div class="col-12">
            <?php include ROOT_PATH . '/includes/components/_tracklist-downloader.php'; ?>
        </div>
    </div>

</div>
