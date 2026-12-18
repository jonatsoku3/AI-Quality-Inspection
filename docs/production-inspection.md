# Production Software AI Inspection

The Laravel app now supports two drivers:

- `mock`: local demo mode for UI development.
- `service`: production mode that sends the uploaded image to the Python AI service.

Use this in production:

```env
INSPECTION_DRIVER=service
INSPECTION_SERVICE_URL=http://127.0.0.1:8081
INSPECTION_SERVICE_TOKEN=change-me
INSPECTION_SERVICE_TIMEOUT=120
```

The Python service needs three artifacts before it can inspect real parts:

1. Object detector weights, usually a YOLO `.pt` model trained on your defect boxes.
2. TorchScript embedding model trained with contrastive, triplet, or Siamese loss for ROI similarity.
3. Reference index generated from labeled ROI examples with `ai-service/tools/build_reference_index.py`.

If you have no data or model files yet, run the Python service with:

```env
AI_BOOTSTRAP_MODE=auto
```

In that mode the service uses deterministic image processing and handcrafted SNN prototypes. It is useful for first-run workflow testing and obvious visual defects, but it is not a substitute for training on your real camera/part data.

Recommended commissioning flow:

1. Collect images from the actual camera, lighting, lens, working distance, and part position.
2. Label object boxes for defects such as `scratch`, `dent`, `stain`, `edge-chip`, `missing-part`.
3. Train detector, validate recall first, then precision.
4. Train/export the embedding model and build the SNN reference index from approved ROI examples.
5. Run a golden-set test before enabling rejection: report false accept, false reject, latency, and per-class confusion.
6. Lock camera exposure, focus, lighting, trigger timing, and part fixture before treating results as production decisions.

The system intentionally returns `503` when model paths or reference index are missing. That prevents production from silently using fake inspection results.

References used for the production service integration:

- SAHI sliced inference: https://obss.github.io/sahi/notebooks/inference_for_ultralytics/
- SAHI prediction output contract: https://obss.github.io/sahi/prediction/
- FastAPI file uploads: https://fastapi.tiangolo.com/tutorial/request-files/
