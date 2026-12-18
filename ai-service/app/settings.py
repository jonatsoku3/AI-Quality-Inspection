from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path


def _optional_path(value: str | None) -> Path | None:
    if not value:
        return None

    return Path(value)


@dataclass(frozen=True)
class Settings:
    api_token: str | None
    bootstrap_mode: str
    device: str
    object_model_type: str
    object_model_path: Path | None
    embedding_model_path: Path | None
    reference_index_path: Path | None
    normal_labels: set[str]
    max_image_mb: int

    @classmethod
    def from_env(cls) -> "Settings":
        normal_labels = {
            label.strip()
            for label in os.getenv("SNN_NORMAL_LABELS", "normal,ok,cosmetic-pass").split(",")
            if label.strip()
        }

        return cls(
            api_token=os.getenv("INSPECTION_SERVICE_TOKEN") or None,
            bootstrap_mode=os.getenv("AI_BOOTSTRAP_MODE", "auto").lower(),
            device=os.getenv("AI_DEVICE", "cpu"),
            object_model_type=os.getenv("OBJECT_MODEL_TYPE", "ultralytics"),
            object_model_path=_optional_path(os.getenv("OBJECT_MODEL_PATH")),
            embedding_model_path=_optional_path(os.getenv("SNN_MODEL_PATH")),
            reference_index_path=_optional_path(os.getenv("SNN_REFERENCE_INDEX_PATH")),
            normal_labels=normal_labels,
            max_image_mb=int(os.getenv("MAX_IMAGE_MB", "20")),
        )

    def model_status(self) -> dict[str, bool]:
        return {
            "object_model": self.object_model_path is not None and self.object_model_path.exists(),
            "embedding_model": self.embedding_model_path is not None and self.embedding_model_path.exists(),
            "reference_index": self.reference_index_path is not None and self.reference_index_path.exists(),
        }

    def should_use_bootstrap(self) -> bool:
        if self.bootstrap_mode in {"1", "true", "yes", "on", "always"}:
            return True

        if self.bootstrap_mode in {"0", "false", "no", "off", "never"}:
            return False

        return not all(self.model_status().values())
