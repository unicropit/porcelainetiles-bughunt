#!/usr/bin/env python3
"""Builds database/data/catalog.json and assets/tiles/porcious/*.webp from the Porcious catalogue PDF page images.

Usage: extract the page JPEGs (p05.jpeg … p48.jpeg) from the PDF, then run
    python3 database/tools/gen_porcious.py . /path/to/pages
Needs: pip install pymupdf pillow numpy opencv-python-headless
"""
import json, os, re, sys
import cv2, numpy as np
from PIL import Image

ROOT = sys.argv[1]
PAGES = sys.argv[2]                      # folder with p05.jpeg … (extracted page images)
IMG_DIR = 'assets/tiles/porcious'
os.makedirs(os.path.join(ROOT, IMG_DIR), exist_ok=True)

def slugify(s):
    return re.sub(r'[^a-z0-9]+', '-', s.lower().replace('×', 'x')).strip('-')

def page(n):
    return os.path.join(PAGES, f'p{n:02d}.jpeg')

def detect_faces(n, half, min_side=150):
    im = cv2.imread(page(n)); h, w = im.shape[:2]
    x0 = 0 if half == 'L' else w // 2
    g = cv2.cvtColor(im[:, x0:x0 + w // 2], cv2.COLOR_BGR2GRAY)
    m = (g < 244).astype(np.uint8) * 255
    k, _, stats, _ = cv2.connectedComponentsWithStats(m, 8)
    out = []
    for i in range(1, k):
        x, y, bw, bh, _a = stats[i]
        if bw >= min_side and bh >= min_side and bw < w // 2 * 0.9 and y > 150 and y + bh < h - 150:
            out.append((x + x0, y, bw, bh))
    # drop blobs that sit inside another face (a vein of a light tile can form its own blob)
    out = [r for r in out if not any(o is not r and o[0] <= r[0] and o[1] <= r[1] and o[0] + o[2] >= r[0] + r[2] and o[1] + o[3] >= r[1] + r[3] for o in out)]
    out.sort(key=lambda r: (r[1] // 60, r[0]))
    return out

def save(img, name, max_side, quality):
    img = img.convert('RGB')
    wdt, hgt = img.size
    scale = min(1.0, max_side / max(wdt, hgt))
    if max(wdt, hgt) < 600:                       # small faces: upscale gently so they don't look pixelated
        scale = 600 / max(wdt, hgt)
    if scale != 1.0:
        img = img.resize((round(wdt * scale), round(hgt * scale)), Image.LANCZOS)
    path = f'{IMG_DIR}/{name}.webp'
    img.save(os.path.join(ROOT, path), 'WEBP', quality=quality, method=6)
    return path

def trim(img, thresh=245):
    a = np.asarray(img.convert('L'))
    mask = a < thresh
    rows, cols = np.where(mask.any(1))[0], np.where(mask.any(0))[0]
    if len(rows) == 0:
        return img
    return img.crop((cols[0], rows[0], cols[-1] + 1, rows[-1] + 1))

def room(n, part):
    im = Image.open(page(n)); w, h = im.size
    if part == 'R':
        box = (w // 2, 0, w, h)
    else:                                          # full-width photo: the longest band of mostly non-white rows / columns
        g = np.asarray(im.convert('L'))
        def band(frac, t=0.3):
            best, start, run = (0, 0), None, 0
            for i, v in enumerate(list(frac > t) + [False]):
                if v and start is None:
                    start = i
                if not v and start is not None:
                    if i - start > best[1] - best[0]:
                        best = (start, i)
                    start = None
            return best
        y0, y1 = band((g < 244).mean(1))
        cols = (g[y0:y1] < 244).mean(0)
        cols[:15] = 0; cols[-15:] = 0                  # the page's own edge lines
        on = np.where(cols > 0.3)[0]
        x0, x1 = int(on[0]), int(on[-1]) + 1
        return im.crop((x0 + 2, y0 + 2, x1 - 2, y1 - 2))
    return trim(im.crop(box))

# ---------------------------------------------------------------------------------------------------------------------
# The catalogue. faces: [(page, half, size)], rooms: [(page, 'R'|'F')]
GLOSSY = 'polished-glazed-vitrified-tiles'
MATT = 'glazed-vitrified-tiles'
MOSAIC = 'porcelain-mosaic-tiles'
S60 = '600 × 600 mm'; S120 = '600 × 1200 mm'; S36 = '300 × 600 mm'; SMO = '303 × 303 mm mosaic (48 × 48 mm chips)'
LIVING = 'Living room, Bedroom, Lobby, Hotel, Showroom, Office'

D = []
def add(cat, name, finish, sizes, surfaces, faces, rooms, note, apps=LIVING, featured=False, faces_count=None):
    D.append(dict(cat=cat, name=name, finish=finish, sizes=sizes, surfaces=surfaces, faces=faces, rooms=rooms, note=note, apps=apps, featured=featured, faces_count=faces_count))

add(GLOSSY, 'Statuario Dallas Gold', 'glossy', [S120, S60], {S120: 'Glossy / Polished', S60: 'Glossy / Polished & Matt (R9)'},
    [(5, 'R', S120), (5, 'L', S60)], [(6, 'F')], 'a white Statuario marble look with soft gold-beige veins', featured=True, faces_count={S120: 5, S60: 5})
add(GLOSSY, 'Statuario Dallas Silver', 'glossy', [S120, S60, S36, SMO],
    {S120: 'Glossy / Polished & Silk Satin', S60: 'Glossy / Polished & Matt (R9)', S36: 'Glossy / Polished & Matt (R9)', SMO: 'Glossy / Polished'},
    [(8, 'L', S120), (7, 'L', S60), (9, 'L', S36), (9, 'R', SMO)], [(8, 'R'), (7, 'R')], 'a white Statuario marble look with soft grey veins',
    'Living room, Bedroom, Bathroom, Kitchen, Lobby, Hotel', featured=True, faces_count={S120: 5, S60: 5, S36: 12, SMO: 30})
add(GLOSSY, 'Carrara Italian', 'glossy', [S120, S60, S36], {S120: 'Glossy / Polished & DG Matt', S60: 'Glossy / Polished', S36: 'Glossy / Polished'},
    [(12, 'L', S120), (11, 'L', S60), (11, 'R', S36)], [(12, 'R')], 'a classic Italian Carrara marble look: white background with bold grey veins', featured=True, faces_count={S120: 5, S60: 5, S36: 6})
add(GLOSSY, 'Vetro Onice', 'glossy', [S120, S60, S36], {S120: 'Glossy / Polished', S60: 'Glossy / Polished & Matt (R9)', S36: 'Glossy / Polished'},
    [(14, 'L', S120), (13, 'L', S60), (13, 'R', S36)], [(14, 'R')], 'a soft white onyx look with pale grey clouding', 'Living room, Bedroom, Bathroom, Lobby, Hotel', faces_count={S120: 10, S60: 10, S36: 11})
add(GLOSSY, 'Onyx Polo Beige', 'glossy', [S120], {S120: 'Glossy / Polished'}, [(15, 'L', S120)], [(15, 'R')],
    'a warm ivory onyx look with beige and caramel veins', 'Living room, Kitchen, Lobby, Hotel, Showroom', faces_count={S120: 6})
add(GLOSSY, 'Calacatta Diamond', 'glossy', [S60], {S60: 'Glossy / Polished'}, [(16, 'L', S60)], [(16, 'R')],
    'a white Calacatta marble look with bold gold and grey veins', faces_count={S60: 7})
add(GLOSSY, 'Super White', 'glossy', [S120, S60], {S120: 'High gloss / Polished', S60: 'High gloss / Polished'}, [(17, 'L', S120), (18, 'L', S60)], [(17, 'R'), (18, 'R')],
    'a plain, bright white high gloss tile', 'Kitchen, Living room, Office, Showroom, Hospital, School', faces_count={S120: 1, S60: 1})
add(GLOSSY, 'Clover Gold', 'glossy', [S120], {S120: 'Glossy / Polished'}, [(19, 'L', S120)], [(19, 'R')], 'a white marble look with grey clouds and bright gold veins', featured=True, faces_count={S120: 5})
add(GLOSSY, 'Livana Grey', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(20, 'L', S120)], [(20, 'R')], 'a white marble look with dramatic grey veins and fine gold lines', 'Living room, Lobby, Café, Office, Showroom', faces_count={S120: 3})
add(GLOSSY, 'Daisy Gold', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(21, 'L', S120)], [(21, 'R')], 'a cool blue-grey marble look with rich gold veins', 'Bathroom, Living room, Lobby, Hotel', faces_count={S120: 4})
add(GLOSSY, 'Cloudy White', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(22, 'L', S120)], [(22, 'R')], 'a white background with smoky grey and black veins', faces_count={S120: 5})
add(GLOSSY, 'BM Laurent Black', 'glossy', [S120], {S120: 'High gloss / Book match'}, [(23, 'L', S120)], [(23, 'R')],
    'a black marble look with gold and white veins, designed as a book-match that forms a diamond pattern across tiles', 'Feature wall, Lobby, Living room, Hotel, Showroom', featured=True, faces_count={S120: 5})
add(GLOSSY, 'Taj Mahal Natural-EDL', 'glossy', [S120], {S120: 'Glossy / Polished'}, [(24, 'L', S120)], [(24, 'R')], 'a warm beige quartzite look with soft golden veining', 'Bathroom, Living room, Bedroom, Hotel', faces_count={S120: 7})
add(GLOSSY, 'Taj Mahal Dove-EDL', 'glossy', [S120], {S120: 'Glossy / Polished'}, [(25, 'L', S120)], [(25, 'R')], 'a soft dove-grey and white quartzite look', 'Bathroom, Living room, Bedroom, Hotel', faces_count={S120: 7})
add(GLOSSY, 'Picaso Silver', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(26, 'L', S120)], [(26, 'R')], 'a silver-grey natural stone look with white and light gold veins', faces_count={S120: 5})
add(GLOSSY, 'Picaso Gold', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(27, 'L', S120)], [(27, 'R')], 'an ivory-grey natural stone look with rust-gold veins', faces_count={S120: 5})
add(GLOSSY, 'Robins Torque', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(28, 'L', S120)], [(28, 'R')], 'a turquoise-blue onyx look with red-brown veins', 'Feature wall, Bathroom, Lobby, Hotel, Restaurant', faces_count={S120: 4})
add(GLOSSY, 'Jeff Lewis Black', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(29, 'L', S120)], [(30, 'F')], 'a deep black background with thin white and copper lines', 'Lobby, Office, Living room, Showroom, Hotel', featured=True, faces_count={S120: 4})
add(GLOSSY, 'Jeff Lewis White', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(29, 'R', S120)], [(30, 'F')], 'a white background with thin copper and dark lines', 'Lobby, Office, Living room, Showroom, Hotel', faces_count={S120: 4})
add(GLOSSY, 'Leon Marquina Black', 'glossy', [S120], {S120: 'High gloss / Polished'}, [(31, 'L', S120)], [(31, 'R')], 'a black Marquina marble look with crisp white veins', 'Feature wall, Dining, Living room, Lobby, Hotel', faces_count={S120: 5})

