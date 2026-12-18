from __future__ import annotations

import time
from collections import Counter
from dataclasses import dataclass
from io import BytesIO
from pathlib import Path
from typing import Any

import numpy as np
from PIL import Image

from .settings import Settings


class ModelNotConfigured(RuntimeError):
    pass


def _require_file(path: Path | None, label: str) -> Path:
    if path is None:
        raise ModelNotConfigured(f"{label} path is not configured.")

    if not path.exists():
        raise ModelNotConfigured(f"{label} file does not exist: {path}")

    return path


def _normalize(vector: np.ndarray) -> np.ndarray:
    vector = vector.astype(np.float32).reshape(-1)
    norm = float(np.linalg.norm(vector))

    if norm <= 1e-12:
        return vector

    return vector / norm


def sahi_tile_count(width: int, height: int, tile_size: int, overlap: float) -> dict[str, int | float]:
    step = max(1, round(tile_size * (1 - overlap)))
    columns = max(1, int(np.ceil(max(1, width - tile_size) / step)) + 1)
    rows = max(1, int(np.ceil(max(1, height - tile_size) / step)) + 1)

    return {
        "columns": columns,
        "rows": rows,
        "total": columns * rows,
        "tile_size": tile_size,
        "overlap": round(overlap, 2),
    }


class TorchScriptEmbedder:
    def __init__(self, model_path: Path, device: str) -> None:
        import torch

        self.torch = torch
        self.device = device
        self.model = torch.jit.load(str(model_path), map_location=device)
        self.model.eval()

    def embed(self, image: Image.Image) -> np.ndarray:
        image = image.convert("RGB").resize((224, 224))
        array = np.asarray(image).astype(np.float32) / 255.0
        mean = np.asarray([0.485, 0.456, 0.406], dtype=np.float32)
        std = np.asarray([0.229, 0.224, 0.225], dtype=np.float32)
        array = (array - mean) / std
        tensor = self.torch.from_numpy(array.transpose(2, 0, 1)).unsqueeze(0).to(self.device)

        with self.torch.no_grad():
            output = self.model(tensor)

        if isinstance(output, (tuple, list)):
            output = output[0]

        return output.detach().cpu().float().numpy().reshape(-1)


class ReferenceIndex:
    def __init__(self, index_path: Path) -> None:
        data = np.load(index_path, allow_pickle=True)
        embeddings = data["embeddings"].astype(np.float32)

        if embeddings.ndim != 2 or embeddings.shape[0] == 0:
            raise ModelNotConfigured("Reference index has no embeddings.")

        self.embeddings = np.vstack([_normalize(row) for row in embeddings])
        self.labels = np.asarray(data["labels"]).astype(str)

        if self.embeddings.shape[0] != self.labels.shape[0]:
            raise ModelNotConfigured("Reference index embeddings and labels length differ.")

    def nearest(self, vector: np.ndarray, k: int) -> list[dict[str, Any]]:
        vector = _normalize(vector)
        similarities = self.embeddings @ vector
        order = np.argsort(-similarities)[:k]

        return [
            {
                "rank": rank + 1,
                "label": str(self.labels[index]),
                "distance": round(float(1.0 - similarities[index]), 4),
            }
            for rank, index in enumerate(order)
        ]


@dataclass
class DetectionRuntime:
    model: Any
    threshold: float


