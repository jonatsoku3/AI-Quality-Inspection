from __future__ import annotations

from fastapi import FastAPI, File, Form, Header, HTTPException, UploadFile

from .engine import InspectionEngine, ModelNotConfigured
from .settings import Settings

settings = Settings.from_env()
engine = InspectionEngine(settings)
app = FastAPI(title="Software AI Inspection Service", version="1.0.0")


def verify_token(authorization: str | None) -> None:
    if not settings.api_token:
        return

    expected = f"Bearer {settings.api_token}"

    if authorization != expected:
        raise HTTPException(status_code=401, detail="Invalid inspection service token.")


@app.get("/health")
def health() -> dict:
    return engine.health()


@app.post("/inspect")
async def inspect(
    image: UploadFile = File(...),
    mode: str = Form("balanced"),
    tile_size: int = Form(512),
    overlap: float = Form(0.2),
    neighbors: int = Form(5),
    object_threshold: float = Form(0.62),
    classification_threshold: float = Form(0.64),
    authorization: str | None = Header(default=None),
) -> dict:
    verify_token(authorization)

    if image.content_type and not image.content_type.startswith("image/"):
        raise HTTPException(status_code=422, detail="Uploaded file must be an image.")

    try:
        return engine.inspect(
            image_bytes=await image.read(),
            filename=image.filename or "inspection-image",
            mode=mode,
            tile_size=tile_size,
            overlap=overlap,
            neighbors=neighbors if neighbors % 2 == 1 else neighbors + 1,
            object_threshold=object_threshold,
            classification_threshold=classification_threshold,
        )
    except ModelNotConfigured as exception:
        raise HTTPException(status_code=503, detail=str(exception)) from exception
    except ValueError as exception:
        raise HTTPException(status_code=422, detail=str(exception)) from exception
    except Exception as exception:
        raise HTTPException(status_code=500, detail=str(exception)) from exception