add(MATT, 'Parker Nero', 'carving', [S120], {S120: 'Matt with carving'}, [(32, 'L', S120)], [(32, 'R')], 'a dark charcoal concrete look with a weathered, metallic texture', 'Living room, Bathroom, Office, Restaurant, Retail store', faces_count={S120: 4})
add(MATT, 'Parker Gris', 'carving', [S120], {S120: 'Matt with carving'}, [(33, 'L', S120)], [(33, 'R')], 'a light grey concrete look with a weathered texture', 'Bedroom, Living room, Office, Restaurant, Retail store', faces_count={S120: 4})
add(MATT, 'Parker Crema', 'carving', [S120], {S120: 'Matt with carving'}, [(34, 'L', S120)], [(34, 'R')], 'a warm cream concrete look with a weathered texture', 'Kitchen, Living room, Office, Café, Retail store', faces_count={S120: 4})
add(MATT, 'Stucco Grey', 'matt', [S120, S60, S36], {S120: 'Matt (R9)', S60: 'Matt (R9)', S36: 'Matt (R9)'},
    [(35, 'R', S120), (35, 'L', S60), (37, 'L', S36)], [(36, 'F'), (37, 'R')], 'a light grey cement look', 'Terrace, Balcony, Bathroom, Kitchen, Living room, Office', featured=True, faces_count={S120: 4, S60: 7, S36: 10})
