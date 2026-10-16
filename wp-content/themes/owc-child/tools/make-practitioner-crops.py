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

Per-photo tweaks live in practitioner-crop-tweaks.json: "tighten" (extra zoom, e.g.
0.1 = head 10% larger in the frame, i.e. cropped in from the bottom), "match_group"
(attachment IDs framed with the same head size as the "match_head_frac_of" person),
"headroom" (override of the 10% space above the head, as a fraction of the frame; lower
puts the head higher in the card)
"head_top" (pixel row of the crown when the photo cuts the head off at the top, so the
tool knows the head is taller than what's visible; may be negative),
and "fade_top" (fraction of the photo height at the top that is faded into the background:
for a photo whose hair/head is cut off by the top edge, so the cut dissolves into the
plain headroom instead of showing a hard edge)
and "source" (use a different image file, path relative to the theme, for an attachment,
e.g. a replacement photo that isn't in the media library). On plain backgrounds the canvas is extended upward
with the background colour when a photo has no room for the headroom.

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

tweaks = json.load(open(os.path.join(here, 'practitioner-crop-tweaks.json')))
TIGHT, GROUP, SOURCE = tweaks.get('tighten', {}), set(tweaks.get('match_group', [])), tweaks.get('source', {})
HEADROOM = tweaks.get('headroom', {})
FADE_TOP = tweaks.get('fade_top', {})
HEAD_TOP = tweaks.get('head_top', {})
theme_dir = os.path.abspath(os.path.join(here, '..'))
site_root = os.path.abspath(os.path.join(here, '..', '..', '..', '..'))

def plain_bg(im):
    a = np.asarray(im).astype(int)
    corners = np.vstack([a[:8, :8].reshape(-1, 3), a[:8, -8:].reshape(-1, 3)])
    return (tuple(int(v) for v in np.median(corners, axis=0)) if corners.std(axis=0).max() < 12 else None)

def fade_top_edge(im, frac):
    a = np.asarray(im).astype(float); n = max(2, int(im.height * frac))
    bg = np.array(plain_bg(im) or (255, 255, 255), float)
    w = np.linspace(0.0, 1.0, n)[:, None, None]
    a[:n] = bg * (1 - w) + a[:n] * w
    return Image.fromarray(a.astype('uint8'))

def frame(im, att, box, head_frac):
    top_margin = HEADROOM.get(att, TOP_MARGIN)
    if att in FADE_TOP:
        im = fade_top_edge(im, FADE_TOP[att])
    """Returns (cropped image, effective head fraction)."""
    W, H = im.size
    x, y, w, h = box
    ht, busy = head_top(im, x, w)
    if ht is not None and busy < 0.08 and 0.9 * (y - 0.35 * h) - 0.2 * h <= ht <= y and 1.05 <= ((y + h) - ht) / h <= 1.9:
        head_h, top = (y + h) - ht, ht
    else:
        head_h, top = 1.35 * h, y - 0.35 * h
    if att in HEAD_TOP:                       # head cut off by the top edge: trust the stated crown row
        top = HEAD_TOP[att]; head_h = (y + h) - top
    Hc = head_h / head_frac; Wc = Hc * 0.75; cx = x + w / 2
    if Hc > H or Wc > W:                      # tighter than the target: only trim space above the head
        want = top_margin * Hc                # ...or, if there's too little headroom, add some (plain backgrounds)
        if top < 0.6 * want and plain_bg(im):
            t = top - want
            Hc = H - t; Wc = Hc * 0.75
            if Wc > W: Wc = W; Hc = Wc / 0.75
        else:
            t = min(max(0, top - want), H * 0.5)
            Hc = H - t; Wc = Hc * 0.75
            if Wc > W: Wc = W; Hc = Wc / 0.75
            t = min(t, H - Hc)
    else:
        t = min(top - top_margin * Hc, H - Hc)
    left = min(max(cx - Wc / 2, 0), W - Wc)
    bg = plain_bg(im) if t < 0 else None
    if t < 0 and bg:                          # no room above: extend the plain background upward
        pad = int(-t) + 1
        canvas = Image.new('RGB', (W, H + pad), bg); canvas.paste(im, (0, pad))
        im, t = canvas, t + pad
    else:
        t = max(t, 0)
    c = im.crop((round(left), round(t), round(left + Wc), round(t + Hc)))
    return c, head_h / Hc

def write(c, att):
    if c.height > 960:
        c = c.resize((720, 960), Image.LANCZOS)
    c.save(os.path.join(out, f'{att}.webp'), 'WEBP', quality=82)

def load_src(att, rel):
    path = os.path.join(theme_dir, SOURCE[att]) if att in SOURCE else os.path.join(site_root, 'wp-content', 'uploads', rel)
    return flat(path) if os.path.exists(path) else None

jobs = {}
for line in rows:
    att, rel = line.split('\t', 1)
    if 'male.jpg' in rel:                    # default avatar: leave to the placeholder
        continue
    jobs[att] = rel
for att in SOURCE:                           # replacement photos for attachments listed above
    jobs.setdefault(att, '')

ref_frac = None
ref_att = tweaks.get('match_head_frac_of_id')
if ref_att and ref_att in jobs:
    im = load_src(ref_att, jobs[ref_att])
    if im is not None and boxes.get(ref_att):
        ref_frac = frame(im, ref_att, boxes[ref_att], HEAD_FRAC)[1]

made = skipped = 0
for att, rel in jobs.items():
    im = load_src(att, rel)
    if im is None:
        continue
    box = detect(im) if att in SOURCE else (boxes.get(att) or detect(im))   # a replacement photo needs its own box
    if not box:
        print('no face found, skipped:', att, rel); skipped += 1; continue
    frac = HEAD_FRAC * (1 + TIGHT.get(att, 0))
    if att in GROUP and ref_frac:
        frac = ref_frac
    c, _ = frame(im, att, box, frac)
    write(c, att); made += 1
print('crops written:', made, 'skipped:', skipped, '| reference head fraction:', ref_frac)
