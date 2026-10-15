#!/usr/bin/env python3
"""
Builds web-sized WebP copies of the Careers event/team photos (see
includes/careers-page.php, OWC_CAREERS_GALLERY_IDS): images/careers/
event-{attachment-id}-720.webp for the hero collage and -1100.webp for the
slideshow. The originals are multi-megapixel JPEGs/PNGs (some PNGs are 700KB+
even at WordPress's mid sizes); these are ~40-120KB. Re-run after changing the
gallery ID list. Needs Pillow and the Local MySQL socket.

  python3 wp-content/themes/owc-child/tools/make-event-photos.py MYSQL_BIN SOCKET "2265,2736,..." [DBNAME]
"""
import os, subprocess, sys
from PIL import Image

mysql, sock, ids = sys.argv[1], sys.argv[2], sys.argv[3]
db = sys.argv[4] if len(sys.argv) > 4 else 'local'
out = 'wp-content/themes/owc-child/images/careers'
os.makedirs(out, exist_ok=True)
sql = f"SELECT post_id, meta_value FROM wp_postmeta WHERE meta_key='_wp_attached_file' AND post_id IN ({ids})"
for line in subprocess.run([mysql, '-uroot', '-proot', '-S', sock, db, '-N', '-B', '-e', sql],
                           capture_output=True, text=True).stdout.splitlines():
    att, rel = line.split('\t', 1)
    src = f'wp-content/uploads/{rel}'
    im = Image.open(src).convert('RGBA')
    bg = Image.new('RGBA', im.size, (255, 255, 255, 255)); bg.alpha_composite(im); im = bg.convert('RGB')
    for w, q in ((720, 74), (1100, 76)):
        tw = min(w, im.width)
        im.resize((tw, round(im.height * tw / im.width)), Image.LANCZOS).save(f'{out}/event-{att}-{w}.webp', 'WEBP', quality=q)
    print(att, im.size)
