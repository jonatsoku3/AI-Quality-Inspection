from __future__ import annotations

import argparse
import sys
from pathlib import Path

import numpy as np
from PIL import Image

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from app.engine import TorchScriptEmbedder


IMAGE_EXTENSIONS = {".bmp", ".jpg", ".jpeg", ".png", ".tif", ".tiff", ".webp"}


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Build SNN reference embedding index.")
    parser.add_argument("--reference-dir", required=True, help="Folder with label subfolders, e.g. reference/normal/*.png")
    parser.add_argument("--model", required=True, help="TorchScript embedding model path.")
    parser.add_argument("--output", required=True, help="Output .npz reference index path.")
    parser.add_argument("--device", default="cpu", help="cpu or cuda:0")

    return parser.parse_args()


def main() -> None:
    args = parse_args()
    reference_dir = Path(args.reference_dir)
    output = Path(args.output)
    embedder = TorchScriptEmbedder(Path(args.model), args.device)
    embeddings: list[np.ndarray] = []
    labels: list[str] = []
    files: list[str] = []

    for label_dir in sorted(path for path in reference_dir.iterdir() if path.is_dir()):
        label = label_dir.name

        for image_path in sorted(label_dir.rglob("*")):
            if image_path.suffix.lower() not in IMAGE_EXTENSIONS:
                continue

            with Image.open(image_path) as image:
                embeddings.append(embedder.embed(image))
                labels.append(label)
                files.append(str(image_path.relative_to(reference_dir)))

    if not embeddings:
        raise SystemExit("No reference images found.")

    output.parent.mkdir(parents=True, exist_ok=True)
    np.savez_compressed(
        output,
        embeddings=np.vstack(embeddings).astype(np.float32),
        labels=np.asarray(labels),
        files=np.asarray(files),
    )
    print(f"Wrote {len(labels)} embeddings to {output}")


if __name__ == "__main__":
    main()
