/**
 * ============================================================================
 * STARDUST ENGINE CMS - PERSISTENT HTML5 AUDIO ENGINE (`stardust-player.js`)
 * ============================================================================
 * 
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL JAVASCRIPT LEARNERS):
 * What is this file?
 *   This Vanilla JavaScript file is the brain of our site-wide music & podcast player.
 *   Loaded once by `includes/modules/stardust-player/init.php`, it controls the hidden
 *   HTML5 `<audio id="main-audio-element">` tag inside `sticky-player.php` and listens
 *   for tracklist updates as you browse across pages via `elara-spa.js`!
 *
 * How does data flow from PHP pages into this JavaScript player?
 *   1. A PHP page (like `album-releases.php` via `_tracklist-downloader.php`, or `radio.php`)
 *      reads `tracks.json` + `album.json` on the server, outputs a list of `.track-row`
 *      items with `<button class="btn-play-index" data-index="0">`, and dispatches a
 *      `CustomEvent('stardust:playlist-update', { detail: { playlist } })`.
 *   2. This file catches `'stardust:playlist-update'` and stores the array of track objects
 *      in `window.STARDUST_PLAYLIST`.
 *   3. When the user clicks ANY `.btn-play-index` button, our delegated `document.body`
 *      click listener calls `window.loadTrack(index)`.
 *   4. `loadTrack()` tries `fetch(track.src)` to download the `.mp3` audio file. AND if
 *      you just cloned this open-source repo locally without uploading `.mp3` files yet,
 *      `generateDemoWavBlob()` mathematically synthesizes a warm, stereo 5-second synth
 *      chord WAV file right in your browser's RAM so every single Play, Next, Repeat,
 *      Shuffle, and Lock-Screen Media control works live out of the box!
 * ============================================================================
 */

