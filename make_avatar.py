from PIL import Image, ImageDraw, ImageFilter
import math, os

W = H = 1024
SS = 3
SIZE = W * SS

BG = (5, 5, 8)
img = Image.new("RGB", (SIZE, SIZE), BG)

S = SS
PUR = (116, 66, 255)
MID = (150, 100, 255)
CYA = (0, 226, 255)


def poly(points, c1, c2, width):
    pts = [(x * S, y * S) for x, y in points]
    xs = [p[0] for p in pts]
    ys = [p[1] for p in pts]
    minx, maxx = min(xs) - width, max(xs) + width
    miny, maxy = min(ys) - width, max(ys) + width
    layer = Image.new("L", (SIZE, SIZE), 0)
    ld = ImageDraw.Draw(layer)
    ld.line(pts, fill=255, width=width, joint="curve")
    for p in (pts[0], pts[-1]):
        ld.ellipse([p[0] - width // 2, p[1] - width // 2,
                    p[0] + width // 2, p[1] + width // 2], fill=255)
    grad = Image.new("RGB", (SIZE, SIZE), c1)
    gd = ImageDraw.Draw(grad)
    span = max(1, maxy - miny)
    for y in range(int(miny), int(maxy) + 1, 2):
        t = (y - miny) / span
        col = tuple(int(c1[k] + (c2[k] - c1[k]) * t) for k in range(3))
        gd.rectangle([int(minx), y, int(maxx), y + 2], fill=col)
    img.paste(grad, (0, 0), layer)


Z = [
    (196, 214),
    (640, 214),
    (640, 300),
    (438, 508),
    (612, 508),
    (612, 596),
    (330, 596),
    (330, 512),
    (498, 302),
    (196, 302),
    (196, 214),
]
z_shape = [(196, 214), (640, 214), (438, 508), (612, 508), (196, 800), (330, 596), (330, 512),
           (498, 302), (196, 302), (196, 214)]

LW = 74 * SS

# Z как залитая стрелка-молния
z_pts = [(236, 250), (600, 250), (404, 520), (556, 520), (300, 796), (392, 560), (240, 560),
         (436, 316), (236, 316)]
z_pts = [(x * S, y * S) for x, y in z_pts]
d = ImageDraw.Draw(img)
d.polygon(z_pts, fill=PUR)

# градиентная заливка Z
mask = Image.new("L", (SIZE, SIZE), 0)
ImageDraw.Draw(mask).polygon(z_pts, fill=255)
grad = Image.new("RGB", (SIZE, SIZE))
gp = grad.load()
for y in range(SIZE):
    t = y / SIZE
    col = (int(PUR[0] + (MID[0] - PUR[0]) * t),
           int(PUR[1] + (MID[1] - PUR[1]) * t),
           int(PUR[2] + (MID[2] - PUR[2]) * t))
    for x in range(SIZE):
        gp[x, y] = col
img.paste(grad, (0, 0), mask)

# D — дуга
dcx, dcy, dr = 700, 505, 240
arc = []
for a in range(-58, 262, 2):
    rad = math.radians(a)
    arc.append((dcx + dr * math.cos(rad), dcy + dr * math.sin(rad)))
poly(arc, MID, CYA, 74 * SS)

# свечение под знаком
glow = Image.new("RGB", (SIZE, SIZE), BG)
gm = mask.filter(ImageFilter.GaussianBlur(60 * SS // 2))
gcol = Image.new("RGB", (SIZE, SIZE), (70, 30, 150))
glow.paste(gcol, (0, 0), gm)
img = Image.blend(img, glow, 0.55)

img = img.filter(ImageFilter.SMOOTH_MORE)
img = img.resize((W, H), Image.LANCZOS)

px = img.load()
for xy in [(2, 2), (1021, 2), (2, 1021), (1021, 1021)]:
    px[xy] = BG

out = r"C:\Users\Naterno\Desktop\ZayenMassage\avatar-1024.jpg"
img.save(out, "JPEG", quality=96, subsampling=0)
print("saved", out, os.path.getsize(out))
