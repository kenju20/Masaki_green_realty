#!/usr/bin/env python3
"""Convert listing photos to WebP for the website (F10, DEC-078).

Run on the developer's machine (needs Python 3 and Pillow: pip install Pillow).
Not part of the website build and not uploaded to the server.

  python3 scripts/photos_to_webp.py

Reads the original photos in plan/assets/photos-original/ (e.g. mgr-0001-1.jpg)
and writes src/assets/photos/<name>-800.webp and <name>-1600.webp. A photo is
never enlarged: if it is narrower than a target width, that size is skipped and
the largest copy is made at the photo's own width. Existing outputs are rebuilt.
After the Laravel backend exists, uploads are converted on the server (B6).

Since F25 only the decorative photos in KEEP are bundled with the website (Home, Services
and About); listing photos come from the uploads folder.
"""
from pathlib import Path
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "plan" / "assets" / "photos-original"
OUT = ROOT / "src" / "assets" / "photos"
SIZES = [(800, 70), (1600, 72)]  # (width px, WebP quality)
# The only photos bundled with the website (F25): Home, the Services tiles and About
KEEP = {"mgr-0001-11", "mgr-0001-2", "mgr-0002-1", "mgr-0003-1", "mgr-0004-1", "mgr-0007-1"}


def convert(path: Path) -> list[tuple[str, int]]:
    im = ImageOps.exif_transpose(Image.open(path)).convert("RGB")
    made = []
    for width, quality in SIZES:
        if width > SIZES[0][0] and im.width <= SIZES[0][0]:
            continue  # small photo: the smallest copy already holds its full size
        w = min(width, im.width)  # never enlarge
        out = OUT / f"{path.stem}-{width}.webp"
        im.resize((w, round(im.height * w / im.width)), Image.LANCZOS).save(out, "WEBP", quality=quality, method=6)
        made.append((out.name, out.stat().st_size))
    return made


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    total_in = total_out = 0
    for path in [p for p in sorted(SRC.glob("*.jp*g")) + sorted(SRC.glob("*.png")) if p.stem in KEEP]:
        total_in += path.stat().st_size
        for name, size in convert(path):
            total_out += size
            print(f"{name:32} {size // 1024:4} KB")
    print(f"originals {total_in / 1e6:.1f} MB -> webp {total_out / 1e6:.1f} MB")


if __name__ == "__main__":
    main()
