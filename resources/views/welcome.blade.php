<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Software AI Inspection</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f5f7fb;
            --panel: #ffffff;
            --panel-soft: #f8fafc;
            --ink: #111827;
            --muted: #5b6472;
            --line: #d8dee8;
            --line-strong: #b7c1cf;
            --blue: #2563eb;
            --cyan: #0891b2;
            --green: #059669;
            --amber: #d97706;
            --red: #dc2626;
            --dark: #172033;
            --shadow: 0 18px 45px rgba(23, 32, 51, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            letter-spacing: 0;
            overflow-x: hidden;
        }

        button,
        input,
        select {
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        .shell {
            min-height: 100vh;
            display: grid;
            grid-template-rows: auto 1fr;
        }

        .topbar {
            min-height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 14px 28px;
            background: #ffffff;
            border-bottom: 1px solid var(--line);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 260px;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: var(--dark);
            color: #ffffff;
            flex: 0 0 auto;
        }

        .brand h1 {
            margin: 0;
            font-size: 1.08rem;
            line-height: 1.15;
            font-weight: 750;
        }

        .brand p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 0.82rem;
        }

        .status-strip {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .pill {
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
            color: var(--muted);
            font-size: 0.86rem;
            white-space: nowrap;
            max-width: 100%;
        }

        .dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            background: var(--green);
        }

        .app {
            width: min(1520px, 100%);
            margin: 0 auto;
            padding: 22px 28px 28px;
            display: grid;
            grid-template-columns: minmax(340px, 420px) minmax(520px, 1fr) minmax(320px, 420px);
            gap: 18px;
            align-items: start;
        }

        .panel {
            min-width: 0;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .panel-header {
            min-height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            background: var(--panel-soft);
            min-width: 0;
        }

        .panel-header h2,
        .section-title {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 750;
        }

        .panel-header span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--muted);
            font-size: 0.78rem;
            white-space: nowrap;
        }

        .panel-body {
            padding: 16px;
        }

        .field {
            display: grid;
            gap: 7px;
            margin-bottom: 14px;
            min-width: 0;
        }

        .field label,
        .control-label {
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .file-box {
            position: relative;
            display: grid;
            gap: 12px;
            padding: 14px;
            border: 1px dashed var(--line-strong);
            border-radius: 8px;
            background: #fbfdff;
            min-width: 0;
            overflow: hidden;
        }

        .file-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-width: 0;
        }

        .file-name {
            min-width: 0;
            color: var(--ink);
            font-size: 0.9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-input {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            color: var(--muted);
            font-size: 0.86rem;
        }

        .sample-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .sample-button {
            min-height: 34px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
            color: var(--dark);
            font-size: 0.8rem;
            font-weight: 750;
        }

        .segmented {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
            background: #ffffff;
            min-width: 0;
        }

        .segmented input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .segmented label {
            min-width: 0;
            min-height: 38px;
            display: grid;
            place-items: center;
            border-right: 1px solid var(--line);
            color: var(--muted);
            font-size: 0.86rem;
            font-weight: 700;
            text-transform: none;
        }

        .segmented label:last-child {
            border-right: 0;
        }

        .segmented input:checked + span {
            width: 100%;
            height: 100%;
            display: grid;
            place-items: center;
            background: var(--dark);
            color: #ffffff;
        }

        .segmented span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .control-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .select,
        .number {
            width: 100%;
            min-height: 40px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
            padding: 8px 10px;
            color: var(--ink);
        }

        .range-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 12px;
            align-items: center;
        }

        input[type="range"] {
            width: 100%;
            accent-color: var(--blue);
        }

        .range-value {
            min-width: 48px;
            padding: 4px 7px;
            border: 1px solid var(--line);
            border-radius: 7px;
            color: var(--ink);
            text-align: center;
            font-size: 0.82rem;
            background: #ffffff;
        }

        .run-button {
            width: 100%;
            min-height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 0;
            border-radius: 8px;
            color: #ffffff;
            background: var(--blue);
            font-weight: 750;
        }

        .run-button:disabled {
            cursor: wait;
            background: #7b8799;
        }

        .stage-list {
            display: grid;
            gap: 10px;
            margin-top: 16px;
        }

        .stage {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 10px;
            align-items: center;
            min-height: 54px;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
        }

        .stage-index {
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            border-radius: 7px;
            color: #ffffff;
            background: var(--dark);
            font-size: 0.78rem;
            font-weight: 800;
        }

        .stage strong {
            display: block;
            font-size: 0.86rem;
        }

        .stage small {
            color: var(--muted);
            font-size: 0.76rem;
        }

        .stage-state {
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 700;
        }

        .workspace {
            min-width: 0;
            min-height: calc(100vh - 122px);
            display: grid;
            grid-template-rows: auto 1fr auto;
        }

        .viewer-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            background: #ffffff;
        }

        .viewer-toolbar h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 750;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .icon-button {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
            color: var(--dark);
        }

        .viewer {
            position: relative;
            min-height: 560px;
            display: grid;
            place-items: center;
            padding: 18px;
            background:
                linear-gradient(90deg, rgba(23, 32, 51, 0.035) 1px, transparent 1px),
                linear-gradient(0deg, rgba(23, 32, 51, 0.035) 1px, transparent 1px),
                #edf2f7;
            background-size: 24px 24px;
        }

        .image-stage {
            position: relative;
            width: min(100%, 960px);
            aspect-ratio: 16 / 10;
            display: grid;
            place-items: center;
            border: 1px solid var(--line-strong);
            border-radius: 8px;
            background: #101827;
            overflow: hidden;
        }

        .image-stage img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .overlay {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .image-caption {
            position: absolute;
            left: 12px;
            bottom: 12px;
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .caption-chip {
            padding: 5px 8px;
            border-radius: 7px;
            color: #ffffff;
            background: rgba(17, 24, 39, 0.82);
            font-size: 0.76rem;
            font-weight: 700;
        }

        .pipeline-band {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            padding: 14px 16px;
            border-top: 1px solid var(--line);
            background: #ffffff;
        }

        .pipeline-card {
            min-height: 92px;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel-soft);
        }

        .pipeline-card .metric {
            margin-top: 10px;
            font-size: 1.15rem;
            font-weight: 800;
        }

        .pipeline-card small {
            color: var(--muted);
        }

        .result-panel {
            display: grid;
            gap: 14px;
            min-width: 0;
        }

        .verdict {
            display: grid;
            gap: 12px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel-soft);
        }

        .verdict-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .verdict-badge {
            min-width: 74px;
            min-height: 42px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            color: #ffffff;
            background: var(--red);
            font-size: 1.2rem;
            font-weight: 850;
        }

        .verdict-badge.ok {
            background: var(--green);
        }

        .confidence {
            text-align: right;
        }

        .confidence strong {
            display: block;
            font-size: 1.35rem;
        }

        .confidence span {
            color: var(--muted);
            font-size: 0.78rem;
        }

        .summary {
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.45;
        }

        .metrics {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .metric-box {
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
        }

        .metric-box small {
            color: var(--muted);
            font-size: 0.74rem;
        }

        .metric-box strong {
            display: block;
            margin-top: 4px;
            font-size: 1rem;
        }

        .table-wrap {
            min-width: 0;
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 360px;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid var(--line);
            text-align: left;
            font-size: 0.82rem;
            vertical-align: middle;
        }

        th {
            color: var(--muted);
            font-size: 0.72rem;
            text-transform: uppercase;
            background: var(--panel-soft);
        }

        tr:last-child td {
            border-bottom: 0;
        }

        .tag {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 3px 7px;
            border-radius: 7px;
            background: #e8f0ff;
            color: var(--blue);
            font-weight: 750;
            white-space: nowrap;
        }

        .tag.warn {
            background: #fff2d8;
            color: var(--amber);
        }

        .tag.bad {
            background: #fee2e2;
            color: var(--red);
        }

        .empty-state {
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--muted);
            background: #ffffff;
            font-size: 0.88rem;
        }

        @media (max-width: 1180px) {
            .app {
                grid-template-columns: 360px 1fr;
            }

            .result-panel {
                grid-column: 1 / -1;
                grid-template-columns: 360px 1fr;
            }
        }

        @media (max-width: 820px) {
            .topbar {
                width: 100%;
                max-width: 100%;
                align-items: flex-start;
                flex-direction: column;
                padding: 14px 16px;
            }

            .status-strip {
                justify-content: flex-start;
            }

            .app {
                width: 100%;
                max-width: 100%;
                grid-template-columns: 1fr;
                padding: 14px 10px;
            }

            .panel-header span {
                display: none;
            }

            .segmented label {
                font-size: 0.78rem;
            }

            .segmented {
                grid-template-columns: 1fr;
            }

            .segmented label {
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }

            .segmented label:last-child {
                border-bottom: 0;
            }

            .range-row {
                grid-template-columns: 1fr;
                gap: 6px;
            }

            .range-value {
                justify-self: start;
            }

            .file-box .tag {
                display: none;
            }

            .workspace {
                min-height: auto;
            }

            .viewer {
                min-height: 360px;
            }

            .pipeline-band,
            .result-panel {
                grid-template-columns: 1fr;
            }

            .control-grid,
            .metrics {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="shell">
    <header class="topbar">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M4 5.5h10.5V20H4V5.5Z" stroke="currentColor" stroke-width="1.7"/>
                    <path d="M8.5 4H20v13.5" stroke="currentColor" stroke-width="1.7"/>
                    <path d="M7 9h4.5M7 12.5h5.5M7 16h3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </div>
            <div>
                <h1>Software AI Inspection</h1>
                <p>Object + SAHI / Cls + SNN majority</p>
            </div>
        </div>
        <div class="status-strip">
            <div class="pill"><span class="dot"></span><span id="runtime-state">Ready</span></div>
            <div class="pill">Line A</div>
            <div class="pill" id="inspection-id">No run</div>
        </div>
    </header>

    <main class="app">
        <aside class="panel">
            <div class="panel-header">
                <h2>Inspection Setup</h2>
                <span>Vision station</span>
            </div>
            <div class="panel-body">
                <form id="inspection-form">
                    <div class="field">
                        <label for="image">Input Image</label>
                        <div class="file-box">
                            <div class="file-row">
                                <strong class="file-name" id="file-name">line-a-demo-part.png</strong>
                                <span class="tag">image</span>
                            </div>
                            <input class="file-input" id="image" name="image" type="file" accept="image/*">
                            <div class="sample-buttons">
                                <button class="sample-button" type="button" data-sample-url="{{ asset('samples/inspection-ok.png') }}" data-sample-name="inspection-ok.png">Load OK sample</button>
                                <button class="sample-button" type="button" data-sample-url="{{ asset('samples/inspection-ng.png') }}" data-sample-name="inspection-ng.png">Load NG sample</button>
                            </div>
                        </div>
                    </div>

                    <div class="field">
                        <div class="control-label">Mode</div>
                        <div class="segmented">
                            <label>
                                <input type="radio" name="mode" value="fast">
                                <span>Fast</span>
                            </label>
                            <label>
                                <input type="radio" name="mode" value="balanced" checked>
                                <span>Balanced</span>
                            </label>
                            <label>
                                <input type="radio" name="mode" value="strict">
                                <span>Strict</span>
                            </label>
                        </div>
                    </div>

                    <div class="control-grid">
                        <div class="field">
                            <label for="tile-size">SAHI Tile</label>
                            <select class="select" id="tile-size" name="tile_size">
                                <option value="384">384 px</option>
                                <option value="512" selected>512 px</option>
                                <option value="768">768 px</option>
                                <option value="1024">1024 px</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="neighbors">SNN k</label>
                            <select class="select" id="neighbors" name="neighbors">
                                <option value="3">3</option>
                                <option value="5" selected>5</option>
                                <option value="7">7</option>
                                <option value="9">9</option>
                            </select>
                        </div>
                    </div>

                    <div class="field">
                        <label for="overlap">SAHI Overlap</label>
                        <div class="range-row">
                            <input id="overlap" name="overlap" type="range" min="0" max="0.5" step="0.05" value="0.2">
                            <span class="range-value" data-range-value="overlap">0.20</span>
                        </div>
                    </div>

                    <div class="field">
                        <label for="object-threshold">Object Threshold</label>
                        <div class="range-row">
                            <input id="object-threshold" name="object_threshold" type="range" min="0.1" max="0.95" step="0.01" value="0.62">
                            <span class="range-value" data-range-value="object-threshold">0.62</span>
                        </div>
                    </div>

                    <div class="field">
                        <label for="classification-threshold">Cls Threshold</label>
                        <div class="range-row">
                            <input id="classification-threshold" name="classification_threshold" type="range" min="0.1" max="0.95" step="0.01" value="0.64">
                            <span class="range-value" data-range-value="classification-threshold">0.64</span>
                        </div>
                    </div>

                    <button class="run-button" id="run-button" type="submit">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M8 5v14l11-7L8 5Z" fill="currentColor"/>
                        </svg>
                        Run Inspection
                    </button>
                </form>

                <div class="stage-list" id="stage-list">
                    <div class="stage">
                        <div class="stage-index">1</div>
                        <div><strong>SAHI Slice</strong><small id="stage-sahi">waiting</small></div>
                        <span class="stage-state">idle</span>
                    </div>
                    <div class="stage">
                        <div class="stage-index">2</div>
                        <div><strong>Object Detect</strong><small id="stage-object">waiting</small></div>
                        <span class="stage-state">idle</span>
                    </div>
                    <div class="stage">
                        <div class="stage-index">3</div>
                        <div><strong>ROI Embedding</strong><small id="stage-embedding">waiting</small></div>
                        <span class="stage-state">idle</span>
                    </div>
                    <div class="stage">
                        <div class="stage-index">4</div>
                        <div><strong>SNN Majority</strong><small id="stage-snn">waiting</small></div>
                        <span class="stage-state">idle</span>
                    </div>
                </div>
            </div>
        </aside>

        <section class="panel workspace">
            <div class="viewer-toolbar">
                <h2>Inspection View</h2>
                <div class="toolbar-actions">
                    <button class="icon-button" type="button" id="fit-button" title="Fit view" aria-label="Fit view">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <button class="icon-button" type="button" id="clear-button" title="Clear overlay" aria-label="Clear overlay">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="viewer">
                <div class="image-stage">
                    <img id="preview-image" alt="Inspection input" src="">
                    <svg class="overlay" id="overlay" viewBox="0 0 1440 900"></svg>
                    <div class="image-caption">
                        <span class="caption-chip" id="source-size">1440 x 900</span>
                        <span class="caption-chip" id="box-count">0 boxes</span>
                    </div>
                </div>
            </div>
            <div class="pipeline-band">
                <div class="pipeline-card">
                    <strong>SAHI</strong>
                    <div class="metric" id="metric-tiles">-</div>
                    <small>tiles</small>
                </div>
                <div class="pipeline-card">
                    <strong>Object</strong>
                    <div class="metric" id="metric-detections">-</div>
                    <small>detections</small>
                </div>
                <div class="pipeline-card">
                    <strong>Cls + SNN</strong>
                    <div class="metric" id="metric-snn">-</div>
                    <small>majority</small>
                </div>
                <div class="pipeline-card">
                    <strong>Decision</strong>
                    <div class="metric" id="metric-decision">-</div>
                    <small>final result</small>
                </div>
            </div>
        </section>

        <aside class="panel result-panel">
            <div>
                <div class="panel-header">
                    <h2>Result</h2>
                    <span id="result-latency">0 ms</span>
                </div>
                <div class="panel-body">
                    <div class="verdict">
                        <div class="verdict-top">
                            <div class="verdict-badge" id="verdict-badge">--</div>
                            <div class="confidence">
                                <strong id="confidence">0%</strong>
                                <span>confidence</span>
                            </div>
                        </div>
                        <div class="summary" id="decision-summary">No inspection run.</div>
                    </div>

                    <div class="metrics" style="margin-top: 14px;">
                        <div class="metric-box">
                            <small>Defect Label</small>
                            <strong id="defect-label">-</strong>
                        </div>
                        <div class="metric-box">
                            <small>Severity</small>
                            <strong id="severity">-</strong>
                        </div>
                        <div class="metric-box">
                            <small>Object Latency</small>
                            <strong id="object-latency">-</strong>
                        </div>
                        <div class="metric-box">
                            <small>SNN Latency</small>
                            <strong id="snn-latency">-</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="panel-header">
                    <h2>Detections</h2>
                    <span id="detection-count">0 items</span>
                </div>
                <div class="panel-body">
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>ID</th>
                                <th>Object</th>
                                <th>Score</th>
                                <th>SNN</th>
                            </tr>
                            </thead>
                            <tbody id="detection-table">
                            <tr><td colspan="4">No detections.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div>
                <div class="panel-header">
                    <h2>Majority Vote</h2>
                    <span id="vote-total">0 ROI</span>
                </div>
                <div class="panel-body">
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Label</th>
                                <th>Votes</th>
                            </tr>
                            </thead>
                            <tbody id="vote-table">
                            <tr><td colspan="2">No vote data.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>
    </main>
</div>

<script>
    const sampleSvg = `
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 900">
            <defs>
                <linearGradient id="plate" x1="0" x2="1" y1="0" y2="1">
                    <stop stop-color="#dbe4ee"/>
                    <stop offset="1" stop-color="#98a7b8"/>
                </linearGradient>
                <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
                    <feDropShadow dx="0" dy="24" stdDeviation="26" flood-color="#0f172a" flood-opacity=".22"/>
                </filter>
            </defs>
            <rect width="1440" height="900" fill="#111827"/>
            <g opacity=".18">
                <path d="M0 150h1440M0 300h1440M0 450h1440M0 600h1440M0 750h1440M180 0v900M360 0v900M540 0v900M720 0v900M900 0v900M1080 0v900M1260 0v900" stroke="#e5e7eb" stroke-width="2"/>
            </g>
            <g filter="url(#shadow)">
                <path d="M315 250h810l85 86v320l-86 86H315l-85-86V336l85-86Z" fill="url(#plate)"/>
                <path d="M363 318h714l57 58v240l-58 58H363l-57-58V376l57-58Z" fill="#edf2f7" stroke="#64748b" stroke-width="10"/>
                <circle cx="420" cy="438" r="54" fill="#cbd5e1" stroke="#64748b" stroke-width="10"/>
                <circle cx="1020" cy="438" r="54" fill="#cbd5e1" stroke="#64748b" stroke-width="10"/>
                <circle cx="420" cy="562" r="54" fill="#cbd5e1" stroke="#64748b" stroke-width="10"/>
                <circle cx="1020" cy="562" r="54" fill="#cbd5e1" stroke="#64748b" stroke-width="10"/>
                <rect x="560" y="405" width="320" height="190" rx="28" fill="#cbd5e1" stroke="#64748b" stroke-width="10"/>
                <path d="M680 500h165" stroke="#475569" stroke-width="16" stroke-linecap="round"/>
                <path d="M765 350l74 74M894 635l82 50M535 618l94-42" stroke="#dc2626" stroke-width="15" stroke-linecap="round"/>
                <circle cx="892" cy="382" r="18" fill="#d97706"/>
            </g>
            <text x="72" y="96" fill="#e5e7eb" font-family="Arial, sans-serif" font-size="34" font-weight="700">LINE A / DEMO PART</text>
        </svg>`;

    const state = {
        result: null,
        file: null,
    };
    const inspectionDriver = @json(config('inspection.driver', 'mock'));

    const form = document.getElementById('inspection-form');
    const fileInput = document.getElementById('image');
    const previewImage = document.getElementById('preview-image');
    const overlay = document.getElementById('overlay');
    const runButton = document.getElementById('run-button');
    const runtimeState = document.getElementById('runtime-state');

    function sampleDataUrl() {
        return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(sampleSvg)}`;
    }

    function setRuntime(text) {
        runtimeState.textContent = text;
    }

    function setRangeLabels() {
        document.querySelectorAll('input[type="range"]').forEach((range) => {
            const target = document.querySelector(`[data-range-value="${range.id}"]`);
            if (!target) {
                return;
            }
            target.textContent = Number(range.value).toFixed(2);
            range.addEventListener('input', () => {
                target.textContent = Number(range.value).toFixed(2);
            });
        });
    }

    function applyModeDefaults(mode) {
        const presets = {
            fast: { object: 0.68, cls: 0.60, overlap: 0.10 },
            balanced: { object: 0.62, cls: 0.64, overlap: 0.20 },
            strict: { object: 0.54, cls: 0.70, overlap: 0.30 },
        };
        const preset = presets[mode] || presets.balanced;
        document.getElementById('object-threshold').value = preset.object;
        document.getElementById('classification-threshold').value = preset.cls;
        document.getElementById('overlap').value = preset.overlap;
        setRangeLabels();
    }

    function renderOverlay(result) {
        const source = result.source;
        overlay.setAttribute('viewBox', `0 0 ${source.width} ${source.height}`);
        overlay.innerHTML = '';

        result.object_sahi.detections.forEach((detection) => {
            const box = detection.box;
            const color = detection.score >= 0.8 ? '#dc2626' : '#d97706';
            const group = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            group.innerHTML = `
                <rect x="${box.x}" y="${box.y}" width="${box.width}" height="${box.height}" fill="none" stroke="${color}" stroke-width="${Math.max(3, source.width * 0.003)}"/>
                <rect x="${box.x}" y="${Math.max(0, box.y - 34)}" width="${Math.max(150, box.width)}" height="32" fill="${color}"/>
                <text x="${box.x + 10}" y="${Math.max(22, box.y - 12)}" fill="#fff" font-family="Arial, sans-serif" font-size="${Math.max(18, source.width * 0.016)}" font-weight="700">${detection.id} ${detection.label} ${Math.round(detection.score * 100)}%</text>
            `;
            overlay.appendChild(group);
        });
    }

    function tagClass(label) {
        if (label === 'normal' || label === 'cosmetic-pass') {
            return '';
        }
        if (label === 'stain') {
            return 'warn';
        }
        return 'bad';
    }

    function renderResult(result) {
        state.result = result;
        renderOverlay(result);

        const detections = result.object_sahi.detections;
        const roiVotes = result.classification_snn.roi_votes;
        const decision = result.decision;
        const confidence = Math.round(decision.confidence * 100);
        const totalLatency = result.object_sahi.latency_ms + result.classification_snn.latency_ms;

        document.getElementById('inspection-id').textContent = result.inspection_id;
        document.getElementById('source-size').textContent = `${result.source.width} x ${result.source.height}`;
        document.getElementById('box-count').textContent = `${detections.length} boxes`;
        document.getElementById('metric-tiles').textContent = result.object_sahi.tiles.total;
        document.getElementById('metric-detections').textContent = detections.length;
        document.getElementById('metric-snn').textContent = result.classification_snn.majority.label;
        document.getElementById('metric-decision').textContent = decision.verdict;
        document.getElementById('result-latency').textContent = `${totalLatency} ms`;
        document.getElementById('confidence').textContent = `${confidence}%`;
        document.getElementById('decision-summary').textContent = decision.summary;
        document.getElementById('defect-label').textContent = decision.label;
        document.getElementById('severity').textContent = decision.severity;
        document.getElementById('object-latency').textContent = `${result.object_sahi.latency_ms} ms`;
        document.getElementById('snn-latency').textContent = `${result.classification_snn.latency_ms} ms`;
        document.getElementById('detection-count').textContent = `${detections.length} items`;
        document.getElementById('vote-total').textContent = `${roiVotes.length} ROI`;

        const verdictBadge = document.getElementById('verdict-badge');
        verdictBadge.textContent = decision.verdict;
        verdictBadge.classList.toggle('ok', decision.verdict === 'OK');

        document.getElementById('stage-sahi').textContent = `${result.object_sahi.tiles.columns} x ${result.object_sahi.tiles.rows} tiles`;
        document.getElementById('stage-object').textContent = `${detections.length} candidates over threshold`;
        document.getElementById('stage-embedding').textContent = `${roiVotes.length} ROI embeddings`;
        document.getElementById('stage-snn').textContent = `${result.classification_snn.majority.label} wins ${result.classification_snn.majority.votes}/${Math.max(1, result.classification_snn.majority.total)}`;
        document.querySelectorAll('.stage-state').forEach((node) => {
            node.textContent = 'done';
            node.style.color = 'var(--green)';
        });

        const voteByRoi = Object.fromEntries(roiVotes.map((vote) => [vote.roi_id, vote]));
        const detectionTable = document.getElementById('detection-table');
        detectionTable.innerHTML = detections.length
            ? detections.map((detection) => {
                const vote = voteByRoi[detection.id];
                return `
                    <tr>
                        <td>${detection.id}</td>
                        <td><span class="tag ${tagClass(detection.label)}">${detection.label}</span></td>
                        <td>${detection.score.toFixed(3)}</td>
                        <td>${vote ? `${vote.majority_label} ${vote.majority_votes}/${vote.total_votes}` : '-'}</td>
                    </tr>
                `;
            }).join('')
            : '<tr><td colspan="4">No detections.</td></tr>';

        const distribution = result.classification_snn.majority.distribution || {};
        const voteTable = document.getElementById('vote-table');
        const rows = Object.entries(distribution);
        voteTable.innerHTML = rows.length
            ? rows.map(([label, votes]) => `
                <tr>
                    <td><span class="tag ${tagClass(label)}">${label}</span></td>
                    <td>${votes}</td>
                </tr>
            `).join('')
            : '<tr><td colspan="2">No vote data.</td></tr>';
    }

    async function runInspection() {
        if (inspectionDriver === 'service' && !state.file) {
            setRuntime('Upload required');
            document.getElementById('decision-summary').textContent = 'Production mode requires an uploaded image.';
            return;
        }

        setRuntime('Running');
        runButton.disabled = true;

        const payload = new FormData(form);
        if (!state.file) {
            payload.delete('image');
        } else if (!fileInput.files.length) {
            payload.set('image', state.file, state.file.name);
        }

        try {
            const response = await fetch('{{ route('inspection.store') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: payload,
            });

            if (!response.ok) {
                let detail = `HTTP ${response.status}`;
                try {
                    const errorPayload = await response.json();
                    detail = errorPayload.message || errorPayload.detail || detail;
                } catch (_) {
                    detail = await response.text() || detail;
                }
                throw new Error(detail);
            }

            renderResult(await response.json());
            setRuntime('Ready');
        } catch (error) {
            setRuntime('Error');
            document.getElementById('decision-summary').textContent = error.message || 'Inspection request failed.';
            console.error(error);
        } finally {
            runButton.disabled = false;
        }
    }

    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        state.file = file || null;
        document.getElementById('file-name').textContent = file ? file.name : 'line-a-demo-part.png';

        if (file) {
            const reader = new FileReader();
            reader.onload = () => {
                previewImage.src = reader.result;
            };
            reader.readAsDataURL(file);
        } else {
            previewImage.src = sampleDataUrl();
        }
    });

    document.querySelectorAll('[data-sample-url]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                setRuntime('Loading sample');
                const response = await fetch(button.dataset.sampleUrl);

                if (!response.ok) {
                    throw new Error(`Sample not found: ${button.dataset.sampleName}`);
                }

                const blob = await response.blob();
                state.file = new File([blob], button.dataset.sampleName, { type: blob.type || 'image/png' });
                document.getElementById('file-name').textContent = state.file.name;
                previewImage.src = URL.createObjectURL(state.file);
                fileInput.value = '';
                await runInspection();
            } catch (error) {
                setRuntime('Error');
                document.getElementById('decision-summary').textContent = error.message || 'Sample load failed.';
                console.error(error);
            }
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        runInspection();
    });

    document.querySelectorAll('input[name="mode"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.checked) {
                applyModeDefaults(radio.value);
            }
        });
    });

    document.getElementById('clear-button').addEventListener('click', () => {
        overlay.innerHTML = '';
        document.getElementById('box-count').textContent = '0 boxes';
    });

    document.getElementById('fit-button').addEventListener('click', () => {
        previewImage.scrollIntoView({ block: 'center', inline: 'center' });
    });

    previewImage.src = sampleDataUrl();
    setRangeLabels();
    if (inspectionDriver === 'mock') {
        runInspection();
    } else {
        setRuntime('Upload required');
        document.getElementById('decision-summary').textContent = 'Upload a production image to run the AI inspection service.';
    }
</script>
</body>
</html>
