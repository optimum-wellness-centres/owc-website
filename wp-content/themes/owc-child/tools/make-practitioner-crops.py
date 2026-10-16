#!/usr/bin/env python3
"""
Builds the practitioner-card photos (see the practitioner grid module): every
published practitioner's featured photo, cropped to the same chest-up framing
at the card's 3:4 portrait ratio, written to images/practitioners/{attachment-id}.webp.

Framing, identical for every photo: head (crown to chin) = 31% of the frame
height, 10% of headroom above the crown, centred on the face. Head size comes
from the face box (practitioner-face-boxes.json, OpenCV Haar, hand-corrected
where it missed) and, on plain backgrounds, the real top of the head. Photos
already tighter than that can't be zoomed out, so they only lose surplus space
above the head. Photos with no box get one from Haar detection; add a manual box
to practitioner-face-boxes.json if it picks the wrong spot.

The card shows the file as-is (3:4, object-fit: cover). Without a file the card
falls back to the WordPress "large" image (full-length shots show their hips).

  python3 wp-content/themes/owc-child/tools/make-practitioner-crops.py MYSQL_BIN SOCKET [DBNAME]
Needs Pillow, numpy, opencv-python.
"""
import json, os, subprocess, sys
import numpy as np
from PIL import Image

HEAD_FRAC, TOP_MARGIN = 0.31, 0.10
mysql, sock = sys.argv[1], sys.argv[2]
db = sys.argv[3] if len(sys.argv) > 3 else 'local'
here = os.path.dirname(os.path.abspath(__file__))
out = os.path.join(here, '..', 'images', 'practitioners')
os.makedirs(out, exist_ok=True)
boxes = json.load(open(os.path.join(here, 'practitioner-face-boxes.json')))

sql = ("SELECT DISTINCT a.ID, m2.meta_value FROM wp_posts p "
       "JOIN wp_postmeta m ON m.post_id=p.ID AND m.meta_key='_thumbnail_id' "
       "JOIN wp_posts a ON a.ID=m.meta_value "
       "JOIN wp_postmeta m2 ON m2.post_id=a.ID AND m2.meta_key='_wp_attached_file' "
       "WHERE p.post_type='owc_practitioner' AND p.post_status='publish'")
rows = subprocess.run([mysql, '-uroot', '-proot', '-S', sock, db, '-N', '-B', '-e', sql],
                      capture_output=True, text=True).stdout.splitlines()

def flat(path):
    im = Image.open(path).convert('RGBA')
    bg = Image.new('RGBA', im.size, (255, 255, 255, 255)); bg.alpha_composite(im)
    return bg.convert('RGB')

def detect(im):
    import cv2
    g = cv2.equalizeHist(cv2.cvtColor(np.asarray(im), cv2.COLOR_RGB2GRAY))
    best = None
    for f in ('haarcascade_frontalface_default.xml', 'haarcascade_frontalface_alt2.xml'):
        c = cv2.CascadeClassifier(cv2.data.haarcascades + f)
        for b in c.detectMultiScale(g, 1.08, 5, minSize=(max(24, im.width // 40), max(24, im.height // 40))):
            if best is None or b[2] * b[3] > best[2] * best[3]:
                best = [int(v) for v in b]
        if best:
            break
    return best

def head_top(im, x, w):
    a = np.asarray(im).astype(int); H, W, _ = a.shape
    bgc = np.median(np.vstack([a[:6, :6].reshape(-1, 3), a[:6, -6:].reshape(-1, 3)]), axis=0)
    d = np.abs(a - bgc).sum(axis=2) > 60
    frac = d[:, max(0, int(x - 0.4 * w)):min(W, int(x + 1.4 * w))].mean(axis=1)
    r = np.where(frac > 0.06)[0]
    return (int(r[0]) if len(r) else None), d[:12].mean()

made = skipped = 0
for line in rows:
    att, rel = line.split('\t', 1)
    src = f'wp-content/uploads/{rel}'
    if not os.path.exists(src) or 'male.jpg' in rel:     # default avatar: leave to the placeholder
        continue
    im = flat(src); W, H = im.size
    box = boxes.get(att) or detect(im)
    if not box:
        print('no face found, skipped:', att, rel); skipped += 1; continue
    x, y, w, h = box
    ht, busy = head_top(im, x, w)
    if ht is not None and busy < 0.08 and 0.9 * (y - 0.35 * h) - 0.2 * h <= ht <= y and 1.05 <= ((y + h) - ht) / h <= 1.9:
        head_h, top = (y + h) - ht, ht
    else:
        head_h, top = 1.35 * h, y - 0.35 * h
    Hc = head_h / HEAD_FRAC; Wc = Hc * 0.75; cx = x + w / 2
    if Hc > H or Wc > W:
        t = min(max(0, top - TOP_MARGIN * Hc), H * 0.5)
        Hc = H - t; Wc = Hc * 0.75
        if Wc > W: Wc = W; Hc = Wc / 0.75
        t = min(t, H - Hc)
    else:
        t = min(max(top - TOP_MARGIN * Hc, 0), H - Hc)
    left = min(max(cx - Wc / 2, 0), W - Wc)
    c = im.crop((round(left), round(t), round(left + Wc), round(t + Hc)))
    if c.height > 960:
        c = c.resize((720, 960), Image.LANCZOS)
    c.save(os.path.join(out, f'{att}.webp'), 'WEBP', quality=82)
    made += 1
print('crops written:', made, 'skipped:', skipped)