class BootstrapInspectionEngine:
    """No-artifact starter engine for users who do not have data or models yet.

    This is real image processing, not a random mock. It detects high-saturation
    visual anomalies and classifies ROIs with handcrafted nearest-neighbor
    prototypes. Replace it with trained SAHI/YOLO + TorchScript SNN as soon as
    real line images are available.
    """

    def __init__(self, normal_labels: set[str]) -> None:
        self.normal_labels = normal_labels
        self.prototypes = self._prototypes()

    def inspect(
        self,
        image: Image.Image,
        filename: str,
        mode: str,
        tile_size: int,
        overlap: float,
        neighbors: int,
        object_threshold: float,
        classification_threshold: float,
        inspection_id: str,
    ) -> dict[str, Any]:
        width, height = image.size
        tiles = sahi_tile_count(width, height, tile_size, overlap)

        object_start = time.perf_counter()
        detections = self._detect(image, tile_size, overlap, object_threshold, mode)
        object_latency = round((time.perf_counter() - object_start) * 1000)

        snn_start = time.perf_counter()
        roi_votes = self._classify_rois(image, detections, neighbors)
        majority = self._majority(roi_votes)
        snn_latency = round((time.perf_counter() - snn_start) * 1000)

        effective_classification_threshold = min(classification_threshold, 0.6)
        defect_rois = [
            roi for roi in roi_votes
            if roi["majority_label"] not in self.normal_labels
            and roi["confidence"] >= effective_classification_threshold
        ]
        verdict = "NG" if defect_rois else "OK"
        confidence = self._decision_confidence(detections, roi_votes, verdict)

        return {
            "inspection_id": inspection_id,
            "source": {
                "name": filename,
                "width": width,
                "height": height,
            },
            "settings": {
                "mode": mode,
                "tile_size": tile_size,
                "overlap": round(overlap, 2),
                "neighbors": neighbors,
                "object_threshold": round(object_threshold, 2),
                "classification_threshold": round(classification_threshold, 2),
            },
            "object_sahi": {
                "model": "bootstrap-cv-color-anomaly",
                "tiles": tiles,
                "detections": detections,
                "latency_ms": object_latency,
            },
            "classification_snn": {
                "model": "bootstrap-handcrafted-snn",
                "support_samples": len(self.prototypes),
                "roi_votes": roi_votes,
                "majority": majority,
                "latency_ms": snn_latency,
            },
            "decision": {
                "verdict": verdict,
                "label": majority["label"],
                "confidence": confidence,
                "severity": self._severity(verdict, confidence, len(defect_rois)),
                "summary": f"{verdict} from {len(detections)} bootstrap detections and {len(defect_rois)} SNN-majority defect ROIs",
            },
        }

    def _detect(
        self,
        image: Image.Image,
        tile_size: int,
        overlap: float,
        threshold: float,
        mode: str,
    ) -> list[dict[str, Any]]:
        rgb = np.asarray(image.convert("RGB")).astype(np.float32)
        red = rgb[:, :, 0]
        green = rgb[:, :, 1]
        blue = rgb[:, :, 2]
        value = np.max(rgb, axis=2)
        minimum = np.min(rgb, axis=2)
        saturation = (value - minimum) / np.maximum(value, 1.0)

        red_or_orange = (
            (red > 135)
            & (red > green + 32)
            & (red > blue + 42)
            & (saturation > 0.24)
        )
        yellow_or_brown = (
            (red > 135)
            & (green > 80)
            & (blue < 145)
            & (red > blue + 35)
            & (saturation > 0.22)
        )
        mask = red_or_orange | yellow_or_brown

        if mode == "strict":
            mask = mask | ((saturation > 0.34) & (value > 100) & (red > blue + 25))
        elif mode == "fast":
            mask = mask & (value > 130)

        detections = []
        min_area = max(18, int((image.width * image.height) * 0.000025))
        max_area = int((image.width * image.height) * 0.12)
        step = max(1, round(tile_size * (1 - overlap)))

        for component in self._components(self._dilate(mask, 2), min_area, max_area):
            x, y, width, height, area = component
            roi = rgb[y:y + height, x:x + width]
            roi_mask = mask[y:y + height, x:x + width]

            if roi.size == 0 or roi_mask.sum() == 0:
                continue

            mean = roi[roi_mask].mean(axis=0)
            aspect = width / max(1, height)
            sat_score = float(np.mean(saturation[y:y + height, x:x + width][roi_mask]))
            contrast = float(np.std(roi[roi_mask]))
            score = min(0.99, 0.48 + (sat_score * 0.22) + min(0.18, area / max(1, min_area) * 0.025) + min(0.12, contrast / 255))

            if score < threshold:
                continue

            label = self._label_from_component(mean, aspect)
            detections.append({
                "id": f"D{len(detections) + 1:02d}",
                "label": label,
                "score": round(float(score), 4),
                "box": {
                    "x": int(x),
                    "y": int(y),
                    "width": int(width),
                    "height": int(height),
                },
                "tile": {
                    "row": int(y // step) + 1,
                    "column": int(x // step) + 1,
                },
            })

        detections.sort(key=lambda item: item["score"], reverse=True)

        return detections[:25]

    def _components(self, mask: np.ndarray, min_area: int, max_area: int) -> list[tuple[int, int, int, int, int]]:
        height, width = mask.shape
        visited = np.zeros_like(mask, dtype=bool)
        components: list[tuple[int, int, int, int, int]] = []
        ys, xs = np.nonzero(mask)

        for start_y, start_x in zip(ys.tolist(), xs.tolist()):
            if visited[start_y, start_x]:
                continue

            stack = [(start_y, start_x)]
            visited[start_y, start_x] = True
            min_x = max_x = start_x
            min_y = max_y = start_y
            area = 0

            while stack:
                y, x = stack.pop()
                area += 1
                min_x = min(min_x, x)
                max_x = max(max_x, x)
                min_y = min(min_y, y)
                max_y = max(max_y, y)

                for ny in (y - 1, y, y + 1):
                    if ny < 0 or ny >= height:
                        continue

                    for nx in (x - 1, x, x + 1):
                        if nx < 0 or nx >= width or visited[ny, nx] or not mask[ny, nx]:
                            continue

                        visited[ny, nx] = True
                        stack.append((ny, nx))

            if min_area <= area <= max_area:
                components.append((min_x, min_y, max_x - min_x + 1, max_y - min_y + 1, area))

        return components

    def _dilate(self, mask: np.ndarray, iterations: int) -> np.ndarray:
        result = mask.copy()

        for _ in range(iterations):
            expanded = result.copy()

            for dy in (-1, 0, 1):
                for dx in (-1, 0, 1):
                    if dx == 0 and dy == 0:
                        continue

                    source = result[
                        max(0, -dy): result.shape[0] - max(0, dy),
                        max(0, -dx): result.shape[1] - max(0, dx),
                    ]
                    target = expanded[
                        max(0, dy): expanded.shape[0] - max(0, -dy),
                        max(0, dx): expanded.shape[1] - max(0, -dx),
                    ]
                    target |= source

            result = expanded

        return result

    def _label_from_component(self, mean: np.ndarray, aspect: float) -> str:
        red, green, blue = mean.tolist()

        if red > 150 and green < 120 and aspect >= 1.7:
            return "scratch"

        if red > 150 and green < 120:
            return "missing-part"

        if red > 140 and green > 80 and blue < 130:
            return "stain"

        return "edge-chip"

    def _classify_rois(self, image: Image.Image, detections: list[dict[str, Any]], neighbors: int) -> list[dict[str, Any]]:
        rows = []

        for detection in detections:
            box = detection["box"]
            left = max(0, int(box["x"]))
            top = max(0, int(box["y"]))
            right = min(image.width, int(box["x"] + box["width"]))
            bottom = min(image.height, int(box["y"] + box["height"]))

            if right <= left or bottom <= top:
                continue

            crop = image.crop((left, top, right, bottom))
            vector = self._features(crop, box)
            nearest = self._nearest(vector, neighbors)
            counts = Counter(item["label"] for item in nearest)
            majority_label, majority_votes = counts.most_common(1)[0]

            rows.append({
                "roi_id": detection["id"],
                "object_label": detection["label"],
                "majority_label": majority_label,
                "majority_votes": majority_votes,
                "total_votes": neighbors,
                "confidence": round(majority_votes / max(1, neighbors), 4),
                "neighbors": nearest,
            })

        return rows

    def _features(self, image: Image.Image, box: dict[str, Any]) -> np.ndarray:
        rgb = np.asarray(image.convert("RGB")).astype(np.float32)
        value = np.max(rgb, axis=2)
        minimum = np.min(rgb, axis=2)
        saturation_map = (value - minimum) / np.maximum(value, 1.0)
        red = rgb[:, :, 0]
        green = rgb[:, :, 1]
        blue = rgb[:, :, 2]
        anomaly_mask = (
            (saturation_map > 0.22)
            & (value > 95)
            & (red > blue + 28)
            & ((red > green + 22) | (green > blue + 28))
        )

        if int(anomaly_mask.sum()) >= 8:
            pixels = rgb[anomaly_mask]
            saturation = float(np.mean(saturation_map[anomaly_mask]))
        else:
            pixels = rgb.reshape(-1, 3)
            saturation = float(np.mean(saturation_map))

        mean = pixels.mean(axis=0) / 255.0
        aspect = min(5.0, float(box["width"]) / max(1.0, float(box["height"]))) / 5.0
        area_signal = min(1.0, (float(box["width"]) * float(box["height"])) / 12000.0)

        return np.asarray([mean[0], mean[1], mean[2], saturation, aspect, area_signal], dtype=np.float32)

    def _nearest(self, vector: np.ndarray, k: int) -> list[dict[str, Any]]:
        rows = []

        for label, prototype in self.prototypes:
            distance = float(np.linalg.norm(vector - prototype))
            rows.append({"label": label, "distance": distance})

        rows.sort(key=lambda item: item["distance"])

        return [
            {
                "rank": index + 1,
                "label": item["label"],
                "distance": round(item["distance"], 4),
            }
            for index, item in enumerate(rows[:k])
        ]

    def _prototypes(self) -> list[tuple[str, np.ndarray]]:
        raw = [
            ("normal", [0.72, 0.74, 0.76, 0.08, 0.20, 0.10]),
            ("normal", [0.63, 0.66, 0.70, 0.10, 0.28, 0.16]),
            ("cosmetic-pass", [0.78, 0.72, 0.68, 0.16, 0.18, 0.08]),
            ("scratch", [0.84, 0.16, 0.12, 0.72, 0.70, 0.05]),
            ("scratch", [0.78, 0.10, 0.10, 0.80, 0.92, 0.04]),
            ("scratch", [0.86, 0.12, 0.10, 0.82, 0.52, 0.08]),
            ("scratch", [0.82, 0.18, 0.12, 0.74, 0.34, 0.14]),
            ("stain", [0.78, 0.48, 0.08, 0.64, 0.24, 0.10]),
            ("stain", [0.88, 0.55, 0.15, 0.58, 0.20, 0.18]),
            ("stain", [0.82, 0.42, 0.07, 0.70, 0.16, 0.12]),
            ("stain", [0.90, 0.50, 0.12, 0.62, 0.28, 0.16]),
            ("edge-chip", [0.82, 0.28, 0.10, 0.62, 0.30, 0.07]),
            ("missing-part", [0.70, 0.12, 0.10, 0.78, 0.22, 0.12]),
            ("missing-part", [0.76, 0.10, 0.09, 0.82, 0.18, 0.20]),
            ("missing-part", [0.88, 0.14, 0.12, 0.76, 0.24, 0.10]),
        ]

        return [(label, np.asarray(values, dtype=np.float32)) for label, values in raw]

    def _majority(self, roi_votes: list[dict[str, Any]]) -> dict[str, Any]:
        if not roi_votes:
            return {
                "label": "normal",
                "votes": 0,
                "total": 0,
                "confidence": 1.0,
                "distribution": {"normal": 1},
            }

        counts = Counter(roi["majority_label"] for roi in roi_votes)
        label, votes = counts.most_common(1)[0]
        total = len(roi_votes)

        return {
            "label": label,
            "votes": votes,
            "total": total,
            "confidence": round(votes / max(1, total), 4),
            "distribution": dict(counts),
        }

    def _decision_confidence(self, detections: list[dict[str, Any]], roi_votes: list[dict[str, Any]], verdict: str) -> float:
        if not detections:
            return 0.96

        object_score = max(float(item["score"]) for item in detections)
        snn_score = max((float(item["confidence"]) for item in roi_votes), default=1.0 if verdict == "OK" else 0.5)

        return round(min(0.97, (object_score * 0.5) + (snn_score * 0.5)), 4)

    def _severity(self, verdict: str, confidence: float, defect_count: int) -> str:
        if verdict == "OK":
            return "clear"

        if confidence >= 0.86 or defect_count >= 4:
            return "critical"

        if confidence >= 0.74 or defect_count >= 2:
            return "major"

        return "minor"


class InspectionEngine:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self._detection_runtime: DetectionRuntime | None = None
        self._embedder: TorchScriptEmbedder | None = None
        self._reference_index: ReferenceIndex | None = None
        self._bootstrap = BootstrapInspectionEngine(settings.normal_labels)

    def health(self) -> dict[str, Any]:
        model_status = self.settings.model_status()
        mode = "bootstrap" if self.settings.should_use_bootstrap() else "model"

        return {
            "status": "ok",
            "configured": self.settings.should_use_bootstrap() or all(model_status.values()),
            "mode": mode,
            "models": model_status,
            "device": self.settings.device,
        }

    def inspect(
        self,
        image_bytes: bytes,
        filename: str,
        mode: str,
        tile_size: int,
        overlap: float,
        neighbors: int,
        object_threshold: float,
        classification_threshold: float,
    ) -> dict[str, Any]:
        if len(image_bytes) > self.settings.max_image_mb * 1024 * 1024:
            raise ValueError(f"Image exceeds {self.settings.max_image_mb} MB.")

        image = Image.open(BytesIO(image_bytes)).convert("RGB")
        width, height = image.size
        inspection_id = "SAI-" + time.strftime("%y%m%d") + "-" + str(abs(hash((filename, len(image_bytes)))))[0:6]
        tiles = sahi_tile_count(width, height, tile_size, overlap)

        if self.settings.should_use_bootstrap():
            return self._bootstrap.inspect(
                image=image,
                filename=filename,
                mode=mode,
                tile_size=tile_size,
                overlap=overlap,
                neighbors=neighbors,
                object_threshold=object_threshold,
                classification_threshold=classification_threshold,
                inspection_id=inspection_id,
            )

        object_start = time.perf_counter()
        detections = self._detect(image, tile_size, overlap, object_threshold)
        object_latency = round((time.perf_counter() - object_start) * 1000)

        snn_start = time.perf_counter()
        roi_votes = self._classify_rois(image, detections, neighbors)
        majority = self._majority(roi_votes)
        snn_latency = round((time.perf_counter() - snn_start) * 1000)

        defect_rois = [
            roi for roi in roi_votes
            if roi["majority_label"] not in self.settings.normal_labels
            and roi["confidence"] >= classification_threshold
        ]
        verdict = "NG" if defect_rois else "OK"
        confidence = self._decision_confidence(detections, roi_votes, verdict)

        return {
            "inspection_id": inspection_id,
            "source": {
                "name": filename,
                "width": width,
                "height": height,
            },
            "settings": {
                "mode": mode,
                "tile_size": tile_size,
                "overlap": round(overlap, 2),
                "neighbors": neighbors,
                "object_threshold": round(object_threshold, 2),
                "classification_threshold": round(classification_threshold, 2),
            },
            "object_sahi": {
                "model": f"{self.settings.object_model_type}:{self.settings.object_model_path}",
                "tiles": tiles,
                "detections": detections,
                "latency_ms": object_latency,
            },
            "classification_snn": {
                "model": f"torchscript:{self.settings.embedding_model_path}",
                "support_samples": self._reference().embeddings.shape[0],
                "roi_votes": roi_votes,
                "majority": majority,
                "latency_ms": snn_latency,
            },
            "decision": {
                "verdict": verdict,
                "label": majority["label"],
                "confidence": confidence,
                "severity": self._severity(verdict, confidence, len(defect_rois)),
                "summary": f"{verdict} from {len(detections)} SAHI detections and {len(defect_rois)} SNN-majority defect ROIs",
            },
        }

    def _detector(self, threshold: float) -> Any:
        model_path = _require_file(self.settings.object_model_path, "OBJECT_MODEL_PATH")

        if self._detection_runtime and self._detection_runtime.threshold == threshold:
            return self._detection_runtime.model

        from sahi import AutoDetectionModel

        model = AutoDetectionModel.from_pretrained(
            model_type=self.settings.object_model_type,
            model_path=str(model_path),
            confidence_threshold=threshold,
            device=self.settings.device,
        )
        self._detection_runtime = DetectionRuntime(model=model, threshold=threshold)

        return model

    def _embedder_model(self) -> TorchScriptEmbedder:
        if self._embedder is None:
            self._embedder = TorchScriptEmbedder(
                _require_file(self.settings.embedding_model_path, "SNN_MODEL_PATH"),
                self.settings.device,
            )

        return self._embedder

    def _reference(self) -> ReferenceIndex:
        if self._reference_index is None:
            self._reference_index = ReferenceIndex(
                _require_file(self.settings.reference_index_path, "SNN_REFERENCE_INDEX_PATH")
            )

        return self._reference_index

    def _detect(self, image: Image.Image, tile_size: int, overlap: float, threshold: float) -> list[dict[str, Any]]:
        from sahi.predict import get_sliced_prediction

        detector = self._detector(threshold)
        result = get_sliced_prediction(
            np.asarray(image),
            detector,
            slice_height=tile_size,
            slice_width=tile_size,
            overlap_height_ratio=overlap,
            overlap_width_ratio=overlap,
        )
        annotations = result.to_coco_annotations()
        step = max(1, round(tile_size * (1 - overlap)))
        detections = []

        for index, annotation in enumerate(annotations):
            x, y, width, height = annotation["bbox"]
            detections.append({
                "id": f"D{index + 1:02d}",
                "label": str(annotation["category_name"]),
                "score": round(float(annotation["score"]), 4),
                "box": {
                    "x": round(float(x), 2),
                    "y": round(float(y), 2),
                    "width": round(float(width), 2),
                    "height": round(float(height), 2),
                },
                "tile": {
                    "row": int(y // step) + 1,
                    "column": int(x // step) + 1,
                },
            })

        return detections

    def _classify_rois(self, image: Image.Image, detections: list[dict[str, Any]], neighbors: int) -> list[dict[str, Any]]:
        embedder = self._embedder_model()
        reference = self._reference()
        rows = []

        for detection in detections:
            box = detection["box"]
            left = max(0, int(box["x"]))
            top = max(0, int(box["y"]))
            right = min(image.width, int(box["x"] + box["width"]))
            bottom = min(image.height, int(box["y"] + box["height"]))

            if right <= left or bottom <= top:
                continue

            crop = image.crop((left, top, right, bottom))
            nearest = reference.nearest(embedder.embed(crop), neighbors)
            counts = Counter(item["label"] for item in nearest)
            majority_label, majority_votes = counts.most_common(1)[0]

            rows.append({
                "roi_id": detection["id"],
                "object_label": detection["label"],
                "majority_label": majority_label,
                "majority_votes": majority_votes,
                "total_votes": neighbors,
                "confidence": round(majority_votes / max(1, neighbors), 4),
                "neighbors": nearest,
            })

        return rows

    def _majority(self, roi_votes: list[dict[str, Any]]) -> dict[str, Any]:
        if not roi_votes:
            return {
                "label": "normal",
                "votes": 0,
                "total": 0,
                "confidence": 1.0,
                "distribution": {"normal": 1},
            }

        counts = Counter(roi["majority_label"] for roi in roi_votes)
        label, votes = counts.most_common(1)[0]
        total = len(roi_votes)

        return {
            "label": label,
            "votes": votes,
            "total": total,
            "confidence": round(votes / max(1, total), 4),
            "distribution": dict(counts),
        }

    def _decision_confidence(self, detections: list[dict[str, Any]], roi_votes: list[dict[str, Any]], verdict: str) -> float:
        if not detections:
            return 0.99

        object_score = max(float(item["score"]) for item in detections)
        snn_score = max((float(item["confidence"]) for item in roi_votes), default=1.0 if verdict == "OK" else 0.5)

        return round(min(0.99, (object_score * 0.5) + (snn_score * 0.5)), 4)

    def _severity(self, verdict: str, confidence: float, defect_count: int) -> str:
        if verdict == "OK":
            return "clear"

        if confidence >= 0.86 or defect_count >= 4:
            return "critical"

        if confidence >= 0.74 or defect_count >= 2:
            return "major"

        return "minor"
