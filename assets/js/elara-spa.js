/**
 * =========================================================================================
 * STARDUST ENGINE CMS - ELARA VANILLA JS SPA ROUTER (`assets/js/elara-spa.js`)
 * =========================================================================================
 * PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL JAVASCRIPT LEARNERS):
 * What is a "Single Page Application" (SPA) Router, and why did we write our own in Vanilla JS?
 *   Normally on the web, clicking `<a href="/project/radio">` causes a "Hard Reload":
 *     1. The browser throws away the ENTIRE current page (destroying any playing `<audio>`!).
 *     2. The screen flashes blank white while re-downloading CSS, fonts, and JavaScript.
 *     3. Your music stops dead in the middle of a song!
 *
 *   Big frameworks like React or Next.js solve this by shipping megabytes of JavaScript.
 *   `elara-spa.js` achieves the exact same instantaneous "Soft Navigation" in ~300 lines of
 *   pure, zero-dependency Vanilla JavaScript!
 *
 * How does a click flow through this file from start to finish?
 *   1. Loaded once via `<script src="/assets/js/elara-spa.js" defer></script>` in `includes/header.php`.
 *   2. Uses **Event Delegation** on `document.body` to listen for clicks on ANY `<a href="...">` link.
 *   3. Checks 5 safety rules (ignoring dropdown buttons, `mailto:`, `target="_blank"`, external sites,
 *      and same-page `#anchor` jumps). If the link is a normal internal page link, it calls
 *      `e.preventDefault()` to cancel the browser's hard reload!
 *   4. Calls `fetch(url)` (using `async` / `await`) to download the next page's HTML in the background
 *      from our PHP router (`[RENAME_THIS_ROUTER].php`).
 *   5. Uses the browser's built-in `DOMParser` to turn that raw HTML string into an in-memory
 *      `Document` tree (`doc`) without touching the visible screen yet.
 *   6. Syncs `<head>` stylesheets and theme attributes (`data-bs-theme`), then surgically replaces
 *      ONLY three zones on screen:
 *        - `'header'` (so the active nav link highlight updates)
 *        - `'#elara-layout-wrapper'` (the sidebar + `<main id="main-content">`)
 *        - `'#elara-master-footer'` (the visual footer)
 *      Notice what is NOT in `swapZones`: **`#global-player-zone`**! Because the audio player sits
 *      outside those three zones, your song never drops a single millisecond of audio across clicks!
 *   7. Updates the browser URL bar via `history.pushState()`, listens for Back/Forward button presses
 *      via `window.addEventListener('popstate', ...)`, and moves keyboard/screen-reader focus to
 *      `#main-content` so blind and keyboard-only users know the new page has arrived!
 * =========================================================================================
 */

// -----------------------------------------------------------------------------------------
// STEP 0: TAKE MANUAL CONTROL OF BROWSER SCROLL RESTORATION
// -----------------------------------------------------------------------------------------
// By default, browsers try to remember how far down you scrolled and jump back there automatically
// during history navigation—which causes ugly vertical "bouncing" if it fires BEFORE our new
// page's HTML has been swapped in! Checking `'scrollRestoration' in history` safely verifies the
// browser supports this property, then sets it to `'manual'` so Elara controls scroll position cleanly.
if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