add(MATT, 'Stucco Charcoal', 'matt', [S120, S60], {S120: 'Matt (R9)', S60: 'Matt (R9)'}, [(39, 'L', S120), (38, 'L', S60)], [(39, 'R'), (38, 'R')],
    'a dark grey cement look', 'Restaurant, Café, Bathroom, Office, Retail store', faces_count={S120: 4, S60: 7})
add(MATT, 'Stucco Beige', 'matt', [S60], {S60: 'Matt (R9)'}, [(40, 'L', S60)], [(40, 'R')], 'a warm beige cement look', 'Dining, Living room, Kitchen, Restaurant, Office', faces_count={S60: 8})
add(MATT, 'Nordic Grey', 'matt', [S120], {S120: 'Matt'}, [(41, 'L', S120)], [(41, 'R')], 'a grey stone look with fine white veins', 'Office, Living room, Retail store, School, Hospital', faces_count={S120: 5})
add(MATT, 'Marine Black', 'matt', [S120], {S120: 'Matt'}, [(42, 'L', S120)], [(42, 'R')], 'a black marble look with white veins in a soft matt finish', 'Bedroom, Feature wall, Living room, Lobby', faces_count={S120: 8})
add(MATT, 'Statuario Ripon-EDL', 'matt', [S36], {S36: 'Matt'}, [(10, 'L', S36)], [(10, 'R')], 'a white Statuario look with fine grey veins, made for walls', 'Bathroom wall, Kitchen wall, Toilet, Utility', faces_count={S36: 4})

