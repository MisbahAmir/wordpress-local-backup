#!/bin/bash
# Setup WordPress.org SVN for add-from-server-reloaded plugin
# Run: bash /home/user/wordpress-plugins/setup-add-from-server-svn.sh
set -e

PUSH_PLUGIN="/home/user/Push_Plugin"
SOURCE="/home/user/wordpress-plugins/add-from-server-reloaded.5.2.0"
SVN_PATH="$PUSH_PLUGIN/add-from-server-reloaded"

echo "Step 1: Creating Push_Plugin directory..."
mkdir -p "$PUSH_PLUGIN"

echo "Step 2: SVN checkout..."
svn checkout https://plugins.svn.wordpress.org/add-from-server-reloaded/ "$SVN_PATH"

echo "Step 3: Copying plugin files to trunk (excluding .git)..."
rsync -av --exclude='.git' "$SOURCE/" "$SVN_PATH/trunk/"

echo "Step 4: Creating tags/5.2.0..."
mkdir -p "$SVN_PATH/tags/5.2.0"
rsync -av --exclude='.git' "$SOURCE/" "$SVN_PATH/tags/5.2.0/"

echo "Step 5: Adding new files to SVN..."
cd "$SVN_PATH"
svn add --force trunk/ tags/5.2.0/ 2>/dev/null || true

echo ""
echo "=== Final structure ==="
find "$SVN_PATH" -type f ! -path '*/.svn/*' | head -50

echo ""
echo "=== SVN status ==="
cd "$SVN_PATH" && svn status
