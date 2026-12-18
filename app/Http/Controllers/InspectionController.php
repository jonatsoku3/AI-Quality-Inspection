<?php

namespace App\Http\Controllers;

use App\Services\Inspection\Exceptions\InspectionServiceException;
use App\Services\Inspection\InspectionPipeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InspectionController extends Controller
{
    public function store(Request $request, InspectionPipeline $pipeline): JsonResponse
    {
        $imageRule = config('inspection.driver') === 'service' ? 'required' : 'nullable';

        $validated = $request->validate([
            'image' => [$imageRule, 'file', 'image', 'max:10240'],
            'mode' => ['nullable', 'in:fast,balanced,strict'],
            'tile_size' => ['nullable', 'integer', 'min:256', 'max:1024'],
            'overlap' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'neighbors' => ['nullable', 'integer', 'min:3', 'max:9'],
            'object_threshold' => ['nullable', 'numeric', 'min:0.1', 'max:0.95'],
            'classification_threshold' => ['nullable', 'numeric', 'min:0.1', 'max:0.95'],
        ]);

        try {
            return response()->json(
                $pipeline->inspect($request->file('image'), $validated)
            );
        } catch (InspectionServiceException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }
    }
}