# Mosaics: one product per colour. (page, which chip on the page 0=left 1=right, room page or None)
MOS = [
    ('Penny Round Rimmed Mosaic White', None, 43, 0, None, 'Glossy', '294 × 313 mm sheet (19 mm penny rounds)', '19 mm', 'white penny rounds with a dark rim'),
    ('Penny Round Rimmed Mosaic Black', None, 43, 1, 43, 'Glossy', '294 × 313 mm sheet (19 mm penny rounds)', '19 mm', 'black penny rounds with a light rim'),
    ('Penny Round Mosaic White', 'M1451', 44, 0, 44, 'Matt', '294 × 313 mm sheet (19 mm penny rounds)', '19 mm', 'plain white penny rounds'),
    ('Penny Round Mosaic Black', 'M1449', 44, 1, None, 'Matt', '294 × 313 mm sheet (19 mm penny rounds)', '19 mm', 'plain black penny rounds'),
    ('Hexagon 2" Mosaic White', 'M1751', 45, 0, 45, 'Matt', '277 × 322 mm sheet (2" hexagons)', '51 × 59 mm', 'white 2-inch hexagons'),
    ('Hexagon 2" Mosaic Black', 'M1749', 45, 1, None, 'Matt', '277 × 322 mm sheet (2" hexagons)', '51 × 59 mm', 'black 2-inch hexagons'),
    ('Hexagon 1" Mosaic White', 'M1651', 46, 0, None, 'Matt', '255 × 295 mm sheet (1" hexagons)', '23 × 25 mm', 'white 1-inch hexagons'),
    ('Hexagon 1" Mosaic Black', 'M1649', 46, 1, 46, 'Matt', '255 × 295 mm sheet (1" hexagons)', '23 × 25 mm', 'black 1-inch hexagons'),
    ('Square Mosaic 48 mm White', 'M0251', 47, 0, 47, 'Matt', '303 × 303 mm sheet (48 × 48 mm squares)', '48 × 48 mm', 'white 48 mm squares'),
    ('Square Mosaic 48 mm Black', 'M0249', 47, 1, None, 'Matt', '303 × 303 mm sheet (48 × 48 mm squares)', '48 × 48 mm', 'black 48 mm squares'),
]

# Packing (catalogue page "Packing details")
PACK = {
    S36: (8, '1.44', '15.50', 28), S60: (4, '1.44', '15.50', 28), S120: (2, '1.44', '15.50', 28), SMO: (13, '1.20', '12.92', 22),
    '294 × 313 mm sheet (19 mm penny rounds)': (20, '1.84', '19.81', 20),
    '277 × 322 mm sheet (2" hexagons)': (20, '1.78', '19.16', 22),
    '255 × 295 mm sheet (1" hexagons)': (20, '1.50', '16.15', 17),
    '303 × 303 mm sheet (48 × 48 mm squares)': (20, '1.84', '19.81', 21),
}

SPECS = [  # catalogue "technical characteristics" (value measured / required by ISO 13006 group BIa)
    ('Body', 'Glazed porcelain (ISO 13006 / EN 14411, group BIa)'),
    ('Water absorption', '< 0.05% (standard < 0.5%, ISO 10545-3)'),
    ('Breaking strength', '> 1800 N (standard > 1300 N, ISO 10545-4)'),
    ('Modulus of rupture', '> 40 N/mm² (standard > 35, ISO 10545-4)'),
    ('Surface abrasion', 'PEI 4, 2100 revolutions (EN 154)'),
    ('Scratch hardness', 'Mohs 5 (EN 101)'),
    ('Stain resistance', 'Class 5 (ISO 10545-14)'),
    ('Chemical resistance', 'No damage (ISO 10545-13)'),
    ('Frost & thermal shock', 'Pass (ISO 10545-12 / 10545-9)'),
    ('Slip resistance (COF)', '> 0.40 dry (ISO 10545-17)'),
    ('Reaction to fire', 'Class A1'),
    ('Size deviation', '± 0.1% length and width, ± 0.1% straightness (ISO 10545-2)'),
]
GLOSS_ROW = ('Glossiness', '> 92 GU (gloss meter 60°)')

