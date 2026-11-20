<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - ALBUM TRACKLIST & JSON-LD ENGINE (`_tracklist-downloader.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file? (And why does its filename start with an underscore `_`?)
 *   In web development, prefixing a template file with `_` (a "partial" convention)
 *   signals that it is a reusable building block meant to be `include`d inside a parent
 *   page (like `pages/projects/album-releases.php`), never visited as a standalone URL!
 *
 * How does data flow through this component?
 *   1. Input from Parent Page: Expects `$album_path_web` (for example, `'/assets/json/sample-album'`)
 *      to be defined right before `include ROOT_PATH . '/includes/components/_tracklist-downloader.php';`.
 *   2. Hybrid Local-First / CDN-Fallback File Loading:
 *      Checks if `tracks.json` and `album.json` exist locally on disk (`ROOT_PATH . $album_path_web`)
 *      so developers who clone the repo get a 100% working album demo immediately—and if not found
 *      locally, fetches them over HTTP from `$cdnBaseUrl`!
 *   3. Server-Side HTML + JSON-LD Rendering:
 *      - Injects `album.json` straight into `<script type="application/ld+json">` so Google knows
 *        the album's release date, artist, and Schema.org `MusicAlbum` metadata.
 *      - Loops over every track in `tracks.json` (grouping multi-disc albums and multi-part suites)
 *        and prints accessible `.track-row` items with **Play** and **Lyrics** buttons.
 *   4. Client-Side Playlist Handoff:
 *      At the very bottom, `json_encode($js_playlist)` passes the track array from PHP on the
 *      server into a browser `CustomEvent('stardust:playlist-update')` received by `stardust-player.js`!
 * ============================================================================
 */

// Feature flags for optional digital download vault integration
$vault_active = false; 
$vault_under_construction = true;

// ----------------------------------------------------------------------------
// STEP 1: RESOLVE `tracks.json` & `album.json` (LOCAL DISK FIRST -> REMOTE CDN FALLBACK)
// ----------------------------------------------------------------------------
$local_album_dir = defined('ROOT_PATH') ? ROOT_PATH . $album_path_web : '';
$cdn_root = !empty($cdnBaseUrl) ? rtrim($cdnBaseUrl, '/') : '';
$base_web_path = $cdn_root . $album_path_web;

if ($local_album_dir && file_exists($local_album_dir . '/tracks.json') && file_exists($local_album_dir . '/album.json')) {
    // Fast local disk read (`0ms` network latency—used by `/assets/json/sample-album` out of the box!)
    $tracks_json_content = file_get_contents($local_album_dir . '/tracks.json');
    $album_json_content = file_get_contents($local_album_dir . '/album.json');
    $base_web_path = $album_path_web;
} else {
    // Production CDN HTTP fallback (`@` suppresses raw PHP connection warnings so we can render a clean Bootstrap alert below if offline)
    $tracks_json_url = $base_web_path . '/tracks.json?v=' . time();
    $album_json_url = $base_web_path . '/album.json?v=' . time();
    $tracks_json_content = @file_get_contents($tracks_json_url);
    $album_json_content = @file_get_contents($album_json_url);
}

// Graceful error UI: if neither disk nor CDN had the JSON files, render a friendly warning box and `return` early from this partial!
if ($tracks_json_content === false || $album_json_content === false) {
    echo '<div class="alert alert-warning border-warning"><i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i><strong>Tracklist Notice:</strong> Tracklist metadata (<code>tracks.json</code> / <code>album.json</code>) was not found at <code>' . htmlspecialchars($album_path_web) . '</code>.</div>';
    return;
}

// Parse both JSON strings into PHP associative arrays (`true` = associative array `['key' => 'val']`).
$tracks_data = json_decode($tracks_json_content, true);
$album_data = json_decode($album_json_content, true);
$raw_tracks = $tracks_data['tracks'] ?? [];

// ----------------------------------------------------------------------------
// STEP 2: URL-SAFE SLUG HELPERS (GUARDED WITH `function_exists`)
// ----------------------------------------------------------------------------
// WHY `if (!function_exists(...))`?
// If an artist page ever includes `_tracklist-downloader.php` TWICE on the same page (e.g., showing
// two EPs back-to-back), re-declaring the same PHP function name without `function_exists()` would
// throw a fatal "Cannot redeclare function" error!
if (!function_exists('get_web_safe_title')) {
    function get_web_safe_title($title) {
        $title = strtolower($title);
        $title = preg_replace('/[^\w\s-]/', '', $title); // Strip punctuation
        $title = preg_replace('/[\s_]+/', '-', $title);  // Turn spaces/underscores into hyphens
        return preg_replace('/-+/', '-', $title);        // Collapse multiple hyphens into one
    }
}

if (!function_exists('get_archive_name')) {
    function get_archive_name($album_name, $year) {
        $safe_name = get_web_safe_title($album_name);
        return $year . '-' . $safe_name;
    }
}

// ----------------------------------------------------------------------------
// STEP 3: EXTRACT SCHEMA.ORG ALBUM METADATA & HUMAN-READABLE LABELS
// ----------------------------------------------------------------------------
// `substr($narrative_date, 0, 4)` slices the first 4 characters (`"2026"`) out of `"2026-01-01"`.
$narrative_date = !empty($album_data['temporalCoverage']) ? $album_data['temporalCoverage'] : '1989-01-01';
$real_release_date = !empty($album_data['datePublished']) ? $album_data['datePublished'] : 'TBA';

$narrative_year = substr($narrative_date, 0, 4);
$album_name = $album_data['name'] ?? 'Sample Album';
$archive_base_name = get_archive_name($album_name, $narrative_year);

// In Schema.org JSON-LD, types often look like `"https://schema.org/AlbumRelease"`.
// `basename()` strips the URL prefix down to `"AlbumRelease"`, which we map to `"Full Length"`!
$raw_release_type = isset($album_data['albumReleaseType']) ? basename($album_data['albumReleaseType']) : 'AlbumRelease';
$raw_production_type = isset($album_data['albumProductionType']) ? basename($album_data['albumProductionType']) : 'StudioAlbum';
$album_upc = !empty($album_data['gtin12']) ? $album_data['gtin12'] : (!empty($album_data['identifier']) ? $album_data['identifier'] : null);

$release_map = [
    'EPRelease' => 'EP',
    'SingleRelease' => 'Single',
    'BroadcastRelease' => 'Broadcast',
    'AlbumRelease' => 'Full Length'
];

$production_map = [
    'LiveAlbum' => 'Live Album',
    'CompilationAlbum' => 'Compilation',
    'SoundtrackAlbum' => 'Soundtrack',
    'MixtapeAlbum' => 'Mixtape',
    'RemixAlbum' => 'Remix Album',
    'StudioAlbum' => 'Studio Album'
];

$friendly_release = $release_map[$raw_release_type] ?? 'Full Length';
$friendly_production = $production_map[$raw_production_type] ?? 'Studio Album';

// ----------------------------------------------------------------------------
// STEP 4: OPTIONAL ARTIST CATALOG LOOKUP (`albums.json`) FOR DSP STREAMING IDS
// ----------------------------------------------------------------------------
$stream_spotify_id = '';
$stream_apple_id   = '';
$stream_amazon_id  = '';
$stream_youtube_id = '';
$store_standard_url = '';
$store_audiophile_url = '';
$dsp_exempt = false;
$dsp_notice = '';

$artist_path_web = dirname($album_path_web);
$local_master_json = defined('ROOT_PATH') ? ROOT_PATH . $artist_path_web . '/albums.json' : '';
if ($local_master_json && file_exists($local_master_json)) {
    $albums_master_content = file_get_contents($local_master_json);
} elseif (!empty($cdn_root)) {
    $albums_master_content = @file_get_contents($cdn_root . $artist_path_web . '/albums.json?v=' . time());
} else {
    $albums_master_content = false;
}

if ($albums_master_content !== false) {
    $master_data = json_decode($albums_master_content, true);
    $current_slug = basename($album_path_web);
    
    if (is_array($master_data)) {
        foreach ($master_data as $era) {
            if (!empty($era['albums'])) {
                foreach ($era['albums'] as $master_album) {
                    $check_slug = $master_album['folder'] ?? basename($master_album['url'] ?? '');
                    if ($check_slug === $current_slug || ($master_album['title'] ?? '') === $album_name) {
                        $stream_spotify_id = $master_album['spotifyId'] ?? '';
                        $stream_apple_id   = $master_album['appleId'] ?? '';
                        $stream_amazon_id  = $master_album['amazonId'] ?? '';
                        $stream_youtube_id = $master_album['youtubeId'] ?? '';
                        $store_standard_url = $master_album['storeStandardUrl'] ?? '';
                        $store_audiophile_url = $master_album['storeAudiophileUrl'] ?? '';
                        $dsp_exempt = $master_album['dspExempt'] ?? false;
                        $dsp_notice = $master_album['dspNotice'] ?? 'This release is intentionally withheld from commercial streaming platforms.';
                        // PHP TIP: `break 2;` exits BOTH nested `foreach` loops (`$era['albums']` AND `$master_data`) as soon as we find our match!
                        break 2;
                    }
                }
            }
        }
    }
}

// Resolve cover artwork path (supports lightweight vector `.svg` in local demos or `.jpg` on CDN)
if ($local_album_dir && file_exists($local_album_dir . '/album-art.svg')) {
    $album_art_url = $base_web_path . '/album-art.svg';
} else {
    $album_art_url = $base_web_path . '/album-art.jpg';
}

// Accumulator array that we will serialize into JavaScript (`window.STARDUST_PLAYLIST`) at the bottom!
$js_playlist = []; 
?>
<?php // Embed the Schema.org `MusicAlbum` JSON-LD payload directly for search engine rich results ?>
<script type="application/ld+json">
    <?php echo $album_json_content; ?>
</script>

<!-- ==========================================================================
     STEP 5: RENDER ALBUM METADATA SUMMARY CARD
     ========================================================================== -->
<div class="card bg-body-tertiary border-secondary-subtle mb-4 shadow-sm">
    <div class="card-body p-3 p-md-4">
        
        <div class="row g-2 align-items-center border-bottom border-secondary-subtle pb-3 mb-3">
            <div class="col-12 col-md-6">
                <div class="text-body fs-6 mb-2">
                    <i class="fa-solid fa-timeline me-2 text-primary" aria-hidden="true"></i> <strong>Recording Era:</strong> <span class="badge bg-primary-subtle text-primary-emphasis ms-1"><?php echo htmlspecialchars($narrative_year); ?></span>
                </div>
                <div class="text-body fs-6">
                    <i class="fa-solid fa-record-vinyl me-2 text-warning" aria-hidden="true"></i> <strong>Format:</strong> <span class="badge bg-warning-subtle text-warning-emphasis ms-1"><?php echo htmlspecialchars($friendly_production); ?></span>
                </div>
            </div>
            
            <div class="col-12 col-md-6 text-md-end">
                <div class="text-body fs-6 mb-2">
                    <i class="fa-solid fa-calendar-check me-2 text-success" aria-hidden="true"></i> <strong>Release Date:</strong> <span class="badge bg-success-subtle text-success-emphasis ms-1"><?php echo htmlspecialchars($real_release_date); ?></span>
                </div>
                <div class="text-body fs-6">
                    <i class="fa-solid fa-music me-2 text-info" aria-hidden="true"></i> <strong>Length:</strong> <span class="badge bg-info-subtle text-info-emphasis ms-1 me-2"><?php echo htmlspecialchars($friendly_release); ?></span>
                    <?php if ($album_upc): ?>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis" title="Universal Product Code">UPC: <?php echo htmlspecialchars($album_upc); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($album_data['description'])): ?>
        <div class="mt-2 mb-2 px-3 py-2 border-start border-3 border-primary bg-body rounded-end">
            <p class="mb-0 fst-italic text-body-secondary small">
                <?php echo htmlspecialchars($album_data['description']); ?>
            </p>
        </div>
        <?php endif; ?>

        <div class="d-flex align-items-start mt-3">
            <i class="fa-solid fa-circle-info text-primary mt-1 me-3 fs-5" aria-hidden="true"></i>
            <p class="small text-body-secondary mb-0 lh-sm">
                <strong>MODULE ARCHITECTURE NOTE:</strong> This component reads Schema.org-compliant <code>album.json</code> and <code>tracks.json</code> files directly from disk or an edge CDN, injects JSON-LD structured data into the document head, and dispatches the playlist state to the persistent <code>stardust-player.js</code> audio engine.
            </p>
        </div>
    </div>
</div>

<h2 class="h4 fw-bold text-uppercase text-body-secondary mb-3">
    <i class="fa-solid fa-list-ul me-2 text-primary" aria-hidden="true"></i>Tracklist &amp; Markdown Lyrics
</h2>

<!-- ==========================================================================
     STEP 6: LOOP THROUGH `$raw_tracks` TO BUILD TRACK ROWS & `$js_playlist`
     ========================================================================== -->
<div class="tracklist-wrapper mb-5">
    <?php 
    // State trackers so multi-disc box sets (`Disc 1`, `Disc 2`) and multi-track musical suites
    // automatically insert section headers whenever `$disc` or `$suite_name` changes!
    $current_disc = null;
    $current_suite = null;
    $is_list_open = false;

    foreach ($raw_tracks as $index => $track): 
        $disc = $track['disc'] ?? 1;
        $disc_name = $track['discName'] ?? '';
        $suite_name = $track['suiteName'] ?? '';
        $isrc_code = $track['isrc'] ?? '';

        // --- A. Multi-Disc Boundary Header ---
        if ($disc !== $current_disc) {
            if ($is_list_open) {
                echo '</div>';
            }
            $current_disc = $disc;
            $current_suite = null;
            
            $display_disc_name = !empty($disc_name) ? " — <span class='text-body-secondary fs-6'>" . htmlspecialchars($disc_name) . "</span>" : "";
            
            echo '<div class="mt-4 mb-3 pb-2 border-bottom border-secondary-subtle">';
            echo '<h3 class="h5 text-body-emphasis fw-bold mb-0"><i class="fa-solid fa-compact-disc me-2 text-primary" aria-hidden="true"></i>Disc ' . (int)$disc . $display_disc_name . '</h3>';
            echo '</div>';
            
            echo '<div class="list-group list-group-flush bg-transparent">';
            $is_list_open = true;
        }

        // --- B. Optional Multi-Part Suite Sub-Header ---
        if (!empty($suite_name) && $suite_name !== $current_suite) {
            $current_suite = $suite_name;
            echo '<div class="list-group-item bg-body-tertiary border-start border-3 border-primary py-2 mt-2 mb-1">';
            echo '<h4 class="h6 text-uppercase text-body-secondary mb-0 fw-bold"><i class="fa-solid fa-layer-group me-2 text-primary" aria-hidden="true"></i>' . htmlspecialchars($suite_name) . '</h4>';
            echo '</div>';
        } elseif (empty($suite_name) && $current_suite !== null) {
            $current_suite = null;
        }

        // --- C. Compute Web Paths for Audio Playback & `.md` Lyrics ---
        $base_name = $track['fileName'];
        $lyrics_url = $base_web_path . '/lyrics/' . $base_name . '.md';
        $dl_web_mp3 = $base_web_path . '/web-mp3/' . $base_name . '.mp3';

        if ($vault_active) {
            $player_src = $dl_web_mp3;
            $gateway_base = "/api/download.php?album=" . urlencode($archive_base_name) . "&track=" . urlencode($base_name);
            $dl_mp3 = $gateway_base . "&format=mp3";
            $dl_ogg = $gateway_base . "&format=ogg";
            $dl_wav = $gateway_base . "&format=wav";
        } else {
            $player_src = $dl_web_mp3;
            $dl_mp3 = $base_web_path . '/vault/mp3/' . $base_name . '.mp3';
            $dl_ogg = $base_web_path . '/vault/ogg/' . $base_name . '.ogg';
            $dl_wav = $base_web_path . '/vault/wav/' . $base_name . '.wav'; 
        }

        $legacy_tier = $track['legacyTier'] ?? null;
        $lore_note = $track['loreNote'] ?? '';
        $duration = $track['duration'] ?? '';
        $artist_name = $album_data['byArtist']['name'] ?? 'Sample Artist';
        
        // Push this track's metadata into `$js_playlist` (matching the exact object shape expected by `stardust-player.js`!)
        $js_playlist[] = [
            'title' => $track['title'],
            'artist' => $artist_name,
            'album' => $album_name,
            'src' => $player_src,
            'artwork' => $album_art_url,
            'lyrics' => $lyrics_url,
            'legacyTier' => $legacy_tier,
            'loreNote' => $lore_note,
            'duration' => $duration,
            'isrc' => $isrc_code
        ];

        $indent_class = !empty($current_suite) ? "ms-3 border-start-0 ps-3" : "";
        ?>
        
        <?php // Individual Track Row: `id="track-row-0"` lets `stardust-player.js` highlight the currently playing song! ?>
        <div class="list-group-item bg-transparent border-secondary-subtle py-3 track-row <?php echo $indent_class; ?>" id="track-row-<?php echo (int)$index; ?>" data-isrc="<?php echo htmlspecialchars($isrc_code); ?>">
            <div class="row align-items-center">
                <div class="col-md-7 mb-2 mb-md-0">
                    <div class="d-flex align-items-center flex-wrap">
                        <span class="text-body-secondary fw-bold me-3" style="width: 28px;"><?php echo (int)$track['track']; ?>.</span>
                        <div>
                            <strong class="text-body-emphasis fs-5 d-inline-block me-2"><?php echo htmlspecialchars($track['title']); ?></strong>
                            
                            <?php if (!empty($duration)): ?>
                                <span class="text-body-secondary small fw-medium me-2" title="Track Length">
                                    <i class="fa-regular fa-clock me-1" aria-hidden="true"></i><?php echo htmlspecialchars($duration); ?>
                                </span>
                            <?php endif; ?>

                            <?php 
                            // Optional Lore / Catalog Tier Badge (`Chart Smash`, `Fan Anthem`, `Deep Cut`)
                            // Notice `tabindex="0"` + `aria-label="..."`: makes tooltip lore notes accessible to keyboard & screen-reader users too!
                            if ($legacy_tier): 
                                $badge_class = 'bg-secondary-subtle text-secondary-emphasis'; 
                                if ($legacy_tier === 'Chart Smash') $badge_class = 'bg-success-subtle text-success-emphasis';
                                if ($legacy_tier === 'Fan Anthem') $badge_class = 'bg-warning-subtle text-warning-emphasis';
                                if ($legacy_tier === 'Deep Cut') $badge_class = 'bg-info-subtle text-info-emphasis';
                                if ($legacy_tier === 'The Dud' || $legacy_tier === 'Studio Filler') $badge_class = 'bg-danger-subtle text-danger-emphasis';
                                
                                $safe_lore_attr = htmlspecialchars($lore_note, ENT_QUOTES);
                                $wcag_attrs = $lore_note 
                                    ? 'title="' . $safe_lore_attr . '" aria-label="Tier: ' . htmlspecialchars($legacy_tier) . '. Note: ' . $safe_lore_attr . '" tabindex="0"'
                                    : 'aria-label="Tier: ' . htmlspecialchars($legacy_tier) . '" tabindex="0"';
                            ?>
                                <span class="badge <?php echo $badge_class; ?> align-text-bottom" style="font-size: 0.65em; letter-spacing: 0.5px; cursor: help;" <?php echo $wcag_attrs; ?>>
                                    <span aria-hidden="true"><?php echo strtoupper(htmlspecialchars($legacy_tier)); ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php // Action Buttons: `.btn-play-index` and `.btn-view-lyrics` are caught by delegated click listeners in `stardust-player.js`! ?>
                <div class="col-md-5 text-md-end mt-2 mt-md-0">
                    <div class="btn-group" role="group" aria-label="Controls for <?php echo htmlspecialchars($track['title']); ?>">
                        <button type="button" class="btn btn-sm btn-primary btn-play-index px-3" data-index="<?php echo (int)$index; ?>">
                            <i class="fa-solid fa-play me-1" aria-hidden="true"></i>Play
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-view-lyrics px-3" data-title="<?php echo htmlspecialchars($track['title']); ?>" data-url="<?php echo htmlspecialchars($lyrics_url); ?>">
                            <i class="fa-solid fa-book-open me-1" aria-hidden="true"></i>Lyrics
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <?php if ($is_list_open) echo '</div>'; ?>
</div>

<?php
// ============================================================================
// STEP 7: SERVER-TO-CLIENT PLAYLIST BRIDGE (`stardust:playlist-update`)
// ============================================================================
// Look at how PHP and JavaScript shake hands right here:
//   1. PHP runs `json_encode($js_playlist, JSON_UNESCAPED_SLASHES)` on the server, outputting
//      a valid JavaScript array literal (`[{ "title": "Orbital Handshake", ... }]`).
//   2. On initial load, this `<script>` runs naturally; on an SPA soft transition, `elara-spa.js`
//      Phase 3 clones and executes this `<script>` automatically!
//   3. Dispatching `CustomEvent('stardust:playlist-update')` hands `newPlaylist` straight to
//      the persistent `stardust-player.js` engine!
?>
<script>
    (function() {
        const newPlaylist = <?php echo json_encode($js_playlist, JSON_UNESCAPED_SLASHES); ?>;
        window.STARDUST_PLAYLIST = newPlaylist;
        const event = new CustomEvent('stardust:playlist-update', { detail: { playlist: newPlaylist } });
        document.dispatchEvent(event);
    })();
</script>
