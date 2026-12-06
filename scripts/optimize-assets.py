"""
Optimize JASOLAR logo, favicons, Open Graph image, and reference photography
into production-ready WebP / PNG / ICO / JPG assets and generate
app/config/media-manifest.php.
"""

from __future__ import annotations

import os
from pathlib import Path
from PIL import Image, ImageDraw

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

    # 1. Full logo (with tagline)
    full_trimmed = trim_rgba(raw_logo, margin=10)
    full_resized = resize_to_width(full_trimmed, 640)
    full_resized.save(BRAND_DIR / "jasolar-logo-full.webp", "WEBP", quality=92, method=6)
    full_resized.save(BRAND_DIR / "jasolar-logo-full.png", "PNG", optimize=True)

    # 2. Mark only (sunburst + JA + SOLAR, cropped cleanly above the tagline at y=795)
    mark_crop = raw_logo.crop((0, 0, raw_logo.width, 795))
    mark_trimmed = trim_rgba(mark_crop, margin=10)
    mark_resized = resize_to_width(mark_trimmed, 440)
    mark_resized.save(BRAND_DIR / "jasolar-logo-mark.webp", "WEBP", quality=92, method=6)
    mark_resized.save(BRAND_DIR / "jasolar-logo-mark.png", "PNG", optimize=True)

    # 3. Favicons & App Icons on clean white surface for universal light/dark tab contrast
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

    # Multi-size favicon.ico
    icon_48.save(
        PUBLIC_DIR / "favicon.ico",
        format="ICO",
        sizes=[(16, 16), (32, 32), (48, 48)],
    )

    # 4. Open Graph social image (1200x630) using hero-solar-drone (fallback hero-solar) + clean white brand plate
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

    # Left directional navy scrim for clean brand contrast
    scrim = Image.new("RGBA", (target_w, target_h), (0, 0, 0, 0))
    scrim_draw = ImageDraw.Draw(scrim)
    for x in range(720):
        alpha = int(215 * (1.0 - (x / 720.0) ** 1.35))
        scrim_draw.line([(x, 0), (x, target_h)], fill=(11, 25, 44, alpha))
    og_comp = Image.alpha_composite(og_bg, scrim)

    # Clean white architectural brand card on left
    plate_w, plate_h = 460, 350
    plate_x, plate_y = 64, (target_h - plate_h) // 2
    plate = Image.new("RGBA", (target_w, target_h), (0, 0, 0, 0))
    plate_draw = ImageDraw.Draw(plate)
    plate_draw.rounded_rectangle(
        [(plate_x, plate_y), (plate_x + plate_w, plate_y + plate_h)],
        radius=12,
        fill=(255, 255, 255, 248),
    )
    # Thin solar gold top accent rule inside plate
    plate_draw.rectangle(
        [(plate_x + 36, plate_y + 28), (plate_x + 116, plate_y + 32)],
        fill=(242, 183, 5, 255),
    )
    og_comp = Image.alpha_composite(og_comp, plate)

    # Place full logo cleanly centered in plate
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


def process_photos() -> dict[str, dict]:
    specs = {
        "hero-solar-drone": {
            "source": "hero-solar-drone.png",
            "widths": [640, 1024, 1600],
            "object_position": "object-pos-center",
        },
        "solar-family-lifestyle": {
            "source": "solar-family-lifestyle.png",
            "widths": [640, 1024, 1600],
            "object_position": "object-pos-family",
        },
        "hero-jasolar-model": {
            "source": "hero-jasolar-model.png",
            "widths": [640, 1024, 1672],
            "object_position": "object-pos-model",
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
            "source": "solar-engineers.png",
            "widths": [640, 1024, 1600],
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
    }

    manifest: dict[str, dict] = {}
    for key, cfg in specs.items():
        src_path = resolve_ref_file(cfg["source"])
        if not src_path.exists():
            raise FileNotFoundError(f"Missing reference photo: {src_path}")

        img = Image.open(src_path).convert("RGB")
        orig_w, orig_h = img.size

        variants: dict[int, str] = {}
        for target_w in sorted(set(cfg["widths"])):
            actual_w = min(target_w, orig_w)
            resized = resize_to_width(img, actual_w)
            out_name = f"{key}-{actual_w}w.webp"
            out_path = PHOTOS_DIR / out_name
            resized.save(out_path, "WEBP", quality=84, method=6)
            variants[actual_w] = f"assets/images/photos/{out_name}"

        # Also save canonical base filename at max configured variant width
        largest_w = max(variants.keys())
        canonical_name = f"{key}.webp"
        resize_to_width(img, largest_w).save(
            PHOTOS_DIR / canonical_name, "WEBP", quality=84, method=6
        )

        canonical_h = round(orig_h * (largest_w / float(orig_w)))
        manifest[key] = {
            "src": f"assets/images/photos/{canonical_name}",
            "width": largest_w,
            "height": canonical_h,
            "object_position": cfg["object_position"],
            "variants": variants,
        }
        print(f"Optimized {key}: {largest_w}x{canonical_h}, variants={list(variants.keys())}")

    return manifest


def write_php_manifest(manifest: dict[str, dict]) -> None:
    lines = [
        "<?php",
        "declare(strict_types=1);",
        "",
        "/**",
        " * Auto-generated by scripts/optimize-assets.py.",
        " * Maps centralized image keys to WebP paths, natural dimensions, and responsive variants.",
        " */",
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
