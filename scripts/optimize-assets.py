from __future__ import annotations

import os
from pathlib import Path
import cv2
import numpy as np
from PIL import Image, ImageDraw, ImageOps
from scipy import ndimage

ROOT = Path(__file__).resolve().parent.parent
REF_DIR = ROOT / "reference-assets"
PUBLIC_DIR = ROOT / "public"
BRAND_DIR = PUBLIC_DIR / "assets" / "images" / "brand"
PHOTOS_DIR = PUBLIC_DIR / "assets" / "images" / "photos"
MANIFEST_PATH = ROOT / "app" / "config" / "media-manifest.php"

BRAND_DIR.mkdir(parents=True, exist_ok=True)
PHOTOS_DIR.mkdir(parents=True, exist_ok=True)
MANIFEST_PATH.parent.mkdir(parents=True, exist_ok=True)

def resolve_ref_file(name: str) -> Path:
    direct = REF_DIR / name
    if direct.exists():
        return direct
    alt = REF_DIR / f"{name}{Path(name).suffix}"
    if alt.exists():
        return alt
    return direct

def trim_rgba(img: Image.Image, margin: int = 8) -> Image.Image:
    bbox = img.getbbox()
    if not bbox:
        return img
    left = max(0, bbox[0] - margin)
    top = max(0, bbox[1] - margin)
    right = min(img.width, bbox[2] + margin)
    bottom = min(img.height, bbox[3] + margin)
    return img.crop((left, top, right, bottom))

def resize_to_width(img: Image.Image, target_width: int) -> Image.Image:
    if target_width >= img.width:
        return img.copy()
    ratio = target_width / float(img.width)
    target_height = max(1, round(img.height * ratio))
    return img.resize((target_width, target_height), Image.Resampling.LANCZOS)