INSTALL_FLOOR = [
    ('Prepare the base', 'Level, clean and cure the screed. Check it is flat within 3 mm under a 2 m straight edge.'),
    ('Use tile adhesive', 'Porcelain absorbs almost no water, so fix it with a polymer-modified C2 adhesive, not cement slurry. Back-butter 600 × 1200 mm tiles.'),
    ('Keep 1–2 mm joints', 'Use spacers and a levelling system. Mix tiles from several boxes so the different faces spread naturally.'),
    ('Grout and clean', 'Grout after 24 hours and clean residue within 30 minutes with a damp sponge. Cut wet, never dry, and drill with diamond drills.'),
]
INSTALL_WALL = [
    ('Prepare the wall', 'Plaster must be sound, dry and in plumb. Remove dust, paint and loose material.'),
    ('Fix with adhesive', 'Use a C1/C2 tile adhesive with a notched trowel. Start from a straight batten above the skirting level.'),
    ('Mix the faces', 'Open several boxes at a time and mix the tiles so the faces are spread naturally.'),
    ('Grout and clean', 'Fill the joints with water-resistant grout and wipe the surface clean the same day.'),
]
INSTALL_MOSAIC = [
    ('Prepare the surface', 'The wall or floor must be flat, dry and clean. Mosaics show every bump, so level it first.'),
    ('Spread adhesive thinly', 'Use a white C2 adhesive with a small notched trowel (4–6 mm) so it does not squeeze through the joints.'),
    ('Place the sheets', 'Press each sheet in with a rubber float and keep the same joint width between sheets as inside them.'),
    ('Grout and clean', 'Grout with a fine-joint or epoxy grout and wipe diagonally with a damp sponge.'),
]

FAQ_COMMON = [
    ('What is the minimum order quantity?', 'It depends on the design and size. Tell us the area you need and our team will confirm stock, the minimum order and the delivery date.'),
    ('Can I see samples first?', 'Yes. Ask for samples or a video call so you can check the shade, finish and faces before you order.'),
    ('How do I get the price?', 'Send an inquiry with the design, size and approximate area in sq ft or sq m. We reply with a price and freight to your city.'),
]
FAQ_BY_CAT = {
    GLOSSY: [('Are glossy tiles slippery?', 'High gloss tiles are meant for dry indoor areas such as living rooms, bedrooms and lobbies. For bathrooms, kitchens and outdoor areas choose a matt (R9) or carving finish.')],
    MATT: [('What does Matt (R9) mean?', 'R9 is a slip-resistance class. The matt surface gives more grip than polished tiles and hides footprints and small scratches, so it suits kitchens, bathrooms and busy floors.')],
    MOSAIC: [('Where are porcelain mosaics used?', 'On bathroom and kitchen walls, shower floors, backsplashes, niches and feature walls. The mesh-backed sheets make small tiles quick to lay.')],
}
BENEFITS = [
    ('Almost no water absorption', 'Below 0.05%, so tiles do not stain, crack or grow fungus in humid rooms.'),
    ('Very strong', 'Breaking strength above 1800 N and PEI 4 abrasion resistance for homes and busy floors.'),
    ('Precise size', 'Deviation of only ± 0.1% for narrow joints and a seamless look.'),
    ('Random faces', 'Several different faces per design, so large areas look natural.'),
    ('Low maintenance', 'Wipe with a mop and neutral cleaner. Stain resistance class 5; no polishing or sealing.'),
    ('Eco friendly', 'Porcelain is inert, long-lasting and fire class A1.'),
]

CATS = [
    dict(slug=GLOSSY, name='Polished Glazed Vitrified Tiles (PGVT)', icon='spark',
         blurb='High gloss glazed porcelain in marble, onyx and stone designs: 600×1200 and 600×600 mm.',
         meta_title='PGVT Tiles | High Gloss Glazed Porcelain Floor & Wall Tiles',
         meta_description='High gloss glazed porcelain (PGVT) tiles in marble, onyx and stone designs, 600×1200 and 600×600 mm. Water absorption < 0.05%. Get a price.',
         description='<h2>High gloss glazed porcelain tiles</h2><p>Glossy glazed porcelain tiles have a digitally printed glaze polished to a mirror finish. They give living rooms, lobbies, showrooms and hotels the look of natural marble and onyx, with water absorption below 0.05% and breaking strength above 1800 N.</p><p>Most designs come in 600 × 1200 mm, several also in 600 × 600 and 300 × 600 mm, each with several random faces so large floors look natural. Ask for samples and a price for your city.</p>'),
    dict(slug=MATT, name='Glazed Vitrified Tiles (GVT)', icon='layers',
         blurb='Matt (R9) and carving finish porcelain in cement, concrete and stone looks.',
         meta_title='GVT Tiles | Matt & Carving Glazed Porcelain Tiles',
         meta_description='Matt (R9) and carving finish glazed porcelain tiles in cement, concrete and stone looks, 600×1200, 600×600 and 300×600 mm. Get a price.',
         description='<h2>Matt and carving finish porcelain tiles</h2><p>Matt glazed porcelain tiles have an unpolished surface that gives more grip (R9), hides footprints and feels warm underfoot. Carving finishes add a light texture. They suit kitchens, bathrooms, terraces, offices, restaurants and shops.</p><p>Choose from cement (Stucco), weathered concrete (Parker) and stone looks in 600 × 1200, 600 × 600 and 300 × 600 mm.</p>'),
    dict(slug=MOSAIC, name='Porcelain Mosaic Tiles', icon='grid',
         blurb='Penny round, hexagon and square porcelain mosaics on mesh sheets, in white and black.',
         meta_title='Porcelain Mosaic Tiles | Penny Round, Hexagon & Square',
         meta_description='Porcelain mosaic tiles on mesh sheets: 19 mm penny rounds, 1" and 2" hexagons and 48 mm squares in white and black, glossy or matt. Get a price.',
         description='<h2>Porcelain mosaic tiles</h2><p>Porcelain mosaics come on mesh-backed sheets, so small tiles are quick to lay on bathroom and kitchen walls, shower floors, backsplashes and feature walls. Choose 19 mm penny rounds (plain or rimmed), 1-inch and 2-inch hexagons or 48 mm squares, in white and black.</p>'),
]
CAT_BY = {c['slug']: c for c in CATS}
KIND = {GLOSSY: 'high gloss glazed porcelain tile', MATT: 'matt glazed porcelain tile', MOSAIC: 'porcelain mosaic'}
FINISH = {'glossy': 'High Gloss', 'matt': 'Matt', 'carving': 'Carving'}
TERM = {GLOSSY: 'PGVT Tiles', MATT: 'GVT Tiles', MOSAIC: 'Mosaic Tiles'}

