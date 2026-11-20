#!/bin/bash
# =============================================================================
# STARDUST ENGINE CMS - LOCAL DEPLOYMENT LIAISON (`devops/jenna-sync.example.sh`)
# =============================================================================
# PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
#   First, notice Line 1 (`#!/bin/bash`): in Linux and macOS, `#!` is called a
#   "shebang." It MUST stay on Line 1 so the operating system knows to run this
#   file using the Bash shell interpreter rather than Python or Node.js!
#
# What is this script?
#   "Jenna" is the developer's one-command publishing script run on your laptop:
#     ./jenna-sync.sh --push -m "Add new album page" -t "v1.0.0"
#
# Why do we need a script instead of just running `git push`?
#   Modern media-rich websites have TWO totally different kinds of files:
#     1. Lightweight Source Code (`.php`, `.js`, `.css`, `.json` — kilobytes):
#        Belongs in Git/GitHub so every line of code has version history.
#     2. Heavy Media Assets (high-res album art, MP3/OGG/WAV audio — gigabytes):
#        Putting gigabytes of audio into Git makes cloning slow and hits GitHub size
#        limits! Instead, Jenna pushes code to GitHub via `git` AND beams heavy media
#        straight to cloud object storage (like DigitalOcean Spaces or AWS S3) via `rclone`.
#
# How does this pair with `sarah-deploy.example.sh`?
#   1. Developer runs `jenna-sync.sh` on their laptop -> code lands on GitHub, media lands on CDN.
#   2. Every 5 minutes on the cloud server, `sarah-deploy.sh` checks GitHub, sees Jenna's
#      new commit, and syncs the updated code into the live Nginx `/var/www/` folder!
# =============================================================================

# --- JENNA: LOCAL DEVELOPMENT LIAISON ---
# Usage: ./jenna-sync.sh --push -m "Commit Message" [-t "v1.0.0"]

# -----------------------------------------------------------------------------
# STEP 1: ESTABLISH ABSOLUTE DIRECTORY PATHS DYNAMICALLY
# -----------------------------------------------------------------------------
# In Bash, `$0` is the path used to invoke this script (e.g., `./devops/jenna-sync.example.sh`).
# `dirname "$0"` gets the folder containing the script, and `$(cd ... && pwd)` enters that
# folder in a temporary subshell and prints the full absolute path (`pwd` = Print Working Directory).
# Doing this prevents bugs if you run the script from a different working directory!
WORKSPACE_DIR=$(cd "$(dirname "$0")" && pwd)
ASSETS_ROOT=$(cd "$WORKSPACE_DIR/.." && pwd)
CMS_ROOT=$(cd "$ASSETS_ROOT/../stardust-engine-cms" && pwd)

# -----------------------------------------------------------------------------
# STEP 2: CONFIGURE `rclone` FOR CLOUD CDN OBJECT STORAGE SYNC
# -----------------------------------------------------------------------------
# `rclone` is like `rsync` for cloud storage buckets (S3, Cloudflare R2, DigitalOcean Spaces).
# `RCLONE_REMOTE` references a named profile in `~/.config/rclone/rclone.conf` followed by `:bucket-name`.
RCLONE_BIN="rclone"
RCLONE_REMOTE="my-cdn-space:assets.example.com"

# -----------------------------------------------------------------------------
# STEP 3: PARSE COMMAND-LINE ARGUMENTS (`--push`, `-m`, `-t`)
# -----------------------------------------------------------------------------
# Initialize empty string variables (note: Bash forbids spaces around `=` in assignments!).
ACTION=""
COMMIT_MSG=""
TAG_NAME=""

# `"$#"` is the count of remaining command-line arguments passed by the user.
# `-gt 0` means "greater than 0." On each pass, `$1` is the current flag and `$2` is the next word:
# - When `$1` is `-m` or `--msg`, we grab `$2` (the commit message) and call `shift` once inside
#   the case plus `shift` at the bottom of the loop to advance past BOTH `-m` AND `"Message"`.
# - `*)` is the wildcard default (like `default:` in a JS `switch`), catching unknown typos!
while [[ "$#" -gt 0 ]]; do
    case $1 in
        --push) ACTION="push" ;;
        --msg|-m) COMMIT_MSG="$2"; shift ;;
        --tag|-t) TAG_NAME="$2"; shift ;;
        *) echo "👱‍♀️ JENNA: I don't recognize the command '$1'."; exit 1 ;;
    esac
    shift
