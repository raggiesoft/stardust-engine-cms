<?php
/**
 * ============================================================================
 * STARDUST ENGINE CMS - PERSISTENT STICKY PLAYER UI (`stardust-player/sticky-player.php`)
 * ============================================================================
 * 
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
 * What is this file?
 *   Included once inside `#global-player-zone` by `stardust-player/init.php`, this
 *   file renders the HTML markup for TWO persistent UI elements:
 *     1. `#sticky-audio-player`: The floating frosted-glass audio control bar in the
 *        bottom corner of the viewport (hidden with Bootstrap's `.d-none` class until
 *        the user clicks "Play" on any track!).
 *     2. `#lyricsModal`: A Bootstrap 5.3.8 modal dialog box where `stardust-player.js`
 *        loads and formats `.md` song lyrics when the user clicks a "Lyrics" button.
 *
 * Why doesn't `<audio id="main-audio-element">` have the `controls` attribute?
 *   If you write `<audio controls>`, Chrome, Safari, and Firefox each draw a totally
 *   different built-in gray bar that ignores your Dark Mode theme and custom buttons!
 *   Leaving `controls` off makes `<audio>` an invisible background audio decoder that
 *   we control 100% via JavaScript (`audio.play()`, `audio.pause()`, `audio.src = ...`)
 *   using our own accessible, theme-aware Bootstrap buttons!
 * ============================================================================
 */
?>

<!-- ==========================================================================
     PART 1: FLOATING STICKY AUDIO PLAYER CARD (`#sticky-audio-player`)
     ==========================================================================
     Key Attributes Explained:
     - `role="region" aria-label="Persistent Audio Player"`: Creates a named landmark
       so screen-reader users can jump straight to the audio controls at any time.
     - `d-none`: Bootstrap utility (`display: none !important`) hiding the bar until a track loads.
     - `pointer-events: auto`: Re-enables mouse/touch clicks on this card inside the
       click-through `#global-player-zone` wrapper (`init.php`).
     - `backdrop-filter: blur(10px)`: Frosted-glass blur over page content scrolling behind the player! -->
