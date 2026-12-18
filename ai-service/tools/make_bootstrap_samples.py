from __future__ import annotations

import argparse
from pathlib import Path

from PIL import Image, ImageDraw


def draw_part(has_defects: bool) -> Image.Image:
    image = Image.new("RGB", (1440, 900), "#111827")
    draw = ImageDraw.Draw(image)

    for x in range(0, 1441, 180):
        draw.line((x, 0, x, 900), fill="#263244", width=2)

    for y in range(0, 901, 150):
        draw.line((0, y, 1440, y), fill="#263244", width=2)

    outer = [(315, 250), (1125, 250), (1210, 336), (1210, 656), (1124, 742), (315, 742), (230, 656), (230, 336)]
    inner = [(363, 318), (1077, 318), (1134, 376), (1134, 616), (1076, 674), (363, 674), (306, 616), (306, 376)]
    draw.polygon(outer, fill="#aab7c6")
    draw.polygon(inner, fill="#edf2f7", outline="#64748b")
    draw.line(inner + [inner[0]], fill="#64748b", width=10)

    for cx, cy in [(420, 438), (1020, 438), (420, 562), (1020, 562)]:
        draw.ellipse((cx - 54, cy - 54, cx + 54, cy + 54), fill="#cbd5e1", outline="#64748b", width=10)

    draw.rounded_rectangle((560, 405, 880, 595), radius=28, fill="#cbd5e1", outline="#64748b", width=10)
    draw.line((680, 500, 845, 500), fill="#475569", width=16)

    if has_defects:
        draw.line((765, 350, 839, 424), fill="#dc2626", width=15)
        draw.line((535, 618, 629, 576), fill="#dc2626", width=15)
        draw.line((894, 635, 976, 685), fill="#dc2626", width=15)
        draw.ellipse((874, 364, 910, 400), fill="#d97706")
        draw.rounded_rectangle((704, 455, 776, 488), radius=4, fill="#dc2626")

    return image


def main() -> None:
    parser = argparse.ArgumentParser(description="Create built-in bootstrap inspection samples.")
    parser.add_argument("--output-dir", default="public/samples")
    args = parser.parse_args()

    output_dir = Path(args.output_dir)
    output_dir.mkdir(parents=True, exist_ok=True)
    draw_part(False).save(output_dir / "inspection-ok.png")
    draw_part(True).save(output_dir / "inspection-ng.png")
    print(f"Wrote samples to {output_dir}")


if __name__ == "__main__":
    main()
