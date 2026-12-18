<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InspectionTest extends TestCase
{
    public function test_inspection_endpoint_returns_pipeline_result(): void
    {
        config(['inspection.driver' => 'mock']);

        $path = tempnam(sys_get_temp_dir(), 'inspection_');
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='
        ));

        $file = new UploadedFile($path, 'part.png', 'image/png', null, true);

        $response = $this->postJson('/inspect', [
            'image' => $file,
            'mode' => 'balanced',
            'tile_size' => 512,
            'overlap' => 0.2,
            'neighbors' => 5,
            'object_threshold' => 0.62,
            'classification_threshold' => 0.64,
        ]);

        @unlink($path);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'inspection_id',
                'source' => ['name', 'width', 'height'],
                'settings' => ['mode', 'tile_size', 'overlap', 'neighbors'],
                'object_sahi' => [
                    'model',
                    'tiles' => ['columns', 'rows', 'total'],
                    'detections',
                    'latency_ms',
                ],
                'classification_snn' => [
                    'model',
                    'support_samples',
                    'roi_votes',
                    'majority' => ['label', 'votes', 'total', 'confidence'],
                    'latency_ms',
                ],
                'decision' => ['verdict', 'label', 'confidence', 'severity', 'summary'],
            ]);
    }

    public function test_inspection_endpoint_can_proxy_to_production_service(): void
    {
        config([
            'inspection.driver' => 'service',
            'inspection.service.url' => 'http://inspection-service.test',
            'inspection.service.token' => 'secret-token',
        ]);

        Http::fake([
            'inspection-service.test/inspect' => Http::response([
                'inspection_id' => 'SAI-260507-PROD01',
                'source' => ['name' => 'part.png', 'width' => 100, 'height' => 100],
                'settings' => ['mode' => 'balanced', 'tile_size' => 512, 'overlap' => 0.2, 'neighbors' => 5],
                'object_sahi' => [
                    'model' => 'ultralytics:detector.pt',
                    'tiles' => ['columns' => 1, 'rows' => 1, 'total' => 1],
                    'detections' => [],
                    'latency_ms' => 10,
                ],
                'classification_snn' => [
                    'model' => 'torchscript:embedder.ts',
                    'support_samples' => 4,
                    'roi_votes' => [],
                    'majority' => ['label' => 'normal', 'votes' => 0, 'total' => 0, 'confidence' => 1],
                    'latency_ms' => 7,
                ],
                'decision' => [
                    'verdict' => 'OK',
                    'label' => 'normal',
                    'confidence' => 0.99,
                    'severity' => 'clear',
                    'summary' => 'OK from 0 SAHI detections and 0 SNN-majority defect ROIs',
                ],
            ]),
        ]);

        $path = tempnam(sys_get_temp_dir(), 'inspection_');
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='
        ));

        $file = new UploadedFile($path, 'part.png', 'image/png', null, true);

        $response = $this->postJson('/inspect', [
            'image' => $file,
            'mode' => 'balanced',
            'tile_size' => 512,
            'overlap' => 0.2,
            'neighbors' => 5,
            'object_threshold' => 0.62,
            'classification_threshold' => 0.64,
        ]);

        @unlink($path);

        $response
            ->assertOk()
            ->assertJsonPath('inspection_id', 'SAI-260507-PROD01')
            ->assertJsonPath('decision.verdict', 'OK');

        Http::assertSent(fn ($request): bool => $request->url() === 'http://inspection-service.test/inspect'
            && $request->hasHeader('Authorization', 'Bearer secret-token'));
    }
}
