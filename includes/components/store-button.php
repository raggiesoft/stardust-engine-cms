<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - DSP STREAMING & MERCH BUTTON (`includes/components/store-button.php`)
 * ============================================================================
 *
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   A reusable "Props-Driven PHP Component" (very similar to passing `props` into a
 *   React or Vue component!). Before including this file, a parent page (such as
 *   `pages/projects/album-releases.php`) defines a `$storeProps` associative array:
 *     `$storeProps = ['type' => 'album', 'spotify' => '...', 'vinyl' => '...'];`
 *     `include ROOT_PATH . '/includes/components/store-button.php';`
 *
 * What UI does it output?
 *   1. A Bootstrap **Split Dropdown Button** ("Listen on Spotify | v") that links to
 *      Spotify, Apple Music, Amazon Music, or YouTube Music—switching its URL format
 *      automatically depending on whether `$storeProps['type']` is `'album'` or `'artist'`.
 *   2. An optional **"Buy Physical"** dropdown button that appears ONLY when at least
 *      one physical merchandise link (`vinyl`, `cd`, or `apparel`) is non-empty!
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// STEP 1: READ COMPONENT PROPS WITH SAFE FALLBACK DEFAULTS (`??`)
// ----------------------------------------------------------------------------
$type = $storeProps['type'] ?? 'album'; 
$size = $storeProps['size'] ?? 'medium';

// 1. Streaming Service Catalog IDs (any empty `''` service will be automatically hidden from the dropdown!)
$ids = [
    'spotify' => $storeProps['spotify'] ?? '',
    'apple'   => $storeProps['apple'] ?? '',
    'amazon'  => $storeProps['amazon'] ?? '',
    'youtube' => $storeProps['youtube'] ?? ''
];

// 2. Physical Merchandise Storefront URLs (e.g., Vinyl LP, CD, or Apparel)
$physical = [
    'vinyl'   => $storeProps['vinyl'] ?? '',
    'cd'      => $storeProps['cd'] ?? '',
    'apparel' => $storeProps['apparel'] ?? ''
];

// Visual styling dictionary mapping each streaming platform to its Bootstrap color token & Font Awesome brand icon
$platforms = [
    'spotify' => ['color' => 'success', 'icon' => 'fa-brands fa-spotify', 'text' => 'Spotify'],
    'apple'   => ['color' => 'danger',  'icon' => 'fa-brands fa-apple',   'text' => 'Apple Music'],
    'amazon'  => ['color' => 'info',    'icon' => 'fa-brands fa-amazon',  'text' => 'Amazon Music'],
    'youtube' => ['color' => 'danger',  'icon' => 'fa-brands fa-youtube', 'text' => 'YouTube']
];

// Visual styling dictionary for physical edition links
$merchConfig = [
    'vinyl'   => ['color' => 'warning', 'icon' => 'fa-solid fa-record-vinyl', 'text' => '12" Vinyl LP'],
    'cd'      => ['color' => 'secondary', 'icon' => 'fa-solid fa-compact-disc', 'text' => 'CD / Box Set'],
    'apparel' => ['color' => 'primary', 'icon' => 'fa-solid fa-shirt', 'text' => 'Apparel & Gear']
];

// ----------------------------------------------------------------------------
// STEP 2: BUILD PLATFORM URLS DYNAMICALLY (`artist` VS. `album` ENDPOINTS)
// ----------------------------------------------------------------------------
// PHP DOUBLE-QUOTED STRING INTERPOLATION:
// In PHP, single-quoted strings (`'hello $name'`) print `$name` literally, whereas
// double-quoted strings (`"https://open.spotify.com/album/{$ids['spotify']}"`) evaluate
// variables inside `{...}`—just like JavaScript backtick template literals (`` `${...}` ``)!
$urls = [
    'spotify' => $type === 'artist' ? "https://open.spotify.com/artist/{$ids['spotify']}" : "https://open.spotify.com/album/{$ids['spotify']}",
    'apple'   => $type === 'artist' ? "https://music.apple.com/us/artist/{$ids['apple']}" : "https://music.apple.com/us/album/{$ids['apple']}",
    'amazon'  => $type === 'artist' ? "https://music.amazon.com/artists/{$ids['amazon']}" : "https://music.amazon.com/albums/{$ids['amazon']}",
    'youtube' => $type === 'artist' ? "https://music.youtube.com/channel/{$ids['youtube']}" : "https://music.youtube.com/playlist?list={$ids['youtube']}"
];

