#!/bin/zsh
# Rebuilds videos/hero-5-get-back.mp4 (+ poster): ~3.6s from each of three Adobe Stock clips,
# crossfaded 0.6s, 1920x1080 @24fps, light denoise (grain is expensive), no audio, faststart.
# Usage: tools/make-hero-getback.sh <dogs.mp4> <bike.mp4> <basketball.mp4>
set -e
A=$1; B=$2; C=$3; OUT="$(dirname $0)/../videos"
F="scale=1920:1080:force_original_aspect_ratio=increase:flags=lanczos,crop=1920:1080,fps=24,hqdn3d=2:1.5:4:3,format=yuv420p,setsar=1"
ffmpeg -y -ss 6 -t 3.6 -i "$A" -ss 3 -t 3.6 -i "$B" -ss 2 -t 3.6 -i "$C" \
  -filter_complex "[0:v]${F}[a];[1:v]${F}[b];[2:v]${F}[c];[a][b]xfade=transition=fade:duration=0.6:offset=3.0[ab];[ab][c]xfade=transition=fade:duration=0.6:offset=6.0,format=yuv420p[v]" \
  -map "[v]" -an -c:v libx264 -preset veryslow -crf 34 -pix_fmt yuv420p -profile:v high -movflags +faststart "$OUT/hero-5-get-back.mp4"
ffmpeg -y -ss 1 -i "$OUT/hero-5-get-back.mp4" -frames:v 1 -vf scale=1280:-1 -q:v 9 "$OUT/hero-5-get-back-poster.jpg"
