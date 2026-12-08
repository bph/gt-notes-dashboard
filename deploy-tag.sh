#!/bin/bash

# Deploy Tag Script for GT Notes Dashboard
# Creates a new tag from trunk in the local SVN working copy and commits to
# the WordPress.org plugin SVN repository.

set -e

if [ -z "$1" ]; then
    echo "❌ Error: Version number required"
    echo "Usage: ./deploy-tag.sh [version]"
    echo "Example: ./deploy-tag.sh 0.1.0"
    exit 1
fi

VERSION=$1

echo "🚀 Starting deployment for version $VERSION..."

PROJECT_DIR="/Users/pauli/gt-editor-dashboard"
SLUG="gt-notes-dashboard"
SVN_DIR="$PROJECT_DIR/svn-local/$SLUG"
SVN_TRUNK="$SVN_DIR/trunk"
SVN_TAG="$SVN_DIR/tags/$VERSION"

PLUGIN_VERSION=$(grep -i "^\s*\*\s*Version:" "$PROJECT_DIR/gt-notes-dashboard.php" | awk '{print $3}' | tr -d '\r')
README_VERSION=$(grep -i "^Stable tag:" "$PROJECT_DIR/readme.txt" | awk '{print $3}' | tr -d '\r')

echo ""
echo "🔍 Version Check:"
echo "  Deploy version:  $VERSION"
echo "  Plugin header:   $PLUGIN_VERSION"
echo "  Readme stable:   $README_VERSION"
echo ""

VERSIONS_MATCH=true
if [ "$VERSION" != "$PLUGIN_VERSION" ]; then
    echo "⚠️  WARNING: Deploy version ($VERSION) does not match plugin header version ($PLUGIN_VERSION)"
    VERSIONS_MATCH=false
fi
if [ "$VERSION" != "$README_VERSION" ]; then
    echo "⚠️  WARNING: Deploy version ($VERSION) does not match readme stable tag ($README_VERSION)"
    VERSIONS_MATCH=false
fi

if [ "$VERSIONS_MATCH" = false ]; then
    echo ""
    echo "❌ Deployment cancelled - version mismatch must be fixed"
    exit 1
fi

echo "✅ All versions match!"
echo ""

if [ ! -d "$SVN_TRUNK" ] || [ -z "$(ls -A "$SVN_TRUNK")" ]; then
    echo "❌ Error: Trunk is empty or doesn't exist"
    echo "Run ./package-and-test.sh first to create trunk"
    exit 1
fi

if [ -d "$SVN_TAG" ]; then
    echo "⚠️  Warning: Tag $VERSION already exists"
    read -p "Overwrite? (y/N): " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        echo "Deployment cancelled"
        exit 0
    fi
    rm -rf "$SVN_TAG"
fi

echo "📋 Creating tag $VERSION from trunk..."
mkdir -p "$SVN_DIR/tags"
cp -r "$SVN_TRUNK" "$SVN_TAG"

echo "✅ Tag created at $SVN_TAG"
echo ""

read -p "Commit to WordPress.org SVN now? (y/N): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    cd "$SVN_DIR"

    echo "🔄 Updating SVN checkout..."
    svn update --accept theirs-full

    echo "📤 Adding tag + trunk..."
    svn add "tags/$VERSION" 2>/dev/null || true
    svn add --force trunk/* 2>/dev/null || true

    echo "🗑️  Removing deleted files (trunk and tags/$VERSION only)..."
    svn status trunk "tags/$VERSION" | grep '^!' | awk '{print $2}' | while read file; do
        if [ -n "$file" ]; then
            svn delete "$file" 2>/dev/null || true
        fi
    done

    echo ""
    echo "📋 SVN Status:"
    svn status
    echo ""

    # ── Pre-commit Plugin Check gate ────────────────────────────────
    echo "🔎 Re-running Plugin Check before SVN commit..."

    STUDIO_SITE_DIR="$HOME/studio/plugin-gt-notes-dashboard"
    PCP_REPORT_DIR="$PROJECT_DIR/svn-local/pcp-reports"
    PCP_REPORT="$PCP_REPORT_DIR/pcp-report-v$VERSION.json"
    mkdir -p "$PCP_REPORT_DIR"

    pushd "$STUDIO_SITE_DIR" > /dev/null

    if ! studio wp plugin is-active plugin-check < /dev/null > /dev/null 2>&1; then
        popd > /dev/null
        echo ""
        echo "❌ Plugin Check plugin is not active in the Studio site"
        exit 1
    fi

    if PCP_RAW=$(studio wp plugin check gt-notes-dashboard \
                    --include-experimental \
                    --format=json < /dev/null 2>&1); then
        echo "[]" > "$PCP_REPORT"
    else
        printf '%s\n' "$PCP_RAW" > "$PCP_REPORT"
    fi

    if ! studio wp plugin check gt-notes-dashboard \
            --include-experimental \
            --severity=warning \
            --format=table < /dev/null; then
        popd > /dev/null
        echo ""
        echo "❌ Plugin Check failed — aborting SVN commit"
        echo "   Full report: $PCP_REPORT"
        exit 1
    fi
    popd > /dev/null

    echo ""
    echo "✅ Plugin Check passed — archived to $PCP_REPORT"
    echo ""
    # ────────────────────────────────────────────────────────────────

    read -p "Commit message (or press Enter for default): " COMMIT_MSG
    if [ -z "$COMMIT_MSG" ]; then
        COMMIT_MSG="Tagging version $VERSION"
    fi

    echo "🚀 Committing to WordPress.org..."
    svn commit -m "$COMMIT_MSG"

    echo ""
    echo "🎉 Successfully deployed version $VERSION!"
    echo "Check in 2-3 minutes: https://wordpress.org/plugins/gt-notes-dashboard/"
else
    echo ""
    echo "⏸️  Tag created locally but not committed."
    echo "To commit later:"
    echo "  cd $SVN_DIR"
    echo "  svn commit -m 'Tagging version $VERSION'"
fi

echo ""