products = []
report = []

def build_images(slug, name, faces, rooms, first_size):
    """Returns main image and gallery. Faces of the first (main) size first, then rooms, then other faces."""
    main_faces, other_faces, room_paths = [], [], []
    for (pg, half, size) in faces:
        rects = detect_faces(pg, half)
        report.append((slug, pg, half, size, len(rects)))
        im = Image.open(page(pg))
        for i, (x, y, w, h) in enumerate(rects):
            crop = im.crop((x + 3, y + 3, x + w - 3, y + h - 3))
            label = slugify(size.split(' mosaic')[0].replace(' mm', ''))
            path = save(crop, f'{slug}-{label}-{i + 1}', 900, 82)
            (main_faces if size == first_size else other_faces).append({'path': path, 'alt': f'{name} {size} — face {i + 1}'})
    for j, (pg, part) in enumerate(rooms):
        path = save(room(pg, part), f'{slug}-room-{j + 1}', 1600, 78)
        room_paths.append({'path': path, 'alt': f'{name} tiles laid in a room'})
    main = main_faces[0]['path']
    gallery = room_paths + main_faces[1:] + other_faces
    if slug == 'super-white':
        main, gallery = room_paths[0]['path'], room_paths[1:] + main_faces + other_faces
    return main, gallery[:10], room_paths

def product_texts(p, slug, kind, finish, sizes, surfaces, apps, faces_count, cat_slug, install, extra_specs):
    name = p['name']
    size_list = ', '.join(sizes)
    main = sizes[0]
    pcs, sqm, sqft, kg = PACK[main]
    faces_txt = ', '.join(f'{n} in {s.split(" (")[0]}' for s, n in faces_count.items()) if faces_count else ''
    short = f"{name} is a {kind} with {p['note']}. Sizes: {size_list}."
    rows = [('Sizes', size_list)] + [(f'Surface – {s.split(" (")[0]}', v) for s, v in surfaces.items()]
    if faces_count and max(faces_count.values()) > 1:
        rows.append(('Design faces', faces_txt))
    rows += extra_specs
    composition = '<table><tbody>' + ''.join(f'<tr><th>{k}</th><td>{v}</td></tr>' for k, v in rows) + '</tbody></table>'
    unit = 'sheets' if cat_slug == MOSAIC else 'tiles'
    composition += ('<h3>Packing</h3><table><thead><tr><th>Size</th><th>' + unit.capitalize() + ' / box</th><th>Coverage / box</th><th>Weight / box</th></tr></thead><tbody>'
                    + ''.join(f'<tr><td>{s}</td><td>{PACK[s][0]}</td><td>{PACK[s][1]} sq m ({PACK[s][2]} sq ft)</td><td>{PACK[s][3]} kg</td></tr>' for s in sizes) + '</tbody></table>')
    dosage = '<ol>' + ''.join(f'<li><strong>{t}.</strong> {d}</li>' for t, d in install) + '</ol><p><strong>Care:</strong> clean with water and a neutral pH cleaner. Avoid acid and wax-based products.</p>'
    app_list = [a.strip() for a in apps.split(',')]
    desc = (f"<p><strong>{name}</strong> is a {kind} with {p['note']}."
            + (f" It comes with several random faces ({faces_txt}), so large areas look natural." if faces_count and max(faces_count.values()) > 1 else '') + '</p>'
            + f"<h3>Sizes and surfaces</h3><ul>" + ''.join(f'<li><strong>{s}</strong> — {v}</li>' for s, v in surfaces.items()) + '</ul>'
            + f"<h3>Where to use it</h3><p>Recommended for {', '.join(a.lower() for a in app_list[:-1])} and {app_list[-1].lower()}.</p>"
            + '<h3>Why buyers choose it</h3><ul>' + ''.join(f'<li><strong>{t}</strong> — {d}</li>' for t, d in BENEFITS[:4]) + '</ul>'
            + f"<p>Send an inquiry for the price, stock and samples of {name}.</p>")
    faqs = [{'q': f'What sizes is {name} available in?', 'a': f"{name} is available in {size_list}. A box of {main} holds {pcs} {unit} covering {sqm} sq m ({sqft} sq ft)."}]
    faqs += [{'q': q, 'a': a} for q, a in FAQ_BY_CAT[cat_slug] + FAQ_COMMON]
    return short, composition, dosage, desc, faqs, app_list, (pcs, sqm, sqft, kg)

