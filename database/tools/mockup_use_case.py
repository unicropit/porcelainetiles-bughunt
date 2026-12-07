"""Room mockups: real tile faces laid on a floor (living room) and on a wall (bathroom)."""
import glob, random, sys
import cv2, numpy as np

ROOT = sys.argv[1]
W, H = 1600, 1000

def load_faces(slug, size):
    files = sorted(glob.glob(f'{ROOT}/assets/tiles/porcious/{slug}-{size}-*.webp'))
    return [cv2.imread(f) for f in files]

def tiled(faces, cols, rows, tw, th, grout=4, grout_col=(200, 200, 200), seed=1):
    rnd = random.Random(seed)
    tex = np.full((rows * th, cols * tw, 3), grout_col, np.uint8)
    for r in range(rows):
        for c in range(cols):
            f = cv2.resize(rnd.choice(faces), (tw - grout, th - grout), interpolation=cv2.INTER_AREA)
            if rnd.random() < 0.5:
                f = cv2.rotate(f, cv2.ROTATE_180)   # tiles are laid both ways
            tex[r * th + grout // 2:r * th + grout // 2 + th - grout, c * tw + grout // 2:c * tw + grout // 2 + tw - grout] = f
    return tex

def warp(tex, quad, shape):
    h, w = tex.shape[:2]
    M = cv2.getPerspectiveTransform(np.float32([[0, 0], [w, 0], [w, h], [0, h]]), np.float32(quad))
    out = cv2.warpPerspective(tex, M, (shape[1], shape[0]), flags=cv2.INTER_LINEAR)
    mask = cv2.warpPerspective(np.full((h, w), 255, np.uint8), M, (shape[1], shape[0]))
    return out, mask

def paste(img, layer, mask):
    m = (mask.astype(np.float32) / 255)[..., None]
    return (img * (1 - m) + layer * m).astype(np.uint8)

def vgrad(h, w, top, bottom):
    t = np.linspace(0, 1, h)[:, None, None]
    return (np.array(top) * (1 - t) + np.array(bottom) * t).repeat(w, 1).astype(np.uint8)

def shade(img, x0, y0, x1, y1, amount, blur=61):
    m = np.zeros(img.shape[:2], np.float32)
    cv2.rectangle(m, (x0, y0), (x1, y1), 1, -1)
    m = cv2.GaussianBlur(m, (blur, blur), 0)[..., None]
    return (img * (1 - m * amount)).astype(np.uint8)

def rect(img, x0, y0, x1, y1, col):
    cv2.rectangle(img, (x0, y0), (x1, y1), col, -1, cv2.LINE_AA)

def living_room(faces, glossy, seed):
    """Floor view: the tile across a living-room floor, window light and a sofa."""
    img = vgrad(H, W, (236, 238, 240), (214, 217, 220))                      # back wall (BGR)
    horizon = 560
    tex = tiled(faces, 7, 9, 600, 1200 if faces[0].shape[0] > faces[0].shape[1] * 1.5 else 600, grout=6, seed=seed)
    floor, m = warp(tex, [[-900, horizon], [W + 900, horizon], [W + 300, H + 1200], [-300, H + 1200]], img.shape)
    floor = cv2.resize(floor, (W, H)) if floor.shape[:2] != (H, W) else floor
    # light falls off towards the back
    fall = np.linspace(0.82, 1.0, H)[:, None, None]
    floor = (floor * fall).clip(0, 255).astype(np.uint8)
    img = paste(img, floor, m)
    # window on the back wall + its light and (for glossy) reflection on the floor
    wx0, wx1, wy0, wy1 = 220, 720, 110, horizon - 18
    rect(img, wx0 - 14, wy0 - 14, wx1 + 14, wy1, (70, 72, 74))
    rect(img, wx0, wy0, wx1, wy1, (250, 246, 240))
    for x in (wx0 + (wx1 - wx0) // 2,):
        rect(img, x - 5, wy0, x + 5, wy1, (70, 72, 74))
    rect(img, wx0, (wy0 + wy1) // 2 - 4, wx1, (wy0 + wy1) // 2 + 4, (70, 72, 74))
    if glossy:
        refl = cv2.flip(img[wy0:horizon, wx0 - 14:wx1 + 14], 0)
        refl = cv2.GaussianBlur(refl, (0, 0), 9)
        h = min(refl.shape[0], H - horizon)
        region = img[horizon:horizon + h, wx0 - 60:wx0 - 60 + refl.shape[1]]
        alpha = np.linspace(0.35, 0.0, h)[:, None, None]
        img[horizon:horizon + h, wx0 - 60:wx0 - 60 + refl.shape[1]] = (region * (1 - alpha) + refl[:h] * alpha).astype(np.uint8)
    # skirting
    rect(img, 0, horizon - 14, W, horizon, (205, 208, 212))
    # sofa (grey) with a soft contact shadow
    img = shade(img, 820, 690, 1520, 820, 0.45, 81)
    rect(img, 880, 440, 1500, 560, (112, 110, 108))         # back cushion
    rect(img, 850, 540, 1530, 700, (126, 124, 122))         # seat
    rect(img, 830, 470, 900, 700, (104, 102, 100))          # arms
    rect(img, 1480, 470, 1550, 700, (104, 102, 100))
    for x in (1080, 1290):
        rect(img, x - 2, 548, x + 2, 690, (110, 108, 106))
    rect(img, 870, 700, 890, 730, (40, 40, 40)); rect(img, 1490, 700, 1510, 730, (40, 40, 40))
    # side table and plant
    img = shade(img, 610, 760, 760, 800, 0.35, 41)
    cv2.circle(img, (690, 640), 70, (238, 238, 236), -1, cv2.LINE_AA)
    rect(img, 684, 640, 696, 780, (60, 60, 60))
    cv2.ellipse(img, (690, 780), (45, 10), 0, 0, 360, (60, 60, 60), -1, cv2.LINE_AA)
    rect(img, 670, 560, 710, 630, (230, 228, 225))
    for a, l in ((-30, 110), (-10, 140), (15, 130), (35, 100)):
        e = (int(690 + l * np.sin(np.radians(a))), int(560 - l * np.cos(np.radians(a))))
        cv2.line(img, (690, 560), e, (70, 110, 70), 6, cv2.LINE_AA)
        cv2.ellipse(img, e, (18, 9), a + 90, 0, 360, (70, 120, 75), -1, cv2.LINE_AA)
    # frame on the wall
    rect(img, 1060, 180, 1330, 380, (40, 40, 40)); rect(img, 1075, 195, 1315, 365, (215, 222, 228))
    return img

def bathroom(faces, seed):
    """Wall view: the tile on a bathroom wall behind a floating vanity and a round mirror."""
    portrait = faces[0].shape[0] > faces[0].shape[1] * 1.5
    tw, th = (300, 600) if portrait else (300, 300)
    tex = tiled(faces, 7, 3 if portrait else 5, tw, th, grout=3, seed=seed)
    wall = cv2.resize(tex, (W, int(tex.shape[0] * W / tex.shape[1])))
    img = np.zeros((H, W, 3), np.uint8)
    floor_y = 860
    img[:floor_y] = wall[:floor_y] if wall.shape[0] >= floor_y else cv2.resize(wall, (W, floor_y))
    # soft light from the top left
    yy, xx = np.mgrid[0:H, 0:W]
    light = (1.05 - 0.22 * np.sqrt(((xx - 300) / W) ** 2 + ((yy - 100) / H) ** 2))[..., None]
    img = (img * light).clip(0, 255).astype(np.uint8)
    # floor: same tile, seen from above at an angle
    ftex = tiled(faces, 6, 4, 600, 600, grout=5, seed=seed + 3)
    floor, m = warp(ftex, [[-400, floor_y], [W + 400, floor_y], [W + 1400, H + 700], [-1400, H + 700]], img.shape)
    img = paste(img, (floor * 0.9).astype(np.uint8), m)
    # round mirror
    img = shade(img, 610, 150, 990, 530, 0.25, 71)
    cv2.circle(img, (800, 330), 190, (40, 40, 40), -1, cv2.LINE_AA)
    cv2.circle(img, (800, 330), 180, (205, 208, 206), -1, cv2.LINE_AA)
    cv2.circle(img, (760, 290), 120, (222, 224, 222), -1, cv2.LINE_AA)
    # floating wooden vanity with a basin
    img = shade(img, 470, 610, 1130, 820, 0.4, 71)
    rect(img, 480, 600, 1120, 740, (58, 92, 128))              # wood (BGR brown)
    for x in (693, 906):
        rect(img, x - 2, 610, x + 2, 735, (44, 70, 98))
    rect(img, 470, 585, 1130, 602, (238, 238, 236))            # counter
    cv2.ellipse(img, (800, 568), (130, 30), 0, 0, 360, (246, 246, 244), -1, cv2.LINE_AA)
    cv2.ellipse(img, (800, 560), (112, 18), 0, 0, 360, (225, 226, 225), -1, cv2.LINE_AA)
    rect(img, 796, 470, 804, 545, (60, 60, 60)); rect(img, 796, 470, 850, 478, (60, 60, 60))
    # towel ring and towel
    cv2.circle(img, (1270, 470), 38, (60, 60, 60), 5, cv2.LINE_AA)
    rect(img, 1240, 505, 1300, 700, (230, 232, 234))
    return img

def save(img, path):
    cv2.imwrite(path, img, [cv2.IMWRITE_WEBP_QUALITY, 82])

if __name__ == '__main__':
    for slug, glossy in (('statuario-dallas-silver', True), ('carrara-italian', True), ('jeff-lewis-black', True)):
        big = load_faces(slug, '600-x-1200')
        base = f'{ROOT}/assets/tiles/porcious/{slug}'
        save(living_room(big, glossy, 7), f'{base}-mockup-floor.webp')
        save(bathroom(big, 11), f'{base}-mockup-wall.webp')
        print(slug, 'done')
