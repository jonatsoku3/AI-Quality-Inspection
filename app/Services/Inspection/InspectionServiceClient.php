<?php

namespace App\Services\Inspection;

use App\Services\Inspection\Exceptions\InspectionServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class InspectionServiceClient
{
    public function inspect(?UploadedFile $image, array $settings): array
    {
        if (! $image) {
            throw new InspectionServiceException('Production inspection requires an uploaded image.');
        }

        $baseUrl = rtrim((string) config('inspection.service.url'), '/');

        if ($baseUrl === '') {
            throw new InspectionServiceException('INSPECTION_SERVICE_URL is not configured.');
        }

        $path = $image->getRealPath();

        if (! is_string($path) || $path === '') {
            throw new InspectionServiceException('Uploaded image could not be read.');
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new InspectionServiceException('Uploaded image could not be opened.');
        }

        $fields = [
            'mode' => $settings['mode'] ?? 'balanced',
            'tile_size' => (string) ($settings['tile_size'] ?? 512),
            'overlap' => (string) ($settings['overlap'] ?? 0.2),
            'neighbors' => (string) ($settings['neighbors'] ?? 5),
            'object_threshold' => (string) ($settings['object_threshold'] ?? 0.62),
            'classification_threshold' => (string) ($settings['classification_threshold'] ?? 0.64),
        ];

        try {
            $request = Http::timeout((int) config('inspection.service.timeout', 120))
                ->acceptJson()
                ->attach('image', $handle, $image->getClientOriginalName());

            $token = config('inspection.service.token');

            if (is_string($token) && $token !== '') {
                $request = $request->withToken($token);
            }

            $response = $request->post($baseUrl.'/inspect', $fields);
        } catch (ConnectionException $exception) {
            throw new InspectionServiceException('Inspection service is unreachable.', 0, $exception);
        } finally {
            fclose($handle);
        }

        if ($response->failed()) {
            $message = $response->json('detail')
                ?? $response->json('message')
                ?? 'Inspection service returned HTTP '.$response->status().'.';

            throw new InspectionServiceException((string) $message);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new InspectionServiceException('Inspection service returned an invalid JSON payload.');
        }

        return $payload;
    }
}
