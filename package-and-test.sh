#!/bin/bash

# Package and Test Script for GT Notes Dashboard
# Runs the build, copies distribution files into the local SVN working copy's
# trunk directory, and mirrors the result into a WordPress Studio site for testing.

set -e

echo "📦 Starting package and test process..."

PROJECT_DIR="/Users/pauli/gt-editor-dashboard"
SLUG="gt-notes-dashboard"
SVN_TRUNK="$PROJECT_DIR/svn-local/$SLUG/trunk"
WP_STUDIO_SITE="$HOME/studio/plugin-gt-notes-dashboard/wp-content/plugins/gt-notes-dashboard"

FILES_TO_COPY=(
    "gt-notes-dashboard.php"
    "readme.txt"
    "includes"
    "build"
    "languages"
)

echo "🔨 Building plugin assets..."
cd "$PROJECT_DIR"
npm run build

if [ ! -d "$PROJECT_DIR/build" ]; then
    echo "❌ Error: build/ directory missing after npm run build"
    exit 1
fi

echo "🗑️  Cleaning trunk directory..."
rm -rf "$SVN_TRUNK"
mkdir -p "$SVN_TRUNK"

echo "📋 Copying files to trunk..."
for item in "${FILES_TO_COPY[@]}"; do
    if [ -e "$item" ]; then
        echo "  ✓ Copying $item"
        cp -r "$item" "$SVN_TRUNK/"
    else
        echo "  ⊘ Skipping $item (not found)"
    fi
done

echo ""
echo "✅ Trunk updated successfully!"
echo ""

echo "🧪 Copying to WordPress Studio for testing..."

if [ -d "$WP_STUDIO_SITE" ]; then
    echo "  Removing old version..."
    rm -rf "$WP_STUDIO_SITE"
fi

mkdir -p "$(dirname "$WP_STUDIO_SITE")"
cp -r "$SVN_TRUNK" "$WP_STUDIO_SITE"

echo ""
echo "✅ Plugin copied to WordPress Studio!"
echo "📍 Location: $WP_STUDIO_SITE"
echo ""

# ── Plugin Check gate ────────────────────────────────────────────────
echo "🔎 Running Plugin Check against Studio install..."

STUDIO_SITE_DIR="$HOME/studio/plugin-gt-notes-dashboard"
PCP_REPORT="$PROJECT_DIR/svn-local/pcp-report.json"

mkdir -p "$(dirname "$PCP_REPORT")"

pushd "$STUDIO_SITE_DIR" > /dev/null

if ! studio wp plugin is-active plugin-check > /dev/null 2>&1; then
    popd > /dev/null
    echo ""
    echo "❌ Plugin Check plugin is not active in the Studio site"
    echo "   Activate with:"
    echo "   cd \"$STUDIO_SITE_DIR\" && studio wp plugin activate plugin-check"
    exit 1
fi

if PCP_RAW=$(studio wp plugin check gt-notes-dashboard \
                --include-experimental \
                --format=json 2>&1); then
    echo "[]" > "$PCP_REPORT"
else
    printf '%s\n' "$PCP_RAW" > "$PCP_REPORT"
fi

if ! studio wp plugin check gt-notes-dashboard \
        --include-experimental \
        --severity=warning \
        --format=table; then
    popd > /dev/null
    echo ""
    echo "❌ Plugin Check failed (errors or warnings present)"
    echo "   Full report: $PCP_REPORT"
    echo "   Fix issues before running deploy-tag.sh"
    exit 1
fi

popd > /dev/null

echo ""
echo "✅ Plugin Check passed (errors + warnings clean)"
echo "   Report archived to: $PCP_REPORT"
echo ""
# ─────────────────────────────────────────────────────────────────────

echo "Next steps:"
echo "  1. Open WordPress Studio (plugin-gt-notes-dashboard)"
echo "  2. Go to Plugins page"
echo "  3. Activate and test the plugin"
echo "  4. When ready to release, run: ./deploy-tag.sh [version]"
echo ""
