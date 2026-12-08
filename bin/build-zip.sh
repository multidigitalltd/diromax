#!/usr/bin/env bash
#
# Package the theme for upload.
#
# Produces dist/diromax.zip, containing a single top-level folder named
# "diromax" — the theme slug WordPress will use as the directory name.
#
# Usage:  bash bin/build-zip.sh
#
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

# Anomalia and Ploni Round are licensed to the client and kept out of the
# public repository (diromax-theme/assets/fonts/.gitignore). The zip needs
# them: without them the site falls back to system fonts. Copy the files into
# diromax-theme/assets/fonts/ first, or set DX_ALLOW_NO_FONTS=1 for a test
# build that is not for the live site.
fonts="$root/diromax-theme/assets/fonts"
missing=()
for font in anomalia-medium-aaa.woff anomalia-demibold-aaa.woff anomalia-bold-aaa.woff \
            ploni-round-regular-aaa.woff2 ploni-round-medium-aaa.woff2 ploni-round-demibold-aaa.woff2 ploni-round-bold-aaa.woff2; do
  [ -f "$fonts/$font" ] || missing+=("$font")
done
if [ "${#missing[@]}" -gt 0 ]; then
  if [ "${DX_ALLOW_NO_FONTS:-0}" = "1" ]; then
    printf 'Warning: building without the licensed fonts: %s\n' "${missing[*]}" >&2
  else
    printf 'Missing licensed fonts in diromax-theme/assets/fonts/: %s\n' "${missing[*]}" >&2
    printf 'Copy them in, or set DX_ALLOW_NO_FONTS=1 for a test build.\n' >&2
    exit 1
  fi
fi

# Always package current assets, never a stale build.
php "$root/bin/build-assets.php"

cp -r "$root/diromax-theme" "$stage/diromax"

# Nothing that belongs to the repository rather than to the theme.
find "$stage" \( -name '.DS_Store' -o -name 'Thumbs.db' -o -name '*.swp' \) -delete
find "$stage" -name '.git*' -prune -exec rm -rf {} + 2>/dev/null || true

find "$stage" -type d -exec chmod 755 {} +
find "$stage" -type f -exec chmod 644 {} +

mkdir -p "$root/dist"
rm -f "$root/dist/diromax.zip"
( cd "$stage" && zip -rq "$root/dist/diromax.zip" diromax )

printf '\ndist/diromax.zip — %s files, %s\n' \
  "$(unzip -l "$root/dist/diromax.zip" | tail -1 | awk '{print $2}')" \
  "$(du -h "$root/dist/diromax.zip" | cut -f1)"
printf 'Upload via: עיצוב ← ערכות עיצוב ← הוספה ← העלאת ערכה\n'