// Map human-readable size prop (`'large'`, `'small'`, `'medium'`) to Bootstrap's `.btn-lg` / `.btn-sm` classes
$btnSize = ($size === 'large') ? 'btn-lg' : (($size === 'small') ? 'btn-sm' : '');

// Initial server-rendered default service
$default = 'spotify'; 

// Boolean check: returns `true` if AT LEAST ONE physical merch URL (`||` = OR) was supplied!
$hasMerch = !empty($physical['vinyl']) || !empty($physical['cd']) || !empty($physical['apparel']);
?>

<div class="d-flex flex-wrap gap-2">
    
    <?php // PART 1: Split Streaming Button Group (Left half opens default store; Right caret opens platform picker dropdown) ?>
    <div class="btn-group dynamic-store-group shadow-sm" role="group">
        <a href="<?php echo $urls[$default]; ?>" 
           class="btn btn-<?php echo $platforms[$default]['color']; ?> <?php echo $btnSize; ?> main-store-btn fw-bold px-4"
           data-default-text="<?php echo $type === 'artist' ? 'Artist on' : 'Listen on'; ?>" target="_blank">
            <i class="main-store-icon <?php echo $platforms[$default]['icon']; ?> me-2"></i>
            <span class="main-store-text"><?php echo $type === 'artist' ? 'Artist on ' : 'Listen on '; echo $platforms[$default]['text']; ?></span>
        </a>
        
        <button type="button" class="btn btn-<?php echo $platforms[$default]['color']; ?> <?php echo $btnSize; ?> dropdown-toggle dropdown-toggle-split toggle-store-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Set Default Music App">
            <span class="visually-hidden">Choose Default Music Store</span>
        </button>
        
        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-secondary pb-1">
            <li>
                <div class="px-3 py-2 bg-body-tertiary border-bottom border-secondary-subtle mb-2">
                    <span class="d-block fw-bold text-primary mb-1"><i class="fa-solid fa-memory me-1"></i> Set Global Default</span>
                    <span class="d-block small text-muted lh-sm" style="font-size: 0.8em;">Select your preferred app. We will remember it for all future albums.</span>
                </div>
            </li>
            <?php // Loop through `$platforms`, rendering an `<li>` ONLY for platforms whose ID in `$ids[$key]` is non-empty! ?>
            <?php foreach ($platforms as $key => $data): ?>
                <?php if (!empty($ids[$key])): ?>
                    <li>
                        <a class="dropdown-item store-selector-link py-2" 
                           href="<?php echo $urls[$key]; ?>" 
                           target="_blank"
                           data-platform="<?php echo $key; ?>"
                           data-color="btn-<?php echo $data['color']; ?>"
                           data-icon="<?php echo $data['icon']; ?>"
                           data-name="<?php echo $data['text']; ?>"
                           data-url="<?php echo $urls[$key]; ?>">
                            <i class="<?php echo $data['icon']; ?> me-2 text-<?php echo $data['color']; ?>"></i> <?php echo $data['text']; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php // PART 2: Conditional Physical Merch Dropdown (Completely omitted from DOM if `$hasMerch` is false!) ?>
    <?php if ($hasMerch): ?>
    <div class="btn-group shadow-sm" role="group">
        <button type="button" class="btn btn-outline-warning <?php echo $btnSize; ?> dropdown-toggle fw-bold px-4" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa-solid fa-cart-shopping me-2"></i>Buy Physical
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-warning pb-1">
            <li>
                <div class="px-3 py-2 bg-body-tertiary border-bottom border-warning-subtle mb-2">
                    <span class="d-block fw-bold text-warning-emphasis mb-1"><i class="fa-solid fa-box-open me-1"></i> Official Merchandise</span>
                    <span class="d-block small text-muted lh-sm" style="font-size: 0.8em;">Orders fulfilled via our on-demand partners.</span>
                </div>
            </li>
            <?php // Notice in `album-releases.php`, `'vinyl'` and `'cd'` have URLs while `'apparel' => ''` is blank—so Vinyl and CD render, and Apparel hides automatically! ?>
            <?php foreach ($physical as $key => $url): ?>
                <?php if (!empty($url)): ?>
                    <li>
                        <a class="dropdown-item py-2 fw-bold" href="<?php echo htmlspecialchars($url); ?>" target="_blank">
                            <i class="<?php echo $merchConfig[$key]['icon']; ?> me-2 text-<?php echo $merchConfig[$key]['color']; ?>"></i> <?php echo $merchConfig[$key]['text']; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

</div>
