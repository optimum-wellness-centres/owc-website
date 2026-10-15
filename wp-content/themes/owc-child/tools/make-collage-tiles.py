#!/usr/bin/env python3
"""
Builds small WebP tiles for the hero collage (see includes/collage-hero.php).

For every published practitioner's featured photo that has no
images/collage/{attachment-id}.webp yet, writes one: resized to 256px tall
(2x the 128px collage row, so it stays sharp on retina), WebP q78, transparent
PNGs flattened onto white. A hand-made face-centred crop already in that folder
is never overwritten. Without a tile the page falls back to WordPress's
"medium" image, which for PNG headshots is far heavier.

Usage (from the site root, needs Pillow and the Local MySQL socket):
  python3 wp-content/themes/owc-child/tools/make-collage-tiles.py MYSQL_BIN SOCKET [DBNAME]
"""
import os, subprocess, sys
from PIL import Image

mysql, sock = sys.argv[1], sys.argv[2]
db = sys.argv[3] if len(sys.argv) > 3 else 'local'
out = 'wp-content/themes/owc-child/images/collage'
os.makedirs(out, exist_ok=True)
sql = ("SELECT DISTINCT a.ID, m2.meta_value FROM wp_posts p "
       "JOIN wp_postmeta m ON m.post_id=p.ID AND m.meta_key='_thumbnail_id' "
       "JOIN wp_posts a ON a.ID=m.meta_value "
       "JOIN wp_postmeta m2 ON m2.post_id=a.ID AND m2.meta_key='_wp_attached_file' "
       "WHERE p.post_type='owc_practitioner' AND p.post_status='publish'")
rows = subprocess.run([mysql, '-uroot', '-proot', '-S', sock, db, '-N', '-B', '-e', sql],
                      capture_output=True, text=True).stdout.splitlines()
made = 0
for line in rows:
    if '\t' not in line:
        continue
    att, rel = line.split('\t', 1)
    dest = f'{out}/{att}.webp'
    src = f'wp-content/uploads/{rel}'
    if os.path.exists(dest) or not os.path.exists(src):
        continue
    im = Image.open(src).convert('RGBA')
    bg = Image.new('RGBA', im.size, (255, 255, 255, 255))
    bg.alpha_composite(im)
    im = bg.convert('RGB')
    h = min(256, im.height)
    im.resize((round(im.width * h / im.height), h), Image.LANCZOS).save(dest, 'WEBP', quality=78)
    made += 1
print('tiles written:', made)
