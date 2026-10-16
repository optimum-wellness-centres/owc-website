#!/bin/zsh
# Rebuilds videos/hero-5-get-back.mp4 (+ poster): three 4.2s clips from three Adobe Stock files
# (dogs / bike / basketball), crossfaded 0.5s -> ~11.6s loop. 1280x720 @24fps, NO denoise (it
# smeared the grass/fur), no audio, slow x264. CRF=<n> overrides the quality (default 27).
# Usage: [CRF=27] tools/make-hero-getback.sh <dogs.mp4> <bike.mp4> <basketball.mp4>
set -e
A=$1; B=$2; C=$3; OUT="$(dirname $0)/../videos"
F="scale=1280:720:force_original_aspect_ratio=increase:flags=lanczos,crop=1280:720,fps=24,format=yuv420p,setsar=1"
ffmpeg -y -ss 6 -t 4.2 -i "$A" -ss 3 -t 4.2 -i "$B" -ss 2 -t 4.2 -i "$C" \
  -filter_complex "[0:v]${F}[v0];[1:v]${F}[v1];[2:v]${F}[v2];[v0][v1]xfade=transition=fade:duration=0.5:offset=3.7[x1];[x1][v2]xfade=transition=fade:duration=0.5:offset=7.4,format=yuv420p[v]" \
  -map "[v]" -an -c:v libx264 -preset veryslow -crf ${CRF:-27} -g 240 -x264-params "ref=6:bframes=8:b-adapt=2" \
  -pix_fmt yuv420p -profile:v high -movflags +faststart "$OUT/hero-5-get-back.mp4"
ffmpeg -y -ss 1 -i "$OUT/hero-5-get-back.mp4" -frames:v 1 -q:v 7 "$OUT/hero-5-get-back-poster.jpg"