def process_branding() -> None:
    logo_path = REF_DIR / "Radiant JA Solar Logo.png"
    if not logo_path.exists():
        raise FileNotFoundError(f"Logo missing at {logo_path}")

    raw_logo = Image.open(logo_path).convert("RGBA")

    full_trimmed = trim_rgba(raw_logo, margin=10)
    full_resized = resize_to_width(full_trimmed, 640)
    full_resized.save(BRAND_DIR / "jasolar-logo-full.png", "PNG", optimize=True)

    mark_crop = raw_logo.crop((0, 0, raw_logo.width, 795))
    mark_trimmed = trim_rgba(mark_crop, margin=10)
    mark_resized = resize_to_width(mark_trimmed, 440)
    mark_resized.save(BRAND_DIR / "jasolar-logo-mark.webp", "WEBP", quality=80, method=6)
    mark_resized.save(BRAND_DIR / "jasolar-logo-mark.png", "PNG", optimize=True)

    def make_square_icon(size: int, radius_ratio: float = 0.18) -> Image.Image:
        canvas = Image.new("RGBA", (size, size), (0, 0, 0, 0))
        mask = Image.new("L", (size, size), 0)
        draw = ImageDraw.Draw(mask)
        radius = max(2, round(size * radius_ratio))
        draw.rounded_rectangle([(0, 0), (size - 1, size - 1)], radius=radius, fill=255)

        bg = Image.new("RGBA", (size, size), (255, 255, 255, 255))
        canvas.paste(bg, (0, 0), mask)

        pad = max(2, round(size * 0.10))
        avail = size - (pad * 2)
        scale = min(avail / mark_trimmed.width, avail / mark_trimmed.height)
        nw = max(1, round(mark_trimmed.width * scale))
        nh = max(1, round(mark_trimmed.height * scale))
        emblem = mark_trimmed.resize((nw, nh), Image.Resampling.LANCZOS)
        ox = (size - nw) // 2
        oy = (size - nh) // 2
        canvas.alpha_composite(emblem, (ox, oy))
        return canvas

    icon_16 = make_square_icon(16, 0.15)
    icon_32 = make_square_icon(32, 0.16)
    icon_48 = make_square_icon(48, 0.16)
    icon_180 = make_square_icon(180, 0.18)
    icon_192 = make_square_icon(192, 0.18)
    icon_512 = make_square_icon(512, 0.18)

    icon_16.save(BRAND_DIR / "favicon-16x16.png", "PNG", optimize=True)
    icon_32.save(BRAND_DIR / "favicon-32x32.png", "PNG", optimize=True)
    icon_180.save(BRAND_DIR / "apple-touch-icon.png", "PNG", optimize=True)
    icon_192.save(BRAND_DIR / "icon-192.png", "PNG", optimize=True)
    icon_512.save(BRAND_DIR / "icon-512.png", "PNG", optimize=True)

    icon_48.save(
        PUBLIC_DIR / "favicon.ico",
        format="ICO",
        sizes=[(16, 16), (32, 32), (48, 48)],
    )

    hero_path = resolve_ref_file("hero-solar-drone.png")
    if not hero_path.exists():
        hero_path = resolve_ref_file("hero-solar.png")
    hero = Image.open(hero_path).convert("RGBA")
    target_w, target_h = 1200, 630
    scale = max(target_w / hero.width, target_h / hero.height)
    rw, rh = round(hero.width * scale), round(hero.height * scale)
    hero_scaled = hero.resize((rw, rh), Image.Resampling.LANCZOS)
    left = (rw - target_w) // 2
    top = (rh - target_h) // 2
    og_bg = hero_scaled.crop((left, top, left + target_w, top + target_h))

    scrim = Image.new("RGBA", (target_w, target_h), (0, 0, 0, 0))
    scrim_draw = ImageDraw.Draw(scrim)
    for x in range(720):
        alpha = int(215 * (1.0 - (x / 720.0) ** 1.35))
        scrim_draw.line([(x, 0), (x, target_h)], fill=(11, 25, 44, alpha))
    og_comp = Image.alpha_composite(og_bg, scrim)

    plate_w, plate_h = 460, 350
    plate_x, plate_y = 64, (target_h - plate_h) // 2
    plate = Image.new("RGBA", (target_w, target_h), (0, 0, 0, 0))
    plate_draw = ImageDraw.Draw(plate)
    plate_draw.rounded_rectangle(
        [(plate_x, plate_y), (plate_x + plate_w, plate_y + plate_h)],
        radius=12,
        fill=(255, 255, 255, 248),
    )

    plate_draw.rectangle(
        [(plate_x + 36, plate_y + 28), (plate_x + 116, plate_y + 32)],
        fill=(242, 183, 5, 255),
    )
    og_comp = Image.alpha_composite(og_comp, plate)

    logo_max_w = plate_w - 72
    logo_max_h = plate_h - 80
    lscale = min(logo_max_w / full_trimmed.width, logo_max_h / full_trimmed.height)
    lw, lh = round(full_trimmed.width * lscale), round(full_trimmed.height * lscale)
    logo_og = full_trimmed.resize((lw, lh), Image.Resampling.LANCZOS)
    lx = plate_x + (plate_w - lw) // 2
    ly = plate_y + 44 + (plate_h - 64 - lh) // 2
    og_comp.alpha_composite(logo_og, (lx, ly))

    og_comp.convert("RGB").save(BRAND_DIR / "og-jasolar.jpg", "JPEG", quality=88, optimize=True)
    print(f"Brand assets generated: full={full_resized.size}, mark={mark_resized.size}")

