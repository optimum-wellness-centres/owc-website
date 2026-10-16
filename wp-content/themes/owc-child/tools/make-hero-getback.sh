#!/bin/zsh
# Rebuilds videos/hero-5-get-back.mp4 (+ poster): five 3s clips from three Adobe Stock files
# (dogs / bike / basketball, then a later dogs and basketball part), crossfaded 0.5s -> 13s loop.
# 1920x1080 @24fps, no denoise, no audio, slow x264. (720p/heavy denoise/psy tweaks got
# ~1.8MB but looked soft and smeary on desktop; denoising at all was dropped; AV1/VP9 weren't smaller at matching quality.)
# Usage: tools/make-hero-getback.sh <dogs.mp4> <bike.mp4> <basketball.mp4>
set -e
A=$1; B=$2; C=$3; OUT="$(dirname $0)/../videos"
F="scale=1920:1080:force_original_aspect_ratio=increase:flags=lanczos,crop=1920:1080,fps=24,format=yuv420p,setsar=1"
ffmpeg -y -ss 6 -t 3 -i "$A" -ss 3 -t 3 -i "$B" -ss 2 -t 3 -i "$C" -ss 10.5 -t 3 -i "$A" -ss 4.8 -t 3 -i "$C" \
  -filter_complex "[0:v]${F}[v0];[1:v]${F}[v1];[2:v]${F}[v2];[3:v]${F}[v3];[4:v]${F}[v4];[v0][v1]xfade=transition=fade:duration=0.5:offset=2.5[x1];[x1][v2]xfade=transition=fade:duration=0.5:offset=5.0[x2];[x2][v3]xfade=transition=fade:duration=0.5:offset=7.5[x3];[x3][v4]xfade=transition=fade:duration=0.5:offset=10.0,format=yuv420p[v]" \
  -map "[v]" -an -c:v libx264 -preset veryslow -crf 29 -g 240 -x264-params "ref=6:bframes=8:b-adapt=2" \
  -pix_fmt yuv420p -profile:v high -movflags +faststart "$OUT/hero-5-get-back.mp4"
ffmpeg -y -ss 1 -i "$OUT/hero-5-get-back.mp4" -frames:v 1 -q:v 7 "$OUT/hero-5-get-back-poster.jpg"