// Wrap the entire module in an IIFE `(function() { ... })();` so internal helper variables
// (`currentIndex`, `dom`, `repeatMode`) stay privately scoped and cannot collide with other scripts.
(function() {
    // Singleton Guard: Ensures this engine initializes at most ONCE per browser tab session,
    // even if a custom template accidentally includes the `<script>` tag twice.
    if (window.__STARDUST_PLAYER_INITIALIZED) return;
    window.__STARDUST_PLAYER_INITIALIZED = true;

    // ------------------------------------------------------------------------
    // 1. MODULE STATE & USER PREFERENCE RESTORATION (`localStorage`)
    // ------------------------------------------------------------------------
    // - `currentIndex`: Array index (`0, 1, 2...`) of the active song in `window.STARDUST_PLAYLIST` (`-1` = nothing loaded yet).
    // - `currentBlobUrl`: Temporary `blob:http://...` memory URL created by `URL.createObjectURL()`, tracked so we can free RAM when switching tracks!
    // - `currentIsrc`: International Standard Recording Code (a globally unique 12-character song ID like `"US-XXX-26-00001"`), used for deduplication!
    let currentIndex = -1;
    let currentBlobUrl = null;
    let currentIsrc = null;
    
    // Four supported repeat states cycled when clicking `#player-repeat`:
    //   `'none'`  -> Stop at the end of the playlist
    //   `'all'`   -> Loop back to Track 0 after the final track
    //   `'one'`   -> Replay the current single track endlessly
    //   `'album'` -> Loop only tracks belonging to the current track's album (awesome on `/project/radio`!)
    const REPEAT_MODES = ['none', 'all', 'one', 'album'];
    let repeatMode = 'none';
    let isShuffle = false;

    // Restore saved Repeat & Shuffle preferences from the browser's persistent `localStorage`.
    try {
        const savedRepeat = localStorage.getItem('stardust_repeat_mode');
        if (REPEAT_MODES.includes(savedRepeat)) repeatMode = savedRepeat;
        const savedShuffle = localStorage.getItem('stardust_shuffle_mode');
        if (savedShuffle === 'true') isShuffle = true;
    } catch (e) {
        console.warn("LocalStorage access denied.");
    }

    // ------------------------------------------------------------------------
    // 2. PERSISTENT DOM ELEMENT CACHE
    // ------------------------------------------------------------------------
    // JAVASCRIPT 101 ARCHITECTURE RULE:
    // Why is it safe to cache `document.getElementById(...)` ONCE here for `#sticky-audio-player`
    // and `#lyricsModal`, whereas we NEVER cache `.track-row` elements?
    // Because `#global-player-zone` lives OUTSIDE `elara-spa.js`'s `swapZones`—these 15 elements
    // are created once and stay alive forever! By contrast, `.track-row` rows live inside
    // `#elara-layout-wrapper` and get replaced on page navigation, so we query `.track-row` fresh!
    const dom = {
        player: document.getElementById('sticky-audio-player'),
        audio: document.getElementById('main-audio-element'),
        playIcon: document.getElementById('player-play-icon'),
        title: document.getElementById('player-track-title'),
        artist: document.getElementById('player-track-artist'),
        art: document.getElementById('player-album-art'),
        btnPrev: document.getElementById('player-prev'),
        btnNext: document.getElementById('player-next'),
        btnRepeat: document.getElementById('player-repeat'),
        btnShuffle: document.getElementById('player-shuffle'),
        btnLyrics: document.getElementById('player-lyrics'),
        btnClose: document.getElementById('btn-close-player'),
        modalElement: document.getElementById('lyricsModal'),
        modalTitle: document.getElementById('lyricsModalTitle'),
        modalContent: document.getElementById('lyricsContent')
    };

    /**
     * ------------------------------------------------------------------------
     * 3. ZERO-DEPENDENCY BINARY WAV AUDIO SYNTHESIZER (`generateDemoWavBlob`)
     * ------------------------------------------------------------------------
     * HOW DIGITAL SOUND WORKS IN JAVASCRIPT (100-LEVEL DEEP DIVE!):
     * Sound is just air pressure vibrating back and forth! A standard uncompressed `.wav`
     * audio file is simply:
     *   - A **44-byte RIFF/WAVE header** at the front describing the sample rate (`22,050`
     *     snapshots per second) and stereo channels (`2`: Left ear + Right ear), followed by
     *   - Raw **16-bit PCM numbers** (`-32,767` to `+32,767`) representing speaker cone positions!
     *
     * Using `ArrayBuffer` (a raw block of bytes in RAM) and `DataView` (which writes 8/16/32-bit
     * binary numbers into that buffer), we compute `Math.sin(2 * Math.PI * frequency * time)` for
     * 5 musical chord notes (`A minor 9`, `F major 7`, or `C major 9`) and return a real `audio/wav`
     * `Blob` that `<audio>` plays just like a studio MP3!
     *
     * @param {number} seedIndex - Track index (`0, 1, 2...`) used to pick distinct musical chords per track!
     * @returns {Blob} Valid `audio/wav` binary file in memory.
     */
    function generateDemoWavBlob(seedIndex) {
        const sampleRate = 22050;                         // 22,050 audio samples per second
        const durationSeconds = 5;                        // 5-second demo track length (quick to test auto-advance!)
        const numSamples = sampleRate * durationSeconds;  // 110,250 time steps
        const numChannels = 2;                            // Stereo (Left + Right)
        const bytesPerSample = 2;                         // 16-bit audio = 2 bytes per channel sample
        const blockAlign = numChannels * bytesPerSample;  // 4 bytes per stereo frame
        const byteRate = sampleRate * blockAlign;         // Bytes streamed per second
        const dataSize = numSamples * blockAlign;         // Total PCM sample payload bytes
        const buffer = new ArrayBuffer(44 + dataSize);    // 44-byte WAV header + PCM audio samples
        const view = new DataView(buffer);

        // Helper to write 4-letter ASCII chunk labels ('RIFF', 'WAVE', 'fmt ', 'data') into binary offsets
        const writeString = (offset, str) => {
            for (let i = 0; i < str.length; i++) {
                view.setUint8(offset + i, str.charCodeAt(i));
            }
        };

        // Write the official 44-byte Microsoft RIFF WAVE file header (`true` = little-endian byte order)
        writeString(0, 'RIFF');
        view.setUint32(4, 36 + dataSize, true);
        writeString(8, 'WAVE');
        writeString(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true); // Format 1 = uncompressed Linear PCM
        view.setUint16(22, numChannels, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, byteRate, true);
        view.setUint16(32, blockAlign, true);
        view.setUint16(34, bytesPerSample * 8, true);
        writeString(36, 'data');
        view.setUint32(40, dataSize, true);

        // Three lush 5-note synthesizer chords in Hertz (cycles per second):
        // Index 0: A minor 9 (A3, C4, E4, G4, B4)
        // Index 1: F major 7 (F3, A3, C4, E4, G4)
        // Index 2: C major 9 (C4, E4, G4, B4, D5)
        const chordSets = [
            [220.00, 261.63, 329.63, 392.00, 493.88],
            [174.61, 220.00, 261.63, 329.63, 392.00],
            [261.63, 329.63, 392.00, 493.88, 587.33]
        ];
        // Modulo `%` wraps any track index (`0, 1, 2, 3, 4...`) safely onto `0, 1, or 2`!
        const freqs = chordSets[Math.abs(seedIndex) % chordSets.length];

        let offset = 44;
        for (let i = 0; i < numSamples; i++) {
            const t = i / sampleRate; // Current timestamp in seconds (`0.000` -> `5.000`)
            // Smooth 0.4s fade-in (`attack`) and 0.8s fade-out (`release`) so the sound never clicks or pops!
            const attack = Math.min(1, t / 0.4);
            const release = Math.min(1, (durationSeconds - t) / 0.8);
            const env = attack * release * 0.18;

            let sampleL = 0;
            let sampleR = 0;
            for (let f = 0; f < freqs.length; f++) {
                // Slightly detuning the right ear (`1.0015x` / `0.9985x`) creates a warm analog stereo chorus effect!
                const detune = (f % 2 === 0 ? 1.0015 : 0.9985);
                sampleL += Math.sin(2 * Math.PI * freqs[f] * t);
                sampleR += Math.sin(2 * Math.PI * freqs[f] * detune * t);
            }
            // Clamp normalized samples strictly to `[-1.0, +1.0]` before scaling to 16-bit integer `[-32767, +32767]`
            const valL = Math.max(-1, Math.min(1, (sampleL / freqs.length) * env));
            const valR = Math.max(-1, Math.min(1, (sampleR / freqs.length) * env));

            view.setInt16(offset, valL * 32767, true);
            view.setInt16(offset + 2, valR * 32767, true);
            offset += 4;
        }

        // Wrap the binary `ArrayBuffer` in a standard Web `Blob` tagged with MIME type `'audio/wav'`.
        return new Blob([buffer], { type: 'audio/wav' });
    }

    /**
     * ------------------------------------------------------------------------
     * 4. ACCESSIBLE TOAST NOTIFICATION HELPER (`showToast`)
     * ------------------------------------------------------------------------
     * Dynamically creates a non-blocking pop-up banner in the bottom-right corner
     * (for example, letting the user know when ISRC deduplication kept their current
     * song playing smoothly without restarting!).
     * Uses `role="status"` and `aria-live="polite"` for WCAG screen-reader compliance.
     */
    function showToast(message) {
        let container = document.getElementById('stardust-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'stardust-toast-container';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1080';
            document.body.appendChild(container);
        }

        const toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center text-bg-primary border-0 shadow show';
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body small">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Close"></button>
            </div>
        `;
        container.appendChild(toastEl);

        const closeBtn = toastEl.querySelector('.btn-close');
        if (closeBtn) closeBtn.onclick = () => toastEl.remove();
        // Automatically remove the toast from the DOM after 4,000ms (4 seconds).
        setTimeout(() => toastEl.remove(), 4000);
    }

    // ========================================================================
    // 5. ENGINE INITIALIZATION & HTML5 `<audio>` EVENT BINDINGS
    // ========================================================================
    function initEngine() {
        // Safety exit if the sticky player HTML was removed from the template.
        if (!dom.player || !dom.audio) return;

        // Ensure screen readers announce the full track title cleanly when it changes.
        dom.title.setAttribute('aria-live', 'polite');
        dom.title.setAttribute('aria-atomic', 'true');

        // HTML5 `<audio>` fires `'play'` whether triggered by our button, keyboard media keys, or lock screen!
        dom.audio.addEventListener('play', () => {
            if (dom.playIcon) {
                dom.playIcon.classList.remove('fa-play');
                dom.playIcon.classList.add('fa-pause');
            }
            updateTracklistUI();
        });

        // HTML5 `<audio>` fires `'pause'` when paused or when a track finishes.
        dom.audio.addEventListener('pause', () => {
            if (dom.playIcon) {
                dom.playIcon.classList.remove('fa-pause');
                dom.playIcon.classList.add('fa-play');
            }
            updateTracklistUI();
        });

        // Bind Previous (`-1`) and Next (`+1`) transport buttons
        dom.btnPrev.onclick = () => { const idx = getNextIndex(-1); if (idx !== -1) window.loadTrack(idx); };
        dom.btnNext.onclick = () => { const idx = getNextIndex(1); if (idx !== -1) window.loadTrack(idx); };
        
        // Cycle Repeat Mode: `'none'` -> `'all'` -> `'one'` -> `'album'` -> back to `'none'` via `%` modulo!
        dom.btnRepeat.onclick = () => {
            const idx = REPEAT_MODES.indexOf(repeatMode);
            repeatMode = REPEAT_MODES[(idx + 1) % REPEAT_MODES.length];
            try { localStorage.setItem('stardust_repeat_mode', repeatMode); } catch (e) {}
            updateControlUI();
        };

        // Toggle Shuffle boolean (`!isShuffle` flips `false` -> `true` or `true` -> `false`)
        dom.btnShuffle.onclick = () => {
            isShuffle = !isShuffle;
            try { localStorage.setItem('stardust_shuffle_mode', isShuffle); } catch (e) {}
            updateControlUI();
        };

        // Open Markdown lyrics modal for the currently playing song
        dom.btnLyrics.onclick = () => {
            const title = dom.btnLyrics.getAttribute('data-title') || 'Track Lyrics';
            const url = dom.btnLyrics.getAttribute('data-url');
            if (url) window.openLyrics(title, url);
        };
        
        // Close Player button: pause audio, re-hide bar with `.d-none`, clear active ISRC, and restore tab title
        dom.btnClose.onclick = () => {
            dom.audio.pause();
            dom.player.classList.add('d-none');
            currentIsrc = null;
            document.title = dom.originalPageTitle || document.title;
            updateTracklistUI();
        };

        // HTML5 `<audio>` `onended` fires automatically when a song reaches its final second:
        // - In `'one'` mode, rewind `currentTime` to `0` and replay immediately.
        // - Otherwise, ask `getNextIndex(1)` for the next track in the queue (or stop if `-1`).
        dom.audio.onended = () => {
            if (repeatMode === 'one') {
                dom.audio.currentTime = 0;
                dom.audio.play();
            } else {
                const idx = getNextIndex(1); 
                if (idx !== -1) window.loadTrack(idx); 
            }
        };
        
        dom.originalPageTitle = document.title;
        updateControlUI();

        // --- GLOBAL EVENT DELEGATION FOR PAGE TRACKLIST BUTTONS ---
        // Because `.btn-play-index` and `.btn-view-lyrics` live inside `#elara-layout-wrapper`
        // (which gets swapped out on every SPA navigation!), delegating once on `document.body`
        // guarantees Play and Lyrics buttons work on EVERY page without re-binding listeners!
        document.body.addEventListener('click', (e) => {
            const playBtn = e.target.closest('.btn-play-index');
            if (playBtn) {
                e.preventDefault();
                e.stopPropagation();
                // `parseInt(..., 10)` converts the string attribute `"0"` into base-10 integer `0`.
                window.loadTrack(parseInt(playBtn.getAttribute('data-index'), 10));
                return;
            }

            const lyricsBtn = e.target.closest('.btn-view-lyrics');
            if (lyricsBtn) {
                e.preventDefault();
                e.stopPropagation();
                window.openLyrics(lyricsBtn.getAttribute('data-title'), lyricsBtn.getAttribute('data-url'));
                return;
            }
        });
    }

    // ------------------------------------------------------------------------
    // 6. PLAYLIST HANDOFF & ELARA SPA LIFECYCLE LISTENERS
    // ------------------------------------------------------------------------
    // Dispatched by `_tracklist-downloader.php` and `pages/projects/radio.php` whenever
    // an album or radio page loads (both on initial load and after `elara-spa.js` script hydration!).
    document.addEventListener('stardust:playlist-update', (e) => {
        if (e.detail && e.detail.playlist) {
            window.STARDUST_PLAYLIST = e.detail.playlist;
            
            // Pre-populate standby artwork/artist only while the player is still closed (`d-none`),
            // never overwriting metadata of a song that is ALREADY playing from a previous page!
            if (dom.player && dom.player.classList.contains('d-none') && window.STARDUST_PLAYLIST.length > 0) {
                const first = window.STARDUST_PLAYLIST[0];
                dom.title.innerText = "Ready to Play";
                dom.artist.innerText = first.album || first.artist || "Standby";
                if (first.artwork) dom.art.src = first.artwork;
            }
            
            updateTracklistUI();
        }
    });

    // Run `initEngine()` immediately if `DOMContentLoaded` already fired, or wait for it if still parsing.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEngine);
    } else {
        initEngine();
    }

    // Whenever `elara-spa.js` finishes swapping to a new page, refresh tracklist row highlights
    // and capture the new page's clean `<title>`!
    document.addEventListener('elara:loaded', () => {
        updateTracklistUI();
        dom.originalPageTitle = document.title;
    });

    // ========================================================================
    // 7. NEXT / PREVIOUS / SHUFFLE / ALBUM-LOOP INDEX CALCULATOR
    // ========================================================================
    function getNextIndex(direction = 1) {
        const playlist = window.STARDUST_PLAYLIST || [];
        if (playlist.length === 0) return -1;

        // Shuffle overrides linear order (unless the user locked onto single-song Repeat One).
        if (isShuffle && repeatMode !== 'one') return getRandomIndex();
        if (repeatMode === 'one') return currentIndex;

        // `'album'` Repeat Mode: Filter the playlist down to indices matching `currentTrack.album`
        // and wrap around purely within that album subset!
        if (repeatMode === 'album' && playlist[currentIndex]) {
            const currentTrack = playlist[currentIndex];
            const albumIndices = playlist.map((t, i) => (t.album === currentTrack.album ? i : -1)).filter(i => i !== -1);
            let internalPos = albumIndices.indexOf(currentIndex) + direction;
            if (internalPos >= albumIndices.length) internalPos = 0;
            if (internalPos < 0) internalPos = albumIndices.length - 1;
            return albumIndices[internalPos];
        }

        // Standard linear step (`+1` for Next, `-1` for Previous)
        let nextIndex = currentIndex + direction;
        if (repeatMode === 'all') {
            // Wrap around from last track -> first track (and first -> last on Previous)
            if (nextIndex >= playlist.length) nextIndex = 0;
            if (nextIndex < 0) nextIndex = playlist.length - 1;
        } else {
            // `'none'` mode: return `-1` when past either end so playback stops cleanly
            if (nextIndex >= playlist.length || nextIndex < 0) nextIndex = -1;
        }
        return nextIndex;
    }

    // Pick a random index `0 .. playlist.length - 1`, avoiding picking the exact same song twice in a row!
    function getRandomIndex() {
        const playlist = window.STARDUST_PLAYLIST || [];
        let newIndex = Math.floor(Math.random() * playlist.length);
        if (newIndex === currentIndex && playlist.length > 1) {
            newIndex = (newIndex + 1) % playlist.length;
        }
        return newIndex;
    }

    // ========================================================================
    // 8. TRACKLIST ROW HIGHLIGHTING & CORE `window.loadTrack(index)` ENGINE
    // ========================================================================
    function updateTracklistUI() {
        // First, clear active highlights and `aria-current` off every `.track-row` on the current page.
        document.querySelectorAll('.track-row').forEach(row => {
            row.style.backgroundColor = '';
            row.removeAttribute('aria-current');
            
            const icon = row.querySelector('.play-indicator');
            if (icon) {
                icon.className = 'play-indicator fa-solid fa-circle-play fs-3 text-secondary opacity-50';
            }
        });

        // Next, check if `#track-row-${currentIndex}` exists on the visible page AND matches the playing song's title.
        const activeRow = document.getElementById('track-row-' + currentIndex);
        const playlist = window.STARDUST_PLAYLIST || [];
        const currentTrack = playlist[currentIndex];
        
        if (activeRow && currentTrack && dom.player && !dom.player.classList.contains('d-none')) {
            const titleElement = activeRow.querySelector('strong');
            const rowTitle = titleElement ? titleElement.innerText : activeRow.innerText;
            
            if (rowTitle.includes(currentTrack.title.trim())) {
                // Tinted brand highlight + `aria-current="true"` for screen readers!
                activeRow.style.backgroundColor = 'rgba(var(--bs-primary-rgb), 0.12)';
                activeRow.setAttribute('aria-current', 'true');

                const icon = activeRow.querySelector('.play-indicator');
                if (icon) {
                    icon.className = dom.audio.paused
                        ? 'play-indicator fa-solid fa-circle-pause fs-3 text-primary'
                        : 'play-indicator fa-solid fa-volume-high fs-3 text-primary';
                }
            }
        }
    }

    /**
     * Loads and plays track `index` from `window.STARDUST_PLAYLIST`.
     * Attached to `window` so inline controls or external modules can invoke `window.loadTrack(0)`.
     */
    window.loadTrack = function(index) {
        const playlist = window.STARDUST_PLAYLIST || [];
        if (index < 0 || index >= playlist.length || !dom.player) return;

        const track = playlist[index];

        // --- SMART ISRC DEDUPLICATION CHECK ---
        // Suppose you started listening to "Orbital Handshake" (`isrc: "US-SDE-26-00001"`) on
        // `/project/album-releases`, navigated to `/project/radio`, and clicked "Orbital Handshake"
        // in the radio queue! Because both share the exact same ISRC code, we keep the song playing
        // seamlessly without restarting from `0:00` (or resume it if paused)!
        if (track.isrc && currentIsrc && track.isrc === currentIsrc && !dom.player.classList.contains('d-none')) {
            currentIndex = index;
            updateTracklistUI();
            
            if (dom.audio.paused) {
                dom.audio.play();
            } else {
                showToast("<strong>Continuous Playback:</strong> You are already listening to this track.");
            }
            return;
        }

        // MEMORY MANAGEMENT: Free the previous `blob:...` object URL from browser RAM before creating a new one!
        if (currentBlobUrl) {
            URL.revokeObjectURL(currentBlobUrl);
            currentBlobUrl = null;
        }

        currentIndex = index;
        currentIsrc = track.isrc || null;

        // Reveal the sticky player bar by removing Bootstrap's `d-none` (`display: none`) class!
        dom.player.classList.remove('d-none');
        
        // Show an immediate loading spinner while fetching or synthesizing audio bytes.
        dom.title.innerHTML = `<span class="spinner-border spinner-border-sm text-primary me-2" role="status" aria-hidden="true"></span>Buffering...`;
        if (dom.artist) dom.artist.textContent = track.artist || track.album || '';
        if (track.artwork) dom.art.src = track.artwork;
        
        // Wire up the sticky player's Lyrics button (hiding it cleanly on instrumental tracks with no `.md` URL).
        dom.btnLyrics.setAttribute('data-title', track.title || 'Lyrics');
        dom.btnLyrics.setAttribute('data-url', track.lyrics || '');
        dom.btnLyrics.style.display = track.lyrics ? '' : 'none';

        updateControlUI();
        updateTracklistUI();

        // Inner helper that attaches any resolved audio `Blob` (real MP3 OR synthesized WAV fallback)
        // to `<audio>`, updates badges & tab title, starts playback, and registers OS MediaSession metadata!
        const playResolvedBlob = (blob, isSynthFallback = false) => {
            // `URL.createObjectURL(blob)` mints a fast local `blob:http://localhost:8000/...` URL pointing directly to RAM.
            currentBlobUrl = URL.createObjectURL(blob);
            dom.audio.src = currentBlobUrl;
            
            // Build accessible track title + optional catalog tier badge (`Chart Smash`, `Fan Anthem`, `Deep Cut`)
            let titleHtml = track.title;
            if (track.legacyTier) {
                let badgeClass = 'bg-secondary-subtle text-secondary-emphasis';
                if (track.legacyTier === 'Chart Smash') badgeClass = 'bg-success-subtle text-success-emphasis';
                if (track.legacyTier === 'Fan Anthem') badgeClass = 'bg-warning-subtle text-warning-emphasis';
                if (track.legacyTier === 'Deep Cut') badgeClass = 'bg-info-subtle text-info-emphasis';
                if (track.legacyTier === 'The Dud' || track.legacyTier === 'Studio Filler') badgeClass = 'bg-danger-subtle text-danger-emphasis';

                const safeLore = track.loreNote ? track.loreNote.replace(/"/g, '&quot;') : '';
                const wcagAttributes = safeLore 
                    ? `title="${safeLore}" aria-label="Tier: ${track.legacyTier}. Note: ${safeLore}" tabindex="0"`
                    : `aria-label="Tier: ${track.legacyTier}" tabindex="0"`;

                titleHtml += ` <span class="badge ${badgeClass} ms-1 align-text-bottom" style="font-size: 0.65em; cursor: help;" ${wcagAttributes}><span aria-hidden="true">${track.legacyTier.toUpperCase()}</span></span>`;
            }
            // When running out-of-the-box without external `.mp3` files, show a clear `DEMO SYNTH` badge!
            if (isSynthFallback) {
                titleHtml += ` <span class="badge bg-primary-subtle text-primary-emphasis ms-1 align-text-bottom" style="font-size: 0.65em;" title="Synthesized Web Audio Demo Tone">DEMO SYNTH</span>`;
            }
            
            dom.title.innerHTML = titleHtml;
            document.title = `▶ ${track.title} | ${dom.originalPageTitle}`;

            // Tell `<audio>` to load the new Blob URL and begin playing!
            // Note: `.play()` returns a Promise because browsers block unmuted autoplay if no user click happened yet.
            dom.audio.load();
            dom.audio.play().catch(e => console.warn("Autoplay blocked:", e));
            updateTracklistUI();
            
            // --- HARDWARE & OS MEDIA KEYS INTEGRATION (`navigator.mediaSession`) ---
            // Populates the Now Playing widget on macOS Control Center, Windows taskbar, iOS/Android
            // lock screens, AirPods/Bluetooth headphones, and MacBook keyboard `<<` `>|` `>>` keys!
            if ('mediaSession' in navigator) {
                navigator.mediaSession.metadata = new MediaMetadata({
                    title: track.title, 
                    artist: track.artist || '', 
                    album: track.album || '',
                    artwork: track.artwork ? [{ src: track.artwork, sizes: '512x512' }] : []
                });
                navigator.mediaSession.setActionHandler('previoustrack', () => window.loadTrack(getNextIndex(-1)));
                navigator.mediaSession.setActionHandler('nexttrack', () => window.loadTrack(getNextIndex(1)));
                navigator.mediaSession.setActionHandler('play', () => dom.audio.play());
                navigator.mediaSession.setActionHandler('pause', () => dom.audio.pause());
            }
        };

        // Fast-path: if `track.src` is empty or prefixed with `'demo:'`, synthesize the stereo chord WAV immediately.
        if (!track.src || track.src.startsWith('demo:')) {
            playResolvedBlob(generateDemoWavBlob(index), true);
            return;
        }

        // Otherwise, attempt to fetch the real `.mp3` file; if missing (404 HTML returned on a fresh clone),
        // seamlessly fall back to `generateDemoWavBlob(index)` so the local developer demo ALWAYS plays sound!
        fetch(track.src)
            .then(res => {
                if (!res.ok) throw new Error(res.status);
                const contentType = res.headers.get('content-type') || '';
                if (contentType.includes('text/html')) throw new Error('HTML fallback returned instead of audio');
                return res.blob();
            })
            .then(blob => playResolvedBlob(blob, false))
            .catch(() => {
                // Graceful local developer fallback: synthesize audio blob so demo always plays!
                playResolvedBlob(generateDemoWavBlob(index), true);
            });
    };

    // Sync Repeat/Shuffle button visual states, icons, disabled Prev/Next bounds, and `aria-pressed` accessibility attributes!
    function updateControlUI() {
        if (!dom.btnRepeat || !dom.btnShuffle) return;
        const rIcon = dom.btnRepeat.querySelector('i');
        dom.btnRepeat.style.opacity = (repeatMode === 'none' ? '0.5' : '1');
        dom.btnRepeat.style.color = (repeatMode === 'none' ? '' : 'var(--bs-primary)');
        
        // `aria-pressed="true"` / `"false"` tells screen readers whether a toggle button is currently active!
        dom.btnRepeat.setAttribute('aria-pressed', String(repeatMode !== 'none'));
        dom.btnShuffle.setAttribute('aria-pressed', String(isShuffle));

        if (rIcon) {
            if (repeatMode === 'one') rIcon.className = 'fa-solid fa-1';
            else if (repeatMode === 'album') rIcon.className = 'fa-solid fa-compact-disc';
            else rIcon.className = 'fa-solid fa-repeat';
        }
        
        dom.btnShuffle.style.opacity = (isShuffle ? '1' : '0.5');
        dom.btnShuffle.style.color = (isShuffle ? 'var(--bs-primary)' : '');
        
        const playlistLen = (window.STARDUST_PLAYLIST || []).length;
        dom.btnPrev.disabled = (repeatMode !== 'all' && repeatMode !== 'album' && !isShuffle && currentIndex <= 0);
        dom.btnNext.disabled = (repeatMode !== 'all' && repeatMode !== 'album' && !isShuffle && currentIndex >= (playlistLen - 1));
    }

    /**
     * ========================================================================
     * 9. DYNAMIC MARKDOWN LYRICS FETCHER & PARSER (`window.openLyrics`)
     * ========================================================================
     * Fetches a plain-text `.md` file (like `/assets/json/sample-album/lyrics/01-orbital-handshake.md`),
     * sanitizes raw `<` and `>` characters to prevent XSS injection, formats section headers
     * (`[VERSE 1]`, `**CREDITS:**`), bold, italic, and inline code via Regular Expressions,
     * and displays the result inside Bootstrap 5's `#lyricsModal`!
     */
    window.openLyrics = function(title, url) {
        if (!dom.modalElement) return;

        dom.modalTitle.innerHTML = `<i class="fa-solid fa-file-lines me-2 text-primary" aria-hidden="true"></i>${title || 'Lyrics'}`;
        dom.modalContent.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
                <p class="mt-3 font-monospace small text-body-secondary mb-0">Loading Markdown lyrics...</p>
            </div>`;
        
        // Open the Bootstrap 5.3.8 Modal instance (trapping keyboard focus inside the modal automatically for a11y!)
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(dom.modalElement).show();
        } else {
            dom.modalElement.classList.add('show');
            dom.modalElement.style.display = 'block';
        }

        if (!url) {
            dom.modalContent.innerHTML = `<div class="alert alert-secondary m-3">No lyrics file configured for this track.</div>`;
            return;
        }

        // Append `?v=<timestamp>` so editing a `.md` file locally reflects immediately on next click without stale cache!
        const sep = url.includes('?') ? '&' : '?';
        fetch(url + sep + "v=" + Date.now())
            .then(response => {
                if (!response.ok) throw new Error("Lyrics file not found.");
                return response.text();
            })
            .then(text => {
                // Step 1 (Security): Escape `<` and `>` FIRST so raw HTML tags inside a `.md` file can never execute scripts!
                let safeText = text.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                // Step 2: Split the lyrics sheet on blank lines (`\n\s*\n`) into individual stanza / verse blocks.
                let blocks = safeText.split(/\n\s*\n/);

                let htmlOutput = blocks.map(block => {
                    let lines = block.trim().split(/\n/);
                    if (lines.length === 0) return '';

                    let headerHtml = '';
                    let contentLines = lines;
                    let firstLine = lines[0].trim();

                    // Detect metadata headings like `**SONGWRITING CREDITS:**` -> `<h3>`
                    if (firstLine.match(/^\*\*[A-Z0-9 _-]+:\*\*$/)) {
                        let cleanHeader = firstLine.replace(/\*\*/g, '');
                        headerHtml = `<h3 class="h6 fw-bold text-primary border-bottom pb-2 mb-3">${cleanHeader}</h3>`;
                        contentLines = lines.slice(1);
                    // Detect bracketed song structure tags like `[Verse 1]` or `(Chorus)` -> `<h4>`
                    } else if (firstLine.match(/^[\(\[].*?[\)\]]$/)) {
                        headerHtml = `<h4 class="h6 fw-bold text-uppercase text-info mt-3 mb-2">${firstLine}</h4>`;
                        contentLines = lines.slice(1);
                    }

                    // Convert inline Markdown (`**bold**`, `*italic*`, `` `code` ``) into styled HTML spans
                    let processedBody = contentLines.map(line => {
                        let parsedLine = line;
                        parsedLine = parsedLine.replace(/(\*\*|__)(.*?)\1/g, '<strong class="text-body-emphasis fw-bold">$2</strong>');
                        parsedLine = parsedLine.replace(/(\*|_)(.*?)\1/g, '<em class="fst-italic">$2</em>');
                        parsedLine = parsedLine.replace(/`(.*?)`/g, '<code class="px-1 rounded bg-body-tertiary">$1</code>');
                        return parsedLine;
                    });

                    if (contentLines.length === 0) return `<div class="mb-3">${headerHtml}</div>`;

                    return `
                        <div class="lyrics-block mb-4">
                            ${headerHtml}
                            <div class="lh-lg">${processedBody.join('<br>')}</div>
                        </div>`;
                }).join('');

                dom.modalContent.innerHTML = `<div class="p-2">${htmlOutput}</div>`;
            })
            .catch(() => {
                dom.modalContent.innerHTML = `<div class="alert alert-warning m-3">Unable to retrieve Markdown lyrics file from <code>${url}</code>.</div>`;
            });
    };

})();
