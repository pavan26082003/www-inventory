#!/usr/bin/env sh
set -eu
VERSION="3.2.6"
SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
TARGET="$SCRIPT_DIR/../../public/Shared_Assets/rich-text/vendor/suneditor/$VERSION"
BASE="https://cdn.jsdelivr.net/npm/suneditor@$VERSION"
mkdir -p "$TARGET"
curl -fsSL "$BASE/dist/suneditor.min.js" -o "$TARGET/suneditor.min.js"
curl -fsSL "$BASE/dist/suneditor.min.css" -o "$TARGET/suneditor.min.css"
curl -fsSL "$BASE/dist/suneditor-contents.min.css" -o "$TARGET/suneditor-contents.min.css"
curl -fsSL "$BASE/LICENSE" -o "$TARGET/LICENSE"
printf 'SunEditor %s installed at %s\n' "$VERSION" "$TARGET"
