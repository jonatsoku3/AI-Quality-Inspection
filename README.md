# ![AI Quality Inspection](docs/neon/cover.svg?v=action1)

[Inspection engine](ai-service/app/engine.py) · [API tests](tests/Feature/InspectionTest.php) · [Model setup](docs/production-inspection.md)

An operator uploads a part image and reviews a pass/fail decision alongside detected regions, classification votes and processing time. Laravel 12 (PHP) handles the operator workflow. A separate FastAPI service processes the image in Python.

<details>
<summary><strong>แนะนำโปรเจกต์ภาษาไทย</strong></summary>

ระบบต้นแบบสำหรับตรวจชิ้นงานจากภาพ เปิดแดชบอร์ดแล้วลอง **Load OK sample** และ **Load NG sample** เพื่อเทียบตำแหน่งที่ตรวจพบ ผลโหวต และเวลาประมวลผล ภาพจำลองใช้สาธิตขั้นตอนการตรวจ ยังไม่มีผลวัดความแม่นยำจากสายการผลิตจริง

</details>

## How a decision is made

![Laravel receives the image, FastAPI inspects regions and the operator reviews the verdict.](docs/neon/flow.svg)

1. The [Laravel controller](app/Http/Controllers/InspectionController.php) validates the upload and inspection parameters.
2. The [service client](app/Services/Inspection/InspectionServiceClient.php) sends the image and settings to the Python [inspection endpoint](ai-service/app/main.py).
3. The engine evaluates image regions and combines votes into a verdict. The UI shows the intermediate results so the operator can review the decision.

### Sample images

| OK sample | NG sample |
| :---: | :---: |
| ![Synthetic part without the example defect](public/samples/inspection-ok.png) | ![Synthetic part with example defects](public/samples/inspection-ng.png) |

**Demo scope** · Bootstrap mode uses deterministic image processing and handcrafted examples. The sample images illustrate the workflow. Production accuracy has not been established. The trained path requires YOLO weights, a TorchScript embedding model and a labeled reference index.

## Run locally

Use PHP 8.2+ with Composer and Python 3.11. In a fresh checkout, run the following in PowerShell.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Set these values in the local `.env` before starting Laravel.

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
INSPECTION_DRIVER=service
INSPECTION_SERVICE_URL=http://127.0.0.1:8081
```

Start the Python service from the repository root in one terminal.

```powershell
cd ai-service
python -m venv .venv
.\.venv\Scripts\python -m pip install -r requirements.txt
$env:AI_BOOTSTRAP_MODE = "auto"
.\.venv\Scripts\python -m uvicorn app.main:app --host 127.0.0.1 --port 8081
```

In a second terminal at the repository root, run `php artisan serve`. Open [the dashboard](http://127.0.0.1:8000) and compare **Load OK sample** with **Load NG sample**. Check [service health](http://127.0.0.1:8081/health) if the dashboard cannot reach Python.

## Test the integration

Run `php artisan test --filter=InspectionTest` to check the mock response structure and a simulated service request. These tests cover the web integration. Model evaluation requires separate labeled images.

This repository is a portfolio snapshot. The [Laravel framework](https://github.com/laravel/framework) is available under the MIT license.

---

[← jonatsoku3](https://github.com/jonatsoku3) &nbsp; · &nbsp; **02 / 06** &nbsp; · &nbsp; [Next project — WatchTogether →](https://github.com/jonatsoku3/youtubeplue)