idx = 0
for p in D:
    idx += 1
    slug = slugify(p['name'])
    cat = p['cat']
    kind = KIND[cat] if p['finish'] != 'carving' else 'carving finish glazed porcelain tile'
    finish = FINISH[p['finish']]
    install = INSTALL_WALL if 'wall' in p['apps'].lower().split(',')[0] else INSTALL_FLOOR
    extra = SPECS + ([GLOSS_ROW] if p['finish'] == 'glossy' else [])
    main_img, gallery, rooms = build_images(slug, p['name'], p['faces'], p['rooms'], p['sizes'][0])
    short, composition, dosage, desc, faqs, apps, (pcs, sqm, sqft, kg) = product_texts(p, slug, kind, finish, p['sizes'], p['surfaces'], p['apps'], p['faces_count'], cat, install, extra)
    main = p['sizes'][0]
    dims = re.findall(r'\d+', main)[:2]
    code = ''.join(w[0] for w in re.findall(r'[A-Za-z]+', p['name']))[:4].upper()
    sections = {
        'hero_badge': CAT_BY[cat]['name'].split(' (')[0],
        'hero_description': short,
        'hero_stat1_value': ' × '.join(dims), 'hero_stat1_label': 'Size (mm)',
        'hero_stat2_value': '< 0.05%', 'hero_stat2_label': 'Water absorption',
        'hero_stat3_value': '> 1800 N', 'hero_stat3_label': 'Breaking strength',
        'hero_badge_left': finish,
        'hero_badge_right': 'Glazed porcelain',
        'kb_section_badge': 'Why ' + p['name'],
        'kb_section_title': 'Built for floors and walls that last',
        'ud_section_badge': 'Installation',
        'ud_section_title': f"How to install {p['name']}",
        'ud_dosage_badge': 'Coverage per box',
        'ud_dosage_value': sqm, 'ud_dosage_unit': 'sq m',
        'ud_dosage_sublabel': f"{pcs} tiles of {main} ({sqft} sq ft)",
        'ud_protip_text': 'Order 5–10% extra for cutting and future repairs, and take the full quantity from one batch so the shade matches.',
        'ud_ideal_for': ', '.join(apps),
        'dl_section_badge': 'Product resources',
        'dl_section_title': 'Catalogue & technical documents',
        'dl_section_subtitle': 'Ask for the files you need. Our team shares them on email or WhatsApp.',
        'dl_card1_title': 'Product catalogue', 'dl_card1_desc': 'All designs, sizes and finishes in one PDF.', 'dl_card1_btn_text': 'Request catalogue',
        'dl_card2_title': 'Technical data sheet', 'dl_card2_desc': 'Water absorption, strength, slip and chemical resistance.', 'dl_card2_btn_text': 'Request data sheet',
        'dl_card3_title': 'Packing details', 'dl_card3_desc': 'Tiles per box, coverage and weight for your order.', 'dl_card3_btn_text': 'Request packing list',
    }
    for i, (t, d) in enumerate(BENEFITS, 1):
        sections[f'kb_card{i}_title'] = t; sections[f'kb_card{i}_desc'] = d
    for i, (t, d) in enumerate(install, 1):
        sections[f'ud_step{i}_title'] = t; sections[f'ud_step{i}_desc'] = d
    base = p['name']
    meta_title = f"{base} {dims[0]}x{dims[1]} {TERM[cat]}"
    meta_desc = f"{base}: {kind} with {p['note']}. {', '.join(s.split(' (')[0] for s in p['sizes'])}. Get a price."
    if len(meta_desc) > 155:
        meta_desc = f"{base}: {kind}, {', '.join(s.split(' (')[0] for s in p['sizes'])}. Water absorption < 0.05%. Get a price and samples."
    products.append({
        'category': cat, 'name': p['name'], 'slug': slug, 'sku': f"{code}-{dims[0]}{dims[1]}", 'form': p['finish'],
        'short_description': short, 'description': desc, 'composition': composition, 'dosage': dosage,
        'crops': ', '.join(apps), 'moq': None, 'image': main_img, 'gallery': gallery, 'is_featured': p['featured'], 'sort': idx * 10,
        'meta_title': meta_title[:62], 'meta_description': meta_desc[:155], 'faqs': faqs, 'sections': sections,
        'variants': [{'label': s} for s in p['sizes']],
    })

