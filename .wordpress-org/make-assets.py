# /// script
# dependencies = ["pillow"]
# ///
"""
Generate WordPress.org plugin assets for GT Notes Dashboard in the GT brand
(deep-purple gradient + neon line-art), matching gt-table-block / gt-podcast-bb.

Outputs into the same directory:
  icon-256x256.png, icon-128x128.png, banner-1544x500.png, banner-772x250.png
"""
import os
from PIL import Image, ImageDraw, ImageFilter, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))

# ---- palette -------------------------------------------------------------
BG_TOP = (48, 27, 78)      # #301B4E
BG_BOT = (18, 12, 36)      # #120C24
GLOW = (140, 77, 255)      # #8C4DFF accent bloom
NEON = (165, 120, 255)     # neon stroke
CORE = (236, 228, 255)     # bright inner core
EYEBROW = (193, 165, 255)
TITLE = (247, 243, 255)
TAGLINE = (205, 190, 240)
FAINT = (150, 120, 215)    # faint decorations

FONT_BOLD = "/System/Library/Fonts/Supplemental/Arial Bold.ttf"
FONT_REG = "/System/Library/Fonts/Supplemental/Arial.ttf"
if not os.path.exists(FONT_BOLD):
    FONT_BOLD = "/System/Library/Fonts/Helvetica.ttc"
if not os.path.exists(FONT_REG):
    FONT_REG = "/System/Library/Fonts/Helvetica.ttc"


def font(path, size):
    return ImageFont.truetype(path, int(size))


def vgradient(size, top, bot):
    w, h = size
    base = Image.new("RGB", (1, h))
    for y in range(h):
        t = y / max(1, h - 1)
        base.putpixel((0, y), tuple(int(top[i] + (bot[i] - top[i]) * t) for i in range(3)))
    return base.resize((w, h))


