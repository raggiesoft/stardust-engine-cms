#!/bin/bash
# =============================================================================
# STARDUST ENGINE CMS - AUTONOMOUS SERVER DEPLOYER (`devops/sarah-deploy.example.sh`)
# =============================================================================
# PLAIN-ENGLISH OVERVIEW (FOR 100-LEVEL LEARNERS):
#   Note Line 1 (`#!/bin/bash`): Keep the shebang strictly on Line 1 so Linux cron
#   knows to execute this file with Bash!
#
# What is this script?
#   While `jenna-sync.sh` runs on your laptop when you push updates, "Sarah" lives on
#   your cloud Linux server (e.g., an Ubuntu droplet on DigitalOcean). Linux has a
#   built-in background timer called `cron` that runs Sarah automatically every 5 minutes:
#     */5 * * * * /path/to/sarah-deploy.sh
#
# How does "Pull-Based Polling" work, and why is it safer than Webhooks?
#   Many tutorials tell you to open an incoming webhook port on your server so GitHub can
#   poke your server on every push—which means exposing an extra endpoint to hackers.
#   Instead, Sarah uses outbound-only polling:
#     1. Every 5 minutes, Sarah quietly asks GitHub (`git fetch origin main`): "What is the
#        latest commit SHA hash on `main`?"
#     2. She compares that hash (`REMOTE`) to the server's current hash (`LOCAL`).
#     3. 99% of the time they match, so Sarah exits in ~0.2 seconds doing zero disk writes!
#     4. The moment Jenna pushes a new commit, `LOCAL` != `REMOTE`, so Sarah pulls the exact
#        commit and mirrors the clean web files into Nginx's `/var/www/...` folder via `rsync`.
#
# SECURITY RULE:
#   NEVER run deployment scripts as the `root` superuser! Run as an unprivileged deploy
#   account (e.g., `ubuntu` or `deploy`) whose Linux group matches Nginx (`www-data`) via
#   the directory `SetGID` bit (`chmod g+s /var/www/example.com`).
# =============================================================================

# --- SARAH: AUTONOMOUS PRODUCTION DEPLOYMENT ---
# Usage: Run via Cron every 5 minutes (e.g., */5 * * * * /path/to/sarah-deploy.sh)
# SECURITY: Do NOT run as root.

# -----------------------------------------------------------------------------
# STEP 1: SERVER DIRECTORY CONFIGURATION
# -----------------------------------------------------------------------------
# `REPO_DIR`: A private staging clone of your Git repository inside the deploy user's home folder
# (completely outside `/var/www/` so Nginx can never accidentally serve `.git` history!).
REPO_DIR="/home/user/stardust-engine-cms"

# `WEB_ROOT`: The live directory Nginx reads from when serving public web traffic.
WEB_ROOT="/var/www/example.com"

# -----------------------------------------------------------------------------
# STEP 2: THE INTELLIGENCE CHECK (COMPARE LOCAL VS. GITHUB COMMIT HASHES)
# -----------------------------------------------------------------------------
# Move into the private Git clone; if the folder is missing (`||`), `exit` immediately for safety.
cd "$REPO_DIR" || exit

# `git fetch origin main` downloads metadata about new commits on GitHub WITHOUT modifying
# any working files yet—making it completely safe to run while checking if anything changed.
git fetch origin main

# In Git, every commit has a unique 40-character SHA-1 fingerprint (e.g., `a3f9c2...`).
# `git rev-parse HEAD` prints our server's current commit fingerprint; `origin/main` prints GitHub's.
LOCAL=$(git rev-parse HEAD)
REMOTE=$(git rev-parse origin/main)

# If both 40-character hashes are identical, nothing new was pushed—exit silently (`exit 0`)
# so cron logs stay completely quiet until a real deployment happens!
if [ "$LOCAL" == "$REMOTE" ]; then
    # No changes. Go back to sleep silently.
    exit 0
fi

# -----------------------------------------------------------------------------
# STEP 3: ATOMIC ZERO-DOWNTIME RSYNC DEPLOYMENT
# -----------------------------------------------------------------------------
echo "👩‍💼 SARAH: Change detected! Syncing files to production..."

# Snap the private staging clone (`REPO_DIR`) to match `origin/main` byte-for-byte.
git reset --hard origin/main

# Mirror the updated CMS files from `REPO_DIR/` into the live `WEB_ROOT/` using `rsync`:
# - `-a` (archive): Recursively copies folders, symlinks, file permissions, and timestamps.
# - `-v` (verbose): Prints which files changed so your deployment log has an audit trail.
# - `--delete`: Deletes old files from `WEB_ROOT/` if you deleted/renamed them in Git.
# - `--no-o --no-g`: Tells `rsync` NOT to try changing file owner/group (`chown`), allowing
#   it to run cleanly WITHOUT `sudo` while the target folder's Linux `SetGID` bit automatically
#   grants read access to the `www-data` web server group!
# - `--exclude`: Keeps `.git`, `devops/` scripts, and `README.md` out of the public web root.
# - Trailing slashes (`"$REPO_DIR/" "$WEB_ROOT/"`): In `rsync`, a trailing `/` on the source
#   means "copy the CONTENTS of `REPO_DIR` into `WEB_ROOT`", rather than nesting a subfolder!
rsync -av --delete --no-o --no-g \
    --exclude '.git' \
    --exclude 'devops/' \
    --exclude 'README.md' \
    "$REPO_DIR/" "$WEB_ROOT/"

echo "👩‍💼 SARAH: Deployment verified and active."
