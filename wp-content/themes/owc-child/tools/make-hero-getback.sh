#!/bin/zsh
# Rebuilds videos/hero-5-get-back.mp4 (+ poster): six 3s clips from three Adobe Stock files
# (dogs / bike / basketball, then a later part of each), crossfaded 0.5s -> 15.5s loop, fits the
# hero's 16s slide interval. 1280x720 @24fps, denoised (grain is expensive to encode), no audio.
# Usage: tools/make-hero-getback.sh <dogs.mp4> <bike.mp4> <basketball.mp4>
set -e
A=$1; B=$2; C=$3; OUT="$(dirname $0)/../videos"
F="scale=1280:720:force_original_aspect_ratio=increase:flags=lanczos,crop=1280:720,fps=24,hqdn3d=5:4:7:6,format=yuv420p,setsar=1"
ffmpeg -y -ss 6 -t 3 -i "$A" -ss 3 -t 3 -i "$B" -ss 2 -t 3 -i "$C" -ss 10.5 -t 3 -i "$A" -ss 9 -t 3 -i "$B" -ss 4.8 -t 3 -i "$C" \
  -filter_complex "[0:v]${F}[v0];[1:v]${F}[v1];[2:v]${F}[v2];[3:v]${F}[v3];[4:v]${F}[v4];[5:v]${F}[v5];[v0][v1]xfade=transition=fade:duration=0.5:offset=2.5[x1];[x1][v2]xfade=transition=fade:duration=0.5:offset=5.0[x2];[x2][v3]xfade=transition=fade:duration=0.5:offset=7.5[x3];[x3][v4]xfade=transition=fade:duration=0.5:offset=10.0[x4];[x4][v5]xfade=transition=fade:duration=0.5:offset=12.5,format=yuv420p[v]" \
  -map "[v]" -an -c:v libx264 -preset slow -crf 30 -pix_fmt yuv420p -profile:v high -movflags +faststart "$OUT/hero-5-get-back.mp4"
ffmpeg -y -ss 1 -i "$OUT/hero-5-get-back.mp4" -frames:v 1 -q:v 7 "$OUT/hero-5-get-back-poster.jpg"
