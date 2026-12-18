# Software AI Inspection Service

This is the production inference service for the Laravel inspection UI.

It can run in two modes:

- Bootstrap mode: works immediately without model files using deterministic image-processing + handcrafted SNN prototypes. This is useful when you have no data yet.
- Model mode: uses real SAHI/YOLO and TorchScript SNN artifacts when you have trained them.

Model mode expects real model artifacts:

- `OBJECT_MODEL_PATH`: YOLO/Ultralytics detector weights used through SAHI sliced inference.
- `SNN_MODEL_PATH`: TorchScript embedding model for ROI crops.
- `SNN_REFERENCE_INDEX_PATH`: `.npz` index built from labeled reference ROI images.

## Local Run

```powershell
cd ai-service
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt

$env:AI_BOOTSTRAP_MODE="auto"
$env:AI_DEVICE="cpu"
uvicorn app.main:app --host 127.0.0.1 --port 8081
```

Then configure Laravel:

```env
INSPECTION_DRIVER=service
INSPECTION_SERVICE_URL=http://127.0.0.1:8081
INSPECTION_SERVICE_TOKEN=
```

Use the full AI dependency set only when you have YOLO/SAHI/TorchScript models:

```powershell
pip install -r requirements-ai.txt
$env:AI_BOOTSTRAP_MODE="never"
$env:OBJECT_MODEL_PATH="models/detector.pt"
$env:SNN_MODEL_PATH="models/embedder.ts"
$env:SNN_REFERENCE_INDEX_PATH="models/reference-index.npz"
```

## Built-In Starter Samples

Generate sample OK/NG images for first-run testing:

```powershell
python tools/make_bootstrap_samples.py --output-dir ../public/samples
```

## Build The SNN Reference Index

Organize known-good and known-defect ROI images by label:

```text
reference/
  normal/
    ok-001.png
  scratch/
    scratch-001.png
  dent/
    dent-001.png
```

Then run:

```powershell
python tools/build_reference_index.py `
  --reference-dir reference `
  --model models/embedder.ts `
  --output models/reference-index.npz
```

## API

- `GET /health`: model readiness and device.
- `POST /inspect`: multipart image plus inspection parameters.

The response matches the Laravel UI contract:

- `object_sahi.detections[]`
- `classification_snn.roi_votes[]`
- `decision.verdict`