// `DOMContentLoaded` fires as soon as the initial HTML document is parsed and `document.body` exists
// (without waiting for slow external images to finish downloading).
document.addEventListener('DOMContentLoaded', () => {
    // -------------------------------------------------------------------------------------
    // STEP 1: INTERCEPT INTERNAL LINK CLICKS VIA EVENT DELEGATION
    // -------------------------------------------------------------------------------------
    // JAVASCRIPT 101 CONCEPT — WHY ATTACH ONE LISTENER TO `document.body` INSTEAD OF `querySelectorAll('a')`?
    // If we attached `.addEventListener('click', ...)` to every `<a>` tag on initial load, all the
    // NEW `<a>` tags swapped into `#elara-layout-wrapper` on Page 2 wouldn't have listeners attached!
    // In the DOM, click events "bubble up" from the clicked element (`<span>` or `<i>` icon inside `<a>`)
    // up through its parents all the way to `document.body`. Listening once on `document.body` catches
    // clicks on every link that exists today AND every link injected in the future!
    document.body.addEventListener('click', async (e) => {
        // `e.target` is the exact element clicked (which might be an `<i>` icon or `<h3>` inside `<a>`).
        // `.closest('a')` walks UP the ancestor chain to find the enclosing `<a>` tag (or `null` if
        // the user clicked plain text/buttons). If `null`, `return` immediately and do nothing.
        const link = e.target.closest('a');
        if (!link) return;

        // Read the raw `href` attribute string exactly as written in HTML (e.g., `"/project"` or `"#"`).
        const href = link.getAttribute('href');

        // --- GUARD CLAUSE 1: Ignore Bootstrap Interactive UI Triggers ---
        // Dropdown toggles (`Examples & Demos` in `header-default.php`) use `<a href="#" data-bs-toggle="dropdown">`.
        // Bootstrap's own JS opens the menu; we just stop `#` from jumping to the top of the page.
        if (link.hasAttribute('data-bs-toggle') || link.hasAttribute('data-bs-dismiss')) {
            if (href && href.startsWith('#')) e.preventDefault();
            return; 
        }
        
        // --- GUARD CLAUSE 2: Ignore Non-HTTP Protocols & Empty Hash Links ---
        // Links like `mailto:hello@...`, `tel:...`, or `javascript:location.reload()` (on 502/503 error pages)
        // must be handled natively by the browser or operating system—not fetched as web pages!
        if (!href || href === '#' || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            if (href === '#') e.preventDefault();
            return;
        }

        // --- GUARD CLAUSE 3: Respect "Open in New Tab" & Modifier Keys ---
        // If a link has `target="_blank"` OR the user held Ctrl (Windows/Linux), Cmd (`metaKey` on Mac),
        // or Shift while clicking to open a new tab/window, let the browser open that tab normally!
        if (link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;

        // Parse both the clicked link and the current page into standard `URL` objects.
        // `new URL(link.href, window.location.href)` automatically turns relative URLs like `"?id=alpha"`
        // or `"/project"` into full structured objects with `.origin`, `.pathname`, and `.hash` properties!
        const targetUrl = new URL(link.href, window.location.href);
        const currentUrl = new URL(window.location.href);

        // --- GUARD CLAUSE 4: Ignore External Websites (Cross-Origin Links) ---
        // `.origin` is scheme + domain + port (e.g., `"http://localhost:8000"`). If the link points to
        // `"https://github.com"`, origins won't match—let the browser navigate externally!
        if (targetUrl.origin !== currentUrl.origin) return;
        
        // --- GUARD CLAUSE 5: Allow Native In-Page `#anchor` Jumps (Like "Skip to Main Content"!) ---
        // If we are already on `/project` and the user clicks `<a href="#main-content">`, let the browser
        // jump straight to `#main-content` without re-fetching the page from the server.
        if (targetUrl.pathname === currentUrl.pathname) {
            if (targetUrl.hash !== '' || link.href.endsWith('#')) {
                return; 
            }
        }

        // --- ALL 5 GUARD CLAUSES PASSED: ELARA TAKES OVER! ---
        
        // `e.preventDefault()` cancels the browser's default hard page reload!
        e.preventDefault();
        
        // `await` pauses this async click handler while `navigateTo()` fetches and swaps the new page.
        await navigateTo(targetUrl.href);
    });


    // -------------------------------------------------------------------------------------
    // STEP 2: HANDLE BROWSER BACK & FORWARD BUTTONS (`popstate`)
    // -------------------------------------------------------------------------------------
    // When `history.pushState()` adds entries to the browser history stack, clicking the browser's
    // Back or Forward button changes `window.location.href` and fires the `'popstate'` event
    // instead of reloading the page.
    // CRITICAL DETAIL: Notice we pass `false` as the second argument (`pushState = false`)!
    // Why? Because the browser ALREADY moved backward/forward to that history entry—if we pushed
    // it again, the user would get trapped in a loop unable to go further back!
    window.addEventListener('popstate', async (e) => {
        await navigateTo(window.location.href, false);
    });
});

/**
 * -----------------------------------------------------------------------------------------
 * STEP 3: THE CORE SOFT-NAVIGATION ENGINE (`navigateTo`)
 * -----------------------------------------------------------------------------------------
 * JAVASCRIPT 101 CONCEPT — WHAT DO `async` AND `await` MEAN?
 *   Fetching a web page over Wi-Fi/Internet takes time (e.g., 10–100 milliseconds). Instead of
 *   freezing the entire browser tab while waiting, `fetch(url)` returns a **Promise** (a future
 *   value). Marking a function `async` lets us write `const response = await fetch(url);`, which
 *   cleanly waits for the network reply in the background while animations and audio keep running!
 * 
 * @param {string} url - Full destination URL to load (e.g., `"http://localhost:8000/project/radio"`).
 * @param {boolean} pushState - `true` on link clicks (adds history entry); `false` on Back/Forward.
 */
async function navigateTo(url, pushState = true) {
    // Broadcast a custom DOM event `'elara:navigating'` so `includes/header.php` can show the
    // `#page-loader` progress bar if a slow network connection takes noticeable time.
    document.dispatchEvent(new CustomEvent('elara:navigating'));

    // Wrap network & parsing work in `try { ... } catch (error) { ... }` so if Wi-Fi blips or
    // something unexpected fails, we gracefully fall back to a normal `window.location.href = url` navigation.
    try {
        // 1. Request the target URL from our PHP server in the background via the Fetch API.
        const response = await fetch(url);
        // Note: `response.ok` is `true` for HTTP 200–299 status codes. If the server returned a
        // 404 or 500 status code, throwing an Error jumps straight to `catch`, triggering a clean
        // browser redirect (`window.location.href = url`) so the themed 404/500 error page renders accurately!
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        // Read the body of the HTTP response as a raw HTML string (`"<!doctype html><html>..."`).
        const htmlString = await response.text();

        // 2. Parse the raw HTML string into a real, queryable DOM tree in RAM!
        // `DOMParser` is built into every modern browser. `doc` works just like `document`
        // (`doc.querySelector(...)`, `doc.head`, `doc.documentElement`), except it lives purely in
        // memory off-screen until we move pieces of it into the live `document`!
        const parser = new DOMParser();
        const doc = parser.parseFromString(htmlString, 'text/html');

        // `?.` is JavaScript's "Optional Chaining" operator: if `<title>` exists, grab `.innerText`;
        // if `<title>` is missing (`null`), return `undefined` safely instead of crashing with a TypeError!
        const newTitle = doc.querySelector('title')?.innerText;
        // Verify the fetched HTML actually contains Stardust's `#elara-layout-wrapper` shell.
        let hasCoreLayout = doc.querySelector('#elara-layout-wrapper');

        if (hasCoreLayout) {
            // =============================================================================
            // --- PHASE 1: `<head>` & `<html>` THEME/STYLESHEET SYNCHRONIZATION ---
            // =============================================================================
            // Different routes in `routes.json` might force Dark Mode (`<html data-bs-theme="dark">`)
            // or load extra route-specific `<link rel="stylesheet">` files. Since we aren't reloading
            // the whole page, we sync `<html>` attributes and `<head>` styles manually!

            // `Array.from(...)` converts browser `NamedNodeMap` / `NodeList` collections into real
            // JavaScript Arrays so we can use `.forEach()` and `.some()`.
            const newHtmlAttrs = Array.from(doc.documentElement.attributes);
            const currentHtmlAttrs = Array.from(document.documentElement.attributes);

            // Step 1.1: Remove any `<html>` attribute (e.g., a forced `data-bs-theme="dark"` from the
            // previous page) that is no longer present on the incoming page's `<html>` tag.
            currentHtmlAttrs.forEach(attr => {
                if (!doc.documentElement.hasAttribute(attr.name)) {
                    document.documentElement.removeAttribute(attr.name);
                }
            });

            // Step 1.2: Copy all `<html>` attributes (`lang="en"`, `class="h-100"`, etc.) from the incoming page.
            newHtmlAttrs.forEach(attr => {
                document.documentElement.setAttribute(attr.name, attr.value);
            });

            // Step 1.3: RESTORE USER'S SAVED OR OS COLOR THEME!
            // If the incoming page didn't force a specific `data-bs-theme` on the server, Step 1.1 just
            // cleared `data-bs-theme` off `<html>`! Here we immediately restore either:
            //   a) The user's explicit choice saved in `localStorage.getItem('theme')`, OR
            //   b) Their operating system's `prefers-color-scheme: dark` setting!
            if (!doc.documentElement.hasAttribute('data-bs-theme')) {
                const storedTheme = localStorage.getItem('theme');
                const preferredTheme = storedTheme ? storedTheme : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', preferredTheme);
            }

            // Step 1.4: Diff & Sync External `<link rel="stylesheet">` Files Without Flashing!
            // Why diff instead of deleting and re-adding all stylesheets? Because deleting `bootstrap.min.css`
            // and `root.css` even for 5ms would cause a giant Flash of Unstyled Content (FOUC)!
            // `split('?')[0]` strips cache-busting query strings (`?v=123`) when comparing stylesheet URLs.
            const getBaseHref = (link) => link.href.split('?')[0]; 
            const newLinks = Array.from(doc.querySelectorAll('link[rel="stylesheet"]'));
            const oldLinks = Array.from(document.querySelectorAll('link[rel="stylesheet"]'));

            // Add any NEW stylesheet required by the incoming page that isn't already loaded.
            newLinks.forEach(newLink => {
                if (!oldLinks.some(old => getBaseHref(old) === getBaseHref(newLink))) {
                    document.head.appendChild(newLink.cloneNode(true));
                }
            });

            // Remove any OLD page-specific stylesheet that the incoming page no longer uses.
            oldLinks.forEach(oldLink => {
                if (!newLinks.some(newEl => getBaseHref(newEl) === getBaseHref(oldLink))) {
                    oldLink.remove();
                }
            });

            // Step 1.5: Sync `<style>` Blocks Inside `<head>` (e.g., Dynamic `.brand-font` Rules)
            // Scoped strictly to `doc.head` / `document.head` so component `<style>` tags inside `<body>`
            // are handled naturally during Phase 3 zone swapping.
            const newHeadStyles = Array.from(doc.head.querySelectorAll('style'));
            const oldHeadStyles = Array.from(document.head.querySelectorAll('style'));

            oldHeadStyles.forEach(style => style.remove());
            newHeadStyles.forEach(style => document.head.appendChild(style.cloneNode(true)));


            // =============================================================================
            // --- PHASE 2: PRELOADER CAPTION SYNC & INSTANT TOP-SCROLL RESET ---
            // =============================================================================
            
            // Update the site name inside `#page-loader` in case the user entered a differently branded sub-site.
            const newLoaderTitle = doc.querySelector('#page-loader h4');
            const oldLoaderTitle = document.querySelector('#page-loader h4');
            if (newLoaderTitle && oldLoaderTitle) {
                oldLoaderTitle.innerHTML = newLoaderTitle.innerHTML;
            }

            // Temporarily disable CSS `scroll-behavior: smooth` BEFORE changing page content so jumping
            // back to `y = 0` at the top of the new page happens in 0ms instead of visibly scrolling upward!
            document.documentElement.style.scrollBehavior = 'auto';

            // Snap viewport scroll coordinates to `(0, 0)` across all browser engines.
            window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
            document.documentElement.scrollTop = 0;
            document.body.scrollTop = 0;


            // =============================================================================
            // --- PHASE 3: ATOMIC DOM ZONE SWAPPING (KEEPING AUDIO ALIVE!) ---
            // =============================================================================
            
            // THE SECRET TO PERSISTENT AUDIO PLAYBACK:
            // Instead of overwriting `document.body.innerHTML` (which would destroy `#global-player-zone`
            // and kill the `<audio>` element!), we ONLY replace these three layout containers:
            //   1. `'header'`                -> Top navbar (updates `.active` highlight & `aria-current="page"`)
            //   2. `'#elara-layout-wrapper'` -> Optional `<aside>` sidebar + `<main id="main-content">`
            //   3. `'#elara-master-footer'`  -> Bottom visual footer & legal band
            // Meanwhile, `#global-player-zone` (injected below `<footer>` by `includes/footer.php`) stays
            // 100% untouched in the live DOM, so `stardust-player.js` keeps playing seamlessly!
            const swapZones = [
                'header',                    
                '#elara-layout-wrapper',     
                '#elara-master-footer'   
            ];

            swapZones.forEach(selector => {
                const newEl = doc.querySelector(selector);
                const currentEl = document.querySelector(selector);
                
                if (newEl && currentEl) {
                    // `.replaceWith(newEl)` swaps the old DOM subtree out and drops `newEl` into its exact spot!
                    currentEl.replaceWith(newEl);

                    // CRITICAL BROWSER QUIRK — RE-EXECUTING INLINE `<script>` TAGS:
                    // Per the HTML5 specification, `<script>` tags parsed via `DOMParser` (or `innerHTML`)
                    // are marked "already started / inert" for security and DO NOT execute when inserted!
                    // Pages like `album-releases.php` and `radio.php` include a small `<script>` at the bottom
                    // that dispatches `stardust:playlist-update` with the page's JSON tracklist.
                    // Solution: Find each inert `<script>` inside the newly swapped zone, build a brand-new
                    // `<script>` element via `document.createElement('script')`, copy its attributes & code,
                    // and `replaceChild()`—which tells the browser to execute it immediately!
                    const newlyInjectedEl = document.querySelector(selector);
                    const scripts = newlyInjectedEl.querySelectorAll('script');
                    
                    scripts.forEach(oldScript => {
                        const newScript = document.createElement('script');
                        // Copy all attributes (`src`, `type`, `async`, `defer`, etc.)
                        Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                        // Copy inline JavaScript source text
                        newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                        // Swap dormant `<script>` for live `<script>` -> browser executes the script now!
                        oldScript.parentNode.replaceChild(newScript, oldScript);
                    });
                }
            });

            // Update the text shown in the browser tab (`document.title`) and update the browser's URL
            // address bar via `history.pushState(stateObject, unusedTitle, newUrl)`!
            if (newTitle) document.title = newTitle;
            if (pushState) window.history.pushState({ url: url }, newTitle, url);

            // =============================================================================
            // --- PHASE 4: POST-SWAP SCROLL LOCK & WCAG SCREEN-READER FOCUS MANAGEMENT ---
            // =============================================================================
            
            // Reading `.offsetHeight` forces the browser to synchronously calculate the layout geometry
            // ("reflow") of our newly injected DOM right now before the next frame paints.
            void document.documentElement.offsetHeight;

            // Wait 15ms (~1 animation frame at 60Hz) for the browser render queue to settle.
            setTimeout(() => {
                // Re-confirm top-of-page `(0, 0)` scroll coordinates.
                window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
                document.documentElement.scrollTop = 0;
                document.body.scrollTop = 0;

                // CRITICAL WCAG 2.1 AA ACCESSIBILITY STEP — FOCUS TRANSFER TO `#main-content`:
                // On a normal hard reload, screen readers (VoiceOver on Mac/iOS, NVDA/JAWS on Windows)
                // automatically start reading from the top of the new page. On an SPA soft swap, if we
                // didn't move keyboard focus, focus would stay stranded on the old clicked link (or vanish
                // onto `<body>` if that card was replaced)!
                // Setting `tabindex="-1"` makes `<main id="main-content">` programmatically focusable
                // without adding an extra Tab-key stop, and `.focus({ preventScroll: true })` moves the
                // screen reader's cursor straight to the new page's main content!
                const mainContent = document.getElementById('main-content') || document.body;
                mainContent.setAttribute('tabindex', '-1');
                mainContent.focus({ preventScroll: true }); 
                // If `#main-content` wasn't found and we fell back to `document.body`, clean up `tabindex`.
                if (mainContent === document.body) mainContent.removeAttribute('tabindex');

                // Restore normal CSS smooth scrolling now that the page transition is complete.
                document.documentElement.style.scrollBehavior = '';

                // Broadcast `'elara:loaded'` so `header.php` hides `#page-loader`, `footer.php` logs
                // optional analytics, `stardust-player.js` highlights active tracks, and email links hydrate!
                document.dispatchEvent(new CustomEvent('elara:loaded'));
            }, 15);

        } else {
            // Safety Fallback: If the fetched URL was an external tool or standalone HTML file without
            // `#elara-layout-wrapper`, perform a normal browser navigation.
            window.location.href = url;
        }
    } catch (error) {
        // Safety Fallback: If `fetch()` failed (offline, 404/500 HTTP status, etc.), let the browser
        // navigate normally so Nginx/PHP displays the appropriate error document cleanly.
        console.error('Elara SPA Error:', error);
        window.location.href = url;
    }
}

/**
 * -----------------------------------------------------------------------------------------
 * STEP 4: ANTI-SPAM EMAIL OBFUSCATOR (`initializeSecureEmails`)
 * -----------------------------------------------------------------------------------------
 * Why split email addresses into `data-u`, `data-d`, and `data-t` attributes?
 *   Automated spam bots scrape raw HTML looking for `mailto:name@domain.com` strings.
 *   In HTML, you can write:
 *     `<a class="elara-secure-mail" data-u="contact" data-d="raggiesoft" data-t="com">Email Us</a>`
 *   Spam bots scanning raw HTML see no `@` address, while real visitors running JavaScript
 *   get a working `href="mailto:contact@raggiesoft.com"` assembled automatically!
 */
function initializeSecureEmails() {
    document.querySelectorAll('.elara-secure-mail').forEach(link => {
        // `link.dataset.secured` reads/writes the `data-secured="..."` HTML attribute.
        // Skipping already-processed links avoids redundant DOM work across SPA navigations.
        if (link.dataset.secured === "true") return;
        
        const user = link.getAttribute('data-u');
        const domain = link.getAttribute('data-d');
        const tld = link.getAttribute('data-t');
        
        if (user && domain && tld) {
            // Template literal (`` `${user}@${domain}.${tld}` ``) interpolates variables into a string.
            const email = `${user}@${domain}.${tld}`;
            
            // Attach the live `mailto:` URL so clicking opens the visitor's default mail app.
            link.setAttribute('href', `mailto:${email}`);
            
            // Mark this element as hydrated.
            link.dataset.secured = "true";
        }
    });
}

// Run once when the initial page finishes parsing...
document.addEventListener('DOMContentLoaded', initializeSecureEmails);

// ...and re-run automatically after every Elara SPA soft navigation (`elara:loaded`)!
document.addEventListener('elara:loaded', initializeSecureEmails);
