<?php

namespace App\Services\Inspection;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class InspectionPipeline
{
    public function __construct(
        private readonly InspectionServiceClient $serviceClient,
        private readonly MockInspectionPipeline $mockPipeline,
    ) {
    }

    public function inspect(?UploadedFile $image, array $settings): array
    {
        return match (config('inspection.driver', 'mock')) {
            'service' => $this->serviceClient->inspect($image, $settings),
            'mock' => $this->mockPipeline->inspect($image, $settings),
            default => throw new InvalidArgumentException('Unsupported inspection driver.'),
        };
    }
}
