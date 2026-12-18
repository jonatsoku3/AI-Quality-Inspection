# Software AI Inspection: Start Here

This project is ready to run even if you do not have real data or trained models yet.

## Start Everything

```powershell
.\scripts\start-inspection.ps1
```

Open:

```text
http://127.0.0.1:8000
```

Click:

- `Load OK sample`
- `Load NG sample`

The Python AI service runs in bootstrap mode on:

```text
http://127.0.0.1:8081
```

## Stop Everything

```powershell
.\scripts\stop-inspection.ps1
```

## What You Have Now

- Laravel dashboard for inspection operators.
- Python AI service with no-model bootstrap inspection.
- Built-in OK/NG sample images.
- Production path for real SAHI/YOLO + SNN models.

## What Still Requires Real Production Data

Bootstrap mode is only a starter. To reject real parts on a production line, collect real camera images and train:

- YOLO detector weights for defect boxes.
- TorchScript embedding model for ROI similarity.
- SNN reference index from real labeled ROI images.