def radial_glow(size, center, radius, color, strength):
    """Soft radial bloom layer (RGBA)."""
    w, h = size
    layer = Image.new("RGBA", size, (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    cx, cy = center
    d.ellipse([cx - radius, cy - radius, cx + radius, cy + radius],
              fill=color + (int(255 * strength),))
    return layer.filter(ImageFilter.GaussianBlur(radius * 0.55))


def draw_bubble(d, box, width, color, tail=True):
    """Speech-bubble outline + tail + 3 note lines inside `box` (x0,y0,x1,y1)."""
    x0, y0, x1, y1 = box
    bw, bh = x1 - x0, y1 - y0
    # Bubble body occupies the top ~72% of the box; tail drops below.
    by1 = y0 + bh * 0.72
    r = bw * 0.16
    d.rounded_rectangle([x0, y0, x1, by1], radius=r, outline=color, width=width)
    if tail:
        tx = x0 + bw * 0.30
        pts = [(tx, by1 - width * 0.3), (tx, y1), (tx + bw * 0.22, by1 - width * 0.3)]
        d.line([pts[0], pts[1]], fill=color, width=width)
        d.line([pts[1], pts[2]], fill=color, width=width)
    # Inner note lines.
    lx0 = x0 + bw * 0.16
    for i, frac in enumerate([0.26, 0.45, 0.64]):
        ly = y0 + (by1 - y0) * frac
        lx1 = x1 - bw * (0.16 if i < 2 else 0.40)
        d.line([(lx0, ly), (lx1, ly)], fill=color, width=int(width * 0.85))
        for cap in (lx0, lx1):  # rounded caps
            rr = width * 0.42
            d.ellipse([cap - rr, ly - rr, cap + rr, ly + rr], fill=color)


def neon_shape(size, drawfn, stroke_w):
    """Render a glyph via drawfn(draw,color,width) with neon glow + bright core."""
    ink = Image.new("RGBA", size, (0, 0, 0, 0))
    drawfn(ImageDraw.Draw(ink), NEON, stroke_w)
    out = Image.new("RGBA", size, (0, 0, 0, 0))
    for radius, op in [(stroke_w * 2.6, 0.45), (stroke_w * 1.3, 0.55), (stroke_w * 0.6, 0.8)]:
        b = ink.filter(ImageFilter.GaussianBlur(radius))
        a = b.split()[3].point(lambda v: int(v * op))
        b.putalpha(a)
        out = Image.alpha_composite(out, b)
    out = Image.alpha_composite(out, ink)
    core = Image.new("RGBA", size, (0, 0, 0, 0))
    drawfn(ImageDraw.Draw(core), CORE, max(1, int(stroke_w * 0.42)))
    return Image.alpha_composite(out, core)


# ---- ICON ----------------------------------------------------------------
def make_icon(final):
    SS = 4
    S = final * SS
    img = Image.new("RGBA", (S, S), (0, 0, 0, 0))
    # Rounded panel with gradient.
    pad = int(S * 0.045)
    panel_box = [pad, pad, S - pad, S - pad]
    rad = int(S * 0.22)
    grad = vgradient((S, S), BG_TOP, BG_BOT).convert("RGBA")
    mask = Image.new("L", (S, S), 0)
    ImageDraw.Draw(mask).rounded_rectangle(panel_box, radius=rad, fill=255)
    img.paste(grad, (0, 0), mask)
    # Center bloom.
    img = Image.alpha_composite(img, radial_glow((S, S), (S // 2, int(S * 0.46)), int(S * 0.34), GLOW, 0.5))
    # Glossy top highlight + rim.
    d = ImageDraw.Draw(img)
    d.rounded_rectangle(panel_box, radius=rad, outline=(180, 140, 255, 150), width=max(1, int(S * 0.006)))
    # Glyph.
    gb = [S * 0.30, S * 0.24, S * 0.70, S * 0.78]
    glyph = neon_shape((S, S), lambda dr, c, w: draw_bubble(dr, gb, w, c), int(S * 0.028))
    img = Image.alpha_composite(img, glyph)
    img = img.resize((final, final), Image.LANCZOS)
    return img


# ---- BANNER --------------------------------------------------------------
def spaced_text(d, xy, text, fnt, fill, spacing, anchor_center_x=None):
    widths = [d.textlength(ch, font=fnt) for ch in text]
    total = sum(widths) + spacing * (len(text) - 1)
    x = (anchor_center_x - total / 2) if anchor_center_x is not None else xy[0]
    y = xy[1]
    for ch, w in zip(text, widths):
        d.text((x, y), ch, font=fnt, fill=fill)
        x += w + spacing
    return total


def hud_corner(d, x, y, dx, dy, length, width, color):
    d.line([(x, y), (x + dx * length, y)], fill=color, width=width)
    d.line([(x, y), (x, y + dy * length)], fill=color, width=width)


def note_card(size, w, h, stroke):
    """Faint decorative note-card with lines + reaction dots (RGBA layer piece)."""
    layer = Image.new("RGBA", size, (0, 0, 0, 0))
    return layer


def make_banner(final_w, final_h):
    SS = 2
    W, H = final_w * SS, final_h * SS
    bg = vgradient((W, H), BG_TOP, BG_BOT).convert("RGBA")
    bg = Image.alpha_composite(bg, radial_glow((W, H), (W // 2, int(H * 0.42)), int(H * 0.85), GLOW, 0.42))
    d = ImageDraw.Draw(bg)

    # HUD corner brackets.
    m = int(H * 0.09)
    L = int(H * 0.17)
    cw = max(1, int(H * 0.008))
    hud = (150, 110, 230, 180)
    hud_corner(d, m, m, 1, 1, L, cw, hud)
    hud_corner(d, W - m, m, -1, 1, L, cw, hud)
    hud_corner(d, m, H - m, 1, -1, L, cw, hud)
    hud_corner(d, W - m, H - m, -1, -1, L, cw, hud)

    # Side decorations: faint note cards with lines + reaction dots.
    def deco(cx):
        cwd, chd = int(W * 0.085), int(H * 0.30)
        x0, y0 = cx - cwd // 2, int(H * 0.35)
        sw = max(1, int(H * 0.006))
        d.rounded_rectangle([x0, y0, x0 + cwd, y0 + chd], radius=int(H * 0.03),
                            outline=FAINT + (150,), width=sw)
        for i, fr in enumerate([0.22, 0.42, 0.62]):
            ly = y0 + chd * fr
            lx1 = x0 + cwd * (0.8 if i < 2 else 0.55)
            d.line([(x0 + cwd * 0.14, ly), (lx1, ly)], fill=FAINT + (130,), width=sw)
        # reaction dots row
        dy = y0 + chd * 0.82
        for k in range(3):
            dx = x0 + cwd * (0.2 + k * 0.28)
            rr = H * 0.016
            d.ellipse([dx - rr, dy - rr, dx + rr, dy + rr], outline=FAINT + (150,), width=sw)
    deco(int(W * 0.13))
    deco(int(W * 0.87))

    cx = W // 2
    # Emblem: speech bubble glyph above the text block.
    gsz = int(H * 0.30)
    gb = [cx - gsz / 2, int(H * 0.10), cx + gsz / 2, int(H * 0.10) + gsz * 1.05]
    emblem = neon_shape((W, H), lambda dr, c, w: draw_bubble(dr, gb, w, c), int(H * 0.012))
    bg = Image.alpha_composite(bg, emblem)
    d = ImageDraw.Draw(bg)

    # Eyebrow.
    eb_f = font(FONT_BOLD, H * 0.052)
    spaced_text(d, (0, int(H * 0.52)), "WORDPRESS PLUGIN", eb_f, EYEBROW, H * 0.028, anchor_center_x=cx)
    # Title.
    title_f = font(FONT_BOLD, H * 0.145)
    tw = d.textlength("Notes Dashboard", font=title_f)
    d.text((cx - tw / 2, int(H * 0.59)), "Notes Dashboard", font=title_f, fill=TITLE)
    # Tagline.
    tag_f = font(FONT_REG, H * 0.055)
    tag = "Every editorial note on your posts, in one place"
    gw = d.textlength(tag, font=tag_f)
    d.text((cx - gw / 2, int(H * 0.82)), tag, font=tag_f, fill=TAGLINE)

    return bg.resize((final_w, final_h), Image.LANCZOS).convert("RGB")


def main():
    icon = make_icon(256)
    icon.save(os.path.join(HERE, "icon-256x256.png"))
    icon.resize((128, 128), Image.LANCZOS).save(os.path.join(HERE, "icon-128x128.png"))
    b = make_banner(1544, 500)
    b.save(os.path.join(HERE, "banner-1544x500.png"))
    b.resize((772, 250), Image.LANCZOS).save(os.path.join(HERE, "banner-772x250.png"))
    print("wrote icon-256x256, icon-128x128, banner-1544x500, banner-772x250")


if __name__ == "__main__":
    main()