<div id="sticky-audio-player" role="region" aria-label="Persistent Audio Player" class="card shadow-lg border-primary border-opacity-50 d-none m-2 m-md-4 rounded-4 overflow-hidden" style="max-width: 600px; pointer-events: auto; background: rgba(var(--bs-body-bg-rgb), 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);">
    <div class="row g-0 align-items-center">
        
        <!-- Left Column (3/12 on phones, 2/12 on tablets+): Square Album Cover Thumbnail -->
        <div class="col-3 col-sm-2 position-relative">
            <img id="player-album-art" 
                 src="/assets/json/sample-album/album-art.svg" 
                 class="img-fluid h-100 object-fit-cover" 
                 alt="Current Track Album Art" 
                 style="min-height: 80px;">
        </div>

        <!-- Middle Column (7/12 on phones, 8/12 on tablets+): Track Metadata + HTML5 `<audio>` + Transport Buttons -->
        <div class="col-7 col-sm-8 px-3 py-2">
            
            <!-- Track Title & Artist Readout -->
            <?php // `aria-live="polite"` tells screen readers: whenever JS updates `#player-track-title` to a new song, read the new song title aloud as soon as the current sentence finishes! ?>
            <div class="d-flex justify-content-between align-items-center mb-1">
                <div class="text-truncate w-100 me-2" aria-live="polite">
                    <strong id="player-track-title" class="d-block text-truncate small mb-0 text-body-emphasis">Ready to Play</strong>
                    <span id="player-track-artist" class="small text-body-secondary text-truncate d-block" style="font-size: 0.75rem;">Standby</span>
                </div>
            </div>

            <!-- THE CORE HTML5 `<audio>` ENGINE ELEMENT (Invisible; driven by `stardust-player.js`) -->
            <audio id="main-audio-element" preload="auto"></audio>

            <!-- Transport & Mode Controls Row -->
            <div class="d-flex align-items-center justify-content-between w-100 mt-2">
                
                <!-- Primary Transport Controls: Previous Track, Play/Pause Toggle, Next Track -->
                <?php // Notice every icon-only `<button>` has an explicit `aria-label="..."`! Without `aria-label`, a blind screen-reader user tabbing onto an icon button would just hear "button" with no clue what it does! ?>
                <div class="d-flex align-items-center gap-1">
                    <button id="player-prev" type="button" class="btn btn-sm btn-link text-body-secondary p-1" aria-label="Previous Track">
                        <i class="fa-solid fa-backward-step" aria-hidden="true"></i>
                    </button>
                    <?php // Inline ternary toggle: checks `.paused` boolean on `#main-audio-element` and calls `.play()` or `.pause()`! Meanwhile `stardust-player.js` listens to `'play'`/`'pause'` events to swap `fa-play` <-> `fa-pause`. ?>
                    <button id="player-play-toggle" type="button" class="btn btn-sm btn-primary rounded-circle shadow-sm" onclick="document.getElementById('main-audio-element').paused ? document.getElementById('main-audio-element').play() : document.getElementById('main-audio-element').pause()" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;" aria-label="Play or Pause">
                        <i class="fa-solid fa-play fa-sm" id="player-play-icon" aria-hidden="true"></i>
                    </button>
                    <button id="player-next" type="button" class="btn btn-sm btn-link text-body-secondary p-1" aria-label="Next Track">
                        <i class="fa-solid fa-forward-step" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Secondary Mode & Utility Controls: Repeat Cycle (`none` -> `all` -> `one` -> `album`), Shuffle, & Lyrics Modal Trigger -->
                <div class="d-flex align-items-center gap-1">
                    <button id="player-repeat" type="button" class="btn btn-sm btn-outline-secondary p-1 border-0" aria-label="Toggle Repeat Mode" title="Toggle Repeat Mode">
                        <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                    </button>
                    <button id="player-shuffle" type="button" class="btn btn-sm btn-outline-secondary p-1 border-0" aria-label="Toggle Shuffle Mode" title="Toggle Shuffle Mode">
                        <i class="fa-solid fa-shuffle" aria-hidden="true"></i>
                    </button>
                    <button id="player-lyrics" type="button" class="btn btn-sm btn-outline-info p-1 border-0 ms-1" data-title="" data-url="" aria-label="View Track Lyrics" title="View Track Lyrics">
                        <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

        </div>

        <!-- Right Column (2/12): Dismiss / Stop Player Button (`#btn-close-player`) -->
        <div class="col-2 col-sm-2 text-end pe-3">
            <button id="btn-close-player" type="button" class="btn-close" aria-label="Close Audio Player"></button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     PART 2: MARKDOWN LYRICS VIEWER MODAL (`#lyricsModal`)
     ==========================================================================
     Populated on demand by `window.openLyrics(title, url)` inside `stardust-player.js`.
     - `aria-labelledby="lyricsModalTitle"` links the modal dialog's accessible name to its `<h2>` heading.
     - `modal-dialog-scrollable` keeps the header pinned at the top while long song lyrics scroll smoothly inside `.modal-body`. -->
<div class="modal fade" id="lyricsModal" tabindex="-1" aria-labelledby="lyricsModalTitle" aria-hidden="true" style="pointer-events: auto;" <?php echo !empty($isDarkTheme) ? 'data-bs-theme="dark"' : ''; ?>>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content shadow">
      <!-- Modal Header -->
      <div class="modal-header border-bottom bg-body-tertiary">
        <h2 class="modal-title h5 font-monospace fw-bold text-uppercase mb-0" id="lyricsModalTitle">
            <i class="fa-solid fa-file-lines me-2 text-primary" aria-hidden="true"></i>Track Lyrics
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close Lyrics Modal"></button>
      </div>
      <!-- Modal Body (Formatted HTML lyrics injected dynamically by `stardust-player.js`) -->
      <div class="modal-body p-0">
        <div id="lyricsContent" class="p-4 bg-body font-monospace" style="font-size: 1.05rem; line-height: 1.75;">
        </div>
      </div>
    </div>
  </div>
</div>
