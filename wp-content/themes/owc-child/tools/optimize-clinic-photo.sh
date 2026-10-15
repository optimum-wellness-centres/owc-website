#!/usr/bin/env bash
# Turn a raw clinic photo (iPhone .jpg/.png/.heic) into the files the Our Team
# page expects, in images/clinics/:
#   {slug}-{kind}.webp        1200x900 master (4:3, centre-cropped)
#   {slug}-{kind}-800.webp    for retina tiles
#   {slug}-{kind}-480.webp    for standard tiles / phones
# The page builds its srcset from whichever of these exist.
#
# Usage:  tools/optimize-clinic-photo.sh ~/Downloads/IMG_1234.HEIC victoria-park-chiropractor exterior
#         (kind = exterior | interior; slug = the clinic page's URL slug)
# Needs macOS `sips` and `cwebp` (brew install webp).
set -euo pipefail

if [ "$#" -ne 3 ]; then
  echo "usage: $0 <input-image> <clinic-slug> <exterior|interior>" >&2
  exit 1
fi

in="$1"; slug="$2"; kind="$3"
case "$kind" in exterior|interior) ;; *) echo "kind must be exterior or interior" >&2; exit 1 ;; esac
command -v cwebp >/dev/null || { echo "cwebp not found (brew install webp)" >&2; exit 1; }

here="$(cd "$(dirname "$0")/.." && pwd)"
out="$here/images/clinics"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

# sips handles HEIC/JPG/PNG; go through a PNG so cwebp can read it.
sips -s format png "$in" --out "$tmp/src.png" >/dev/null
w=$(sips -g pixelWidth  "$tmp/src.png" | awk '/pixelWidth/{print $2}')
h=$(sips -g pixelHeight "$tmp/src.png" | awk '/pixelHeight/{print $2}')

# centre-crop to 4:3
cw=$(( h * 4 / 3 )); ch=$h
if [ "$cw" -gt "$w" ]; then cw=$w; ch=$(( w * 3 / 4 )); fi
sips -c "$ch" "$cw" "$tmp/src.png" --out "$tmp/crop.png" >/dev/null

cwebp -quiet -q 80 -resize 1200 0 "$tmp/crop.png" -o "$out/$slug-$kind.webp"
cwebp -quiet -q 78 -resize 800  0 "$tmp/crop.png" -o "$out/$slug-$kind-800.webp"
cwebp -quiet -q 76 -resize 480  0 "$tmp/crop.png" -o "$out/$slug-$kind-480.webp"

ls -la "$out/$slug-$kind"*.webp | awk '{printf "%8d  %s\n", $5, $9}'