done

# -----------------------------------------------------------------------------
# STEP 4: VALIDATE INPUTS & EXECUTE GIT + CDN SYNCHRONIZATION
# -----------------------------------------------------------------------------
if [ "$ACTION" == "push" ]; then

    # Safety check: `-z` tests whether a string is empty ("zero length").
    # `&&` means logical AND: if BOTH commit message AND tag name were omitted, abort with exit code `1`
    # (in Unix/Bash, `exit 0` means success, and any non-zero number `1..255` signals an error!).
    if [[ -z "$COMMIT_MSG" && -z "$TAG_NAME" ]]; then
        echo "🛑 JENNA: ABORTING! You must provide a commit message (-m) or a tag (-t)."
        exit 1
    fi
    
    # If the user supplied `-t "v1.0.0"` without `-m`, auto-fill a clean release commit message.
    if [[ -z "$COMMIT_MSG" ]]; then
        COMMIT_MSG="Release $TAG_NAME"
    fi

    # --- PRE-FLIGHT GIT TAG UNIQUENESS CHECK ---
    # `-n` tests if `$TAG_NAME` is non-empty. Before touching any files, verify that this
    # version tag (e.g., `v1.0.0`) hasn't already been stamped locally (`git show-ref --tags`)
    # OR on GitHub (`git ls-remote --tags origin`), preventing accidental tag collisions!
    if [ -n "$TAG_NAME" ]; then
        echo "👱‍♀️ JENNA: Validating tag '$TAG_NAME'..."
        cd "$CMS_ROOT" || exit
        if git show-ref --tags "$TAG_NAME" --quiet || git ls-remote --tags origin | grep -q "refs/tags/$TAG_NAME"; then
            echo "🛑 JENNA: ABORTING! The tag '$TAG_NAME' is already used in the repository."
            exit 1
        fi
    fi

    echo "👱‍♀️ JENNA: Packaging the Source Code..."
    # `cd "$CMS_ROOT" || exit` is a vital Bash safety idiom: if `CMS_ROOT` doesn't exist and `cd`
    # fails, stop immediately instead of accidentally running `git add .` in the wrong folder!
    cd "$CMS_ROOT" || exit
    
    # Stage all new, modified, and deleted tracked files in the CMS repository.
    git add .
    
    # `git diff-index --quiet HEAD --` exits with `0` (true) when NOTHING changed since the last commit,
    # and `1` (false) when there ARE staged changes. The `!` negates it so we only run `git commit`
    # and `git push` when real code changes exist (avoiding a noisy "nothing to commit" Git error).
    if ! git diff-index --quiet HEAD --; then
        git commit -m "$COMMIT_MSG"
        git push origin main
        echo "   ✓ CMS code synced to GitHub."
    else
        echo "   (CMS code is clean.)"
    fi

    # --- OPTIONAL RELEASE TAGGING ---
    # Annotated Git tags (`git tag -a`) record the tagger's name, date, and release message
    # permanently in Git history (used for GitHub Releases and rollback checkpoints).
    if [ -n "$TAG_NAME" ]; then
        echo "   > Stamping release with tag: $TAG_NAME..."
        git tag -a "$TAG_NAME" -m "Release $TAG_NAME"
        git push origin "$TAG_NAME"
        echo "   ✓ Tag $TAG_NAME officially stamped and sent to GitHub."
    fi

    echo "👱‍♀️ JENNA: Beaming heavy assets to the CDN..."
    
    # Copy new/changed files in `$ASSETS_ROOT/assets` up to the cloud CDN bucket:
    # - `copy` (unlike `sync`) uploads new/updated files without deleting older remote files.
    # - `--exclude "/.git/**"`: Never upload hidden `.git` metadata to a public CDN!
    # - `--fast-list`: Fetches the remote file list in bulk using fewer cloud API requests.
    "$RCLONE_BIN" copy "$ASSETS_ROOT/assets" $RCLONE_REMOTE \
        --exclude "/.git/**" \
        --fast-list
        
    echo "👱‍♀️ JENNA: Success! The production server will pick this up shortly."
fi