# Mosaics
im_cache = {}
for (name, sku, pg, which, room_pg, surface, size, chip, note) in MOS:
    idx += 1
    slug = slugify(name.replace('"', ' inch'))
    rects = detect_faces(pg, 'L', 120)
    rects = sorted(rects, key=lambda r: r[0])
    report.append((slug, pg, 'L', size, len(rects)))
    x, y, w, h = rects[which]
    im = Image.open(page(pg))
    main_img = save(im.crop((x, y, x + w, y + h)), f'{slug}-sheet', 900, 85)
    gallery = []
    if room_pg:
        gallery.append({'path': save(room(room_pg, 'R'), f'{slug}-room-1', 1600, 78), 'alt': f'{name} on a wall'})
    p = dict(name=name, note=note)
    surfaces = {size: surface}
    specs = [('Sheet size', size.split(' sheet')[0]), ('Chip size', chip), ('Surface', surface), ('Body', 'Porcelain'), ('Code', sku or '—')]
    short, composition, dosage, desc, faqs, apps, (pcs, sqm, sqft, kg) = product_texts(
        p, slug, 'porcelain mosaic', surface, [size], surfaces, 'Bathroom wall, Kitchen backsplash, Shower floor, Feature wall, Niche', None, MOSAIC, INSTALL_MOSAIC, specs)
    sections = {
        'hero_badge': 'Porcelain Mosaic', 'hero_description': short,
        'hero_stat1_value': chip.replace(' mm', ''), 'hero_stat1_label': 'Chip size (mm)' if 'mm' in chip else 'Chip size',
        'hero_stat2_value': size.split(' sheet')[0].replace(' mm', ''), 'hero_stat2_label': 'Sheet (mm)',
        'hero_stat3_value': surface, 'hero_stat3_label': 'Surface',
        'hero_badge_left': surface, 'hero_badge_right': 'Porcelain mosaic',
        'ud_section_badge': 'Installation', 'ud_section_title': f'How to install {name}',
        'ud_dosage_badge': 'Coverage per box', 'ud_dosage_value': sqm, 'ud_dosage_unit': 'sq m',
        'ud_dosage_sublabel': f"{pcs} sheets ({sqft} sq ft)",
        'ud_protip_text': 'Keep the joints between sheets the same width as inside the sheets so the joins disappear.',
        'ud_ideal_for': ', '.join(apps),
    }
    for i, (t, d) in enumerate(INSTALL_MOSAIC, 1):
        sections[f'ud_step{i}_title'] = t; sections[f'ud_step{i}_desc'] = d
    products.append({
        'category': MOSAIC, 'name': name, 'slug': slug, 'sku': sku, 'form': 'glossy' if surface == 'Glossy' else 'matt',
        'short_description': short, 'description': desc, 'composition': composition, 'dosage': dosage,
        'crops': ', '.join(apps), 'moq': None, 'image': main_img, 'gallery': gallery, 'is_featured': False, 'sort': idx * 10,
        'meta_title': f"{name} | Porcelain Mosaic Tiles"[:62], 'meta_description': f"{name}: {note} on {size}. {surface} porcelain for bathrooms, kitchens and feature walls. Get a price."[:155],
        'faqs': faqs, 'sections': sections, 'variants': [{'label': size}],
    })

data = {
    '_source': 'Porcious product catalogue (designs, sizes, surfaces, technical data, packing). Images cut from the catalogue PDF. Re-importing only adds missing items.',
    'categories': [{k: c[k] for k in ('slug', 'name', 'icon', 'blurb', 'description', 'meta_title', 'meta_description')} for c in CATS],
    'products': products,
}
with open(os.path.join(ROOT, 'database/data/catalog.json'), 'w') as fh:
    json.dump(data, fh, ensure_ascii=False, indent=1)
for r in report:
    print(*r)
print(len(products), 'products')