def extract_model_cutout(src_path: Path) -> Image.Image:

    bgr = cv2.imread(str(src_path), cv2.IMREAD_COLOR)
    if bgr is None:
        raise FileNotFoundError(f"Missing reference photo: {src_path}")

    x0, y0, x1, y1 = 880, 30, 1655, 941
    crop_bgr = bgr[y0:y1, x0:x1].copy()
    ch, cw = crop_bgr.shape[:2]

    mask = np.full((ch, cw), cv2.GC_PR_BGD, dtype=np.uint8)
    cv2.ellipse(mask, (cw // 2 - 15, 190), (138, 158), 0, 0, 360, cv2.GC_PR_FGD, -1)
    poly_torso = np.array(
        [
            [330, 330],
            [455, 315],
            [565, 375],
            [685, 470],
            [722, 600],
            [660, 911],
            [185, 911],
            [168, 825],
            [64, 745],
            [82, 610],
            [145, 495],
            [236, 430],
            [316, 372],
        ],
        dtype=np.int32,
    )
    cv2.fillPoly(mask, [poly_torso], cv2.GC_PR_FGD)

    mask[:20, :] = cv2.GC_BGD
    mask[:, :40] = cv2.GC_BGD
    mask[:, -22:] = cv2.GC_BGD
    mask[:250, :185] = cv2.GC_BGD
    mask[:195, -110:] = cv2.GC_BGD
    mask[220:425, 625:] = cv2.GC_BGD
    mask[425:620, 725:] = cv2.GC_BGD
    mask[620:, 708:] = cv2.GC_BGD

    b_ch, g_ch, r_ch = cv2.split(crop_bgr)
    yy, xx = np.mgrid[0:ch, 0:cw]
    left_sunset_zone = (
        ((xx < 275) & (yy > 240) & (yy < 650))
        | ((xx < 326) & (yy >= 332) & (yy < 450))
    )
    is_sunset_bg = (
        (left_sunset_zone & ((r_ch.astype(np.int16) - b_ch.astype(np.int16) > 8) | (r_ch > 105)))
        | ((yy >= 324) & (yy < 405) & (xx < 336) & (r_ch > 160) & (g_ch > 140))
        | ((yy >= 515) & (yy < 660) & (xx < 175) & (r_ch > 90))
    )
    mask[is_sunset_bg] = cv2.GC_BGD

    cv2.fillPoly(
        mask,
        [np.array([[0, 260], [272, 260], [272, 340], [220, 415], [120, 520], [92, 595], [0, 595]], dtype=np.int32)],
        cv2.GC_BGD,
    )
    cv2.fillPoly(
        mask,
        [np.array([[0, 585], [96, 585], [58, 748], [140, 815], [182, 855], [185, 911], [0, 911]], dtype=np.int32)],
        cv2.GC_BGD,
    )

    cv2.ellipse(mask, (cw // 2 - 22, 165), (76, 98), 0, 0, 360, cv2.GC_FGD, -1)
    cv2.rectangle(mask, (336, 252), (442, 368), cv2.GC_FGD, -1)
    poly_core = np.array(
        [
            [308, 392],
            [475, 365],
            [595, 438],
            [665, 595],
            [578, 908],
            [205, 908],
            [185, 822],
            [95, 738],
            [126, 628],
            [172, 495],
            [244, 435],
        ],
        dtype=np.int32,
    )
    cv2.fillPoly(mask, [poly_core], cv2.GC_FGD)

    cv2.fillPoly(
        mask,
        [np.array([[608, 805], [775, 805], [775, 911], [585, 911]], dtype=np.int32)],
        cv2.GC_BGD,
    )
    mask[is_sunset_bg & (yy < 650)] = cv2.GC_BGD

    bgd_model = np.zeros((1, 65), np.float64)
    fgd_model = np.zeros((1, 65), np.float64)
    cv2.grabCut(crop_bgr, mask, None, bgd_model, fgd_model, 9, cv2.GC_INIT_WITH_MASK)

    bin_mask = np.where((mask == cv2.GC_FGD) | (mask == cv2.GC_PR_FGD), 1, 0).astype(np.uint8)
    num_labels, labels, stats, _ = cv2.connectedComponentsWithStats(bin_mask, connectivity=8)
    if num_labels > 1:
        largest = 1 + int(np.argmax(stats[1:, cv2.CC_STAT_AREA]))
        bin_mask = (labels == largest).astype(np.uint8)

    bin_mask = ndimage.binary_fill_holes(bin_mask).astype(np.uint8)

    kernel_3 = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
    alpha_blur = cv2.GaussianBlur(bin_mask.astype(np.float32), (5, 5), sigmaX=1.15)
    core = cv2.erode(bin_mask, kernel_3, iterations=1)
    alpha_final = np.where(core > 0, 1.0, np.clip((alpha_blur - 0.42) / 0.58, 0.0, 1.0))
    alpha_final[-4:, :] = np.where(bin_mask[-4:, :] > 0, 1.0, alpha_final[-4:, :])

    rgb = cv2.cvtColor(crop_bgr, cv2.COLOR_BGR2RGB).astype(np.float32)
    fg_only = cv2.erode(bin_mask, kernel_3, iterations=2)
    bg_unknown = (fg_only == 0).astype(np.uint8)
    inpainted = cv2.inpaint(crop_bgr, bg_unknown, 5, cv2.INPAINT_TELEA)
    inpainted_rgb = cv2.cvtColor(inpainted, cv2.COLOR_BGR2RGB).astype(np.float32)

    rim_blend = ((alpha_final > 0.0) & (alpha_final < 0.99)).astype(np.float32)[..., None]
    clean_rgb = np.clip(rgb * (1.0 - rim_blend * 0.80) + inpainted_rgb * (rim_blend * 0.80), 0, 255).astype(np.uint8)

    rgba = np.dstack([clean_rgb, np.round(alpha_final * 255).astype(np.uint8)])
    pil_rgba = Image.fromarray(rgba, mode="RGBA")
    bbox = pil_rgba.getbbox()
    if bbox:
        l = max(0, bbox[0] - 6)
        t = max(0, bbox[1] - 6)
        r = min(pil_rgba.width, bbox[2] + 6)
        b = pil_rgba.height
        pil_rgba = pil_rgba.crop((l, t, r, b))

    pil_rgba.save(REF_DIR / "hero-jasolar-model-cutout.png", "PNG", optimize=True)
    return pil_rgba

def process_photos() -> dict[str, dict]:
    specs = {
        "hero-solar-drone": {
            "source": "hero-solar-drone.png",
            "widths": [640, 1024, 1600],
            "canonical_width": 1024,
            "quality": 62,
            "object_position": "object-pos-center",
        },
        "solar-family-lifestyle": {
            "source": "Joyful Family in a Solar-Powered Home.png",
            "widths": [480, 640, 768, 1024, 1448],
            "quality": 74,
            "object_position": "object-pos-family",
        },
        "solar-family-portrait": {
            "source": "Sunlit Family Portrait at Home.png",
            "widths": [480, 768, 1122],
            "object_position": "object-pos-top",
        },
        "hero-jasolar-model-cutout": {
            "source": "hero-jasolar-model.png",
            "cutout": True,
            "widths": [480, 720],
            "object_position": "object-pos-bottom",
        },
        "hero-solar": {
            "source": "hero-solar.png",
            "widths": [640, 1024, 1600],
            "object_position": "object-pos-hero",
        },
        "commercial-solar": {
            "source": "commercial-solar.png",
            "widths": [640, 1024, 1600],
            "object_position": "object-pos-center",
        },
        "residential-solar": {
            "source": "residential-solar.png",
            "widths": [640, 1024, 1448],
            "object_position": "object-pos-center",
        },
        "energy-storage": {
            "source": "energy-storage.png",
            "widths": [640, 1024, 1448],
            "object_position": "object-pos-center",
        },
        "solar-engineers": {
            "source": "solar-engineerss.png",
            "widths": [640, 1024, 1362],
            "trim_inset": 22,
            "object_position": "object-pos-top",
        },
        "solar-installation": {
            "source": "solar-installation.png",
            "widths": [640, 1024, 1448],
            "object_position": "object-pos-top",
        },
        "solar-consultation": {
            "source": "solar-consultation.png",
            "widths": [480, 718],
            "object_position": "object-pos-center",
        },
        "solar-maintenance": {
            "source": "solar-maintenance.png",
            "widths": [480, 704],
            "object_position": "object-pos-top",
        },
        "solar-project-commercial": {
            "source": "solar-project-commercial.png",
            "widths": [768, 1448],
            "object_position": "object-pos-center",
        },
        "solar-project-residential": {
            "source": "solar-project-residential.png",
            "widths": [480, 718],
            "object_position": "object-pos-center",
        },
        "solar-farm-epc": {
            "source": "solar-farm-epc.png",
            "widths": [480, 761],
            "object_position": "object-pos-center",
        },
        "off-grid-resort-solar": {
            "source": "off-grid-resort-solar.png",
            "widths": [480, 762],
            "object_position": "object-pos-center",
        },
        "hybrid-solar-system": {
            "source": "hybrid-solar-system.png",
            "widths": [480, 761],
            "object_position": "object-pos-center",
        },
        "grid-tie-solar-system": {
            "source": "grid-tie-solar-system.png",
            "widths": [480, 762],
            "object_position": "object-pos-center",
        },
        "project-planza-6kw-overview": {
            "source": "Projects/Project1/921779173_122190919328954678_8785486419518926809_n.jpg",
            "widths": [480, 768, 960],
            "object_position": "object-pos-center",
            "quality": 76,
        },
        "project-planza-6kw-overhead": {
            "source": "Projects/Project1/928326587_122190919226954678_1051379091171211401_n.jpg",
            "widths": [480, 720],
            "object_position": "object-pos-center",
            "quality": 76,
        },
        "project-planza-6kw-installation": {
            "source": "Projects/Project1/921132696_122190919550954678_7007795337487822842_n.jpg",
            "widths": [480, 720],
            "object_position": "object-pos-center",
            "quality": 76,
        },
        "project-planza-6kw-team-inverter": {
            "source": "Projects/Project1/JA Solar Team in Technical Room.png",
            "widths": [480, 768, 1086],
            "object_position": "object-pos-top",
            "quality": 76,
        },
        "project-planza-6kw-team-balcony": {
            "source": "Projects/Project1/JA Solar Team on the Balcony.png",
            "widths": [480, 768, 1086],
            "object_position": "object-pos-top",
            "quality": 76,
        },
    }

    manifest: dict[str, dict] = {}
    for key, cfg in specs.items():
        src_path = resolve_ref_file(cfg["source"])
        if not src_path.exists():
            raise FileNotFoundError(f"Missing reference photo: {src_path}")

        is_cutout = bool(cfg.get("cutout"))
        webp_quality = int(cfg.get("quality", 88 if is_cutout else 84))
        if is_cutout:
            img = extract_model_cutout(src_path)
        else:
            img = ImageOps.exif_transpose(Image.open(src_path)).convert("RGB")
        trim_inset = int(cfg.get("trim_inset", 0))
        if trim_inset > 0 and img.width > trim_inset * 2 and img.height > trim_inset * 2:
            img = img.crop((trim_inset, trim_inset, img.width - trim_inset, img.height - trim_inset))
        orig_w, orig_h = img.size

        variants: dict[int, str] = {}
        for target_w in sorted(set(cfg["widths"])):
            actual_w = min(target_w, orig_w)
            resized = resize_to_width(img, actual_w)
            out_name = f"{key}-{actual_w}w.webp"
            out_path = PHOTOS_DIR / out_name
            resized.save(out_path, "WEBP", quality=webp_quality, method=6)
            variants[actual_w] = f"assets/images/photos/{out_name}"

        largest_w = max(variants.keys())
        canonical_w = min(int(cfg.get("canonical_width", largest_w)), orig_w)
        canonical_name = f"{key}.webp"
        canonical_img = resize_to_width(img, canonical_w)
        canonical_img.save(PHOTOS_DIR / canonical_name, "WEBP", quality=webp_quality, method=6)
        if cfg.get("canonical_width") and canonical_w in variants:
            variants[canonical_w] = f"assets/images/photos/{canonical_name}"
        if is_cutout:
            canonical_img.save(PHOTOS_DIR / f"{key}.png", "PNG", optimize=True)

        canonical_h = round(orig_h * (canonical_w / float(orig_w)))
        manifest[key] = {
            "src": f"assets/images/photos/{canonical_name}",
            "width": canonical_w,
            "height": canonical_h,
            "object_position": cfg["object_position"],
            "variants": variants,
        }
        print(f"Optimized {key}: {canonical_w}x{canonical_h}, variants={list(variants.keys())}")

    return manifest

def write_php_manifest(manifest: dict[str, dict]) -> None:
    lines = [
        "<?php",
        "declare(strict_types=1);",
        "",
        "return [",
    ]
    for key, info in manifest.items():
        lines.append(f"    '{key}' => [")
        lines.append(f"        'src' => '{info['src']}',")
        lines.append(f"        'width' => {info['width']},")
        lines.append(f"        'height' => {info['height']},")
        lines.append(f"        'object_position' => '{info['object_position']}',")
        lines.append("        'variants' => [")
        for w, rel_path in info["variants"].items():
            lines.append(f"            {w} => '{rel_path}',")
        lines.append("        ],")
        lines.append("    ],")
    lines.append("];")
    lines.append("")

    MANIFEST_PATH.write_text("\n".join(lines), encoding="utf-8")
    print(f"Wrote manifest: {MANIFEST_PATH}")

if __name__ == "__main__":
    process_branding()
    photo_manifest = process_photos()
    write_php_manifest(photo_manifest)
    print("All image assets optimized successfully.")
