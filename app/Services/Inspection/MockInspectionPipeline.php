<?php

namespace App\Services\Inspection;

use Illuminate\Http\UploadedFile;

class MockInspectionPipeline
{
    public function inspect(?UploadedFile $image, array $settings): array
    {
        $mode = $settings['mode'] ?? 'balanced';
        $tileSize = (int) ($settings['tile_size'] ?? 512);
        $overlap = (float) ($settings['overlap'] ?? 0.2);
        $neighbors = $this->oddNeighborCount((int) ($settings['neighbors'] ?? 5));
        $objectThreshold = (float) ($settings['object_threshold'] ?? $this->modeDefault($mode, 'object_threshold'));
        $classificationThreshold = (float) ($settings['classification_threshold'] ?? $this->modeDefault($mode, 'classification_threshold'));

        [$width, $height] = $this->imageSize($image);
        $sourceName = $image?->getClientOriginalName() ?: 'line-a-demo-part.png';
        $seed = hash('sha256', implode('|', [
            $sourceName,
            (string) ($image?->getSize() ?? 0),
            (string) $width,
            (string) $height,
            $mode,
            (string) $tileSize,
            (string) $overlap,
            (string) $neighbors,
        ]));

        $tiles = $this->sahiTileCount($width, $height, $tileSize, $overlap);
        $detections = $this->detections($seed, $width, $height, $objectThreshold, $mode);
        $roiVotes = $this->roiVotes($seed, $detections, $neighbors);
        $majority = $this->majority($roiVotes);

        $detectedDefects = count($detections);
        $classifiedDefects = count(array_filter(
            $roiVotes,
            static fn (array $roi): bool => $roi['majority_label'] !== 'normal'
        ));
        $verdict = $detectedDefects > 0 && $classifiedDefects > 0 ? 'NG' : 'OK';
        $confidence = $this->decisionConfidence($detections, $majority, $classificationThreshold);

        return [
            'inspection_id' => 'SAI-'.date('ymd').'-'.strtoupper(substr($seed, 0, 6)),
            'source' => [
                'name' => $sourceName,
                'width' => $width,
                'height' => $height,
            ],
            'settings' => [
                'mode' => $mode,
                'tile_size' => $tileSize,
                'overlap' => round($overlap, 2),
                'neighbors' => $neighbors,
                'object_threshold' => round($objectThreshold, 2),
                'classification_threshold' => round($classificationThreshold, 2),
            ],
            'object_sahi' => [
                'model' => 'Object detector + SAHI',
                'tiles' => $tiles,
                'detections' => $detections,
                'latency_ms' => 38 + ($tiles['total'] * 4) + ($detectedDefects * 11),
            ],
            'classification_snn' => [
                'model' => 'Classifier embedding + SNN majority',
                'support_samples' => 96,
                'roi_votes' => $roiVotes,
                'majority' => $majority,
                'latency_ms' => 24 + ($neighbors * max(1, count($roiVotes)) * 3),
            ],
            'decision' => [
                'verdict' => $verdict,
                'label' => $majority['label'],
                'confidence' => $confidence,
                'severity' => $verdict === 'NG' ? $this->severity($confidence, $detectedDefects) : 'clear',
                'summary' => sprintf(
                    '%s from %d SAHI detections and %d SNN-majority defect ROIs',
                    $verdict,
                    $detectedDefects,
                    $classifiedDefects
                ),
            ],
        ];
    }

    private function imageSize(?UploadedFile $image): array
    {
        if (! $image) {
            return [1440, 900];
        }

        $size = @getimagesize($image->getRealPath());

        if (! is_array($size) || empty($size[0]) || empty($size[1])) {
            return [1440, 900];
        }

        return [(int) $size[0], (int) $size[1]];
    }

    private function sahiTileCount(int $width, int $height, int $tileSize, float $overlap): array
    {
        $step = max(1, (int) round($tileSize * (1 - $overlap)));
        $columns = max(1, (int) ceil(max(1, $width - $tileSize) / $step) + 1);
        $rows = max(1, (int) ceil(max(1, $height - $tileSize) / $step) + 1);

        return [
            'columns' => $columns,
            'rows' => $rows,
            'total' => $columns * $rows,
            'tile_size' => $tileSize,
            'overlap' => round($overlap, 2),
        ];
    }

    private function detections(string $seed, int $width, int $height, float $threshold, string $mode): array
    {
        $labels = ['scratch', 'dent', 'stain', 'edge-chip', 'missing-part'];
        $candidates = $mode === 'strict' ? 7 : ($mode === 'fast' ? 4 : 5);
        $detections = [];

        for ($i = 0; $i < $candidates; $i++) {
            $score = 0.48 + ($this->unit($seed, $i) * 0.49);

            if ($score < $threshold) {
                continue;
            }

            $boxWidth = max(54, (int) round($width * (0.07 + $this->unit($seed, $i + 20) * 0.12)));
            $boxHeight = max(42, (int) round($height * (0.06 + $this->unit($seed, $i + 40) * 0.11)));
            $x = (int) round($this->unit($seed, $i + 60) * max(1, $width - $boxWidth));
            $y = (int) round($this->unit($seed, $i + 80) * max(1, $height - $boxHeight));

            $detections[] = [
                'id' => 'D'.str_pad((string) (count($detections) + 1), 2, '0', STR_PAD_LEFT),
                'label' => $labels[(int) floor($this->unit($seed, $i + 100) * count($labels))],
                'score' => round($score, 3),
                'box' => [
                    'x' => $x,
                    'y' => $y,
                    'width' => $boxWidth,
                    'height' => $boxHeight,
                ],
                'tile' => [
                    'row' => 1 + (int) floor($this->unit($seed, $i + 120) * 4),
                    'column' => 1 + (int) floor($this->unit($seed, $i + 140) * 5),
                ],
            ];
        }

        if ($detections === [] && $threshold <= 0.7) {
            $detections[] = [
                'id' => 'D01',
                'label' => 'scratch',
                'score' => round(max($threshold, 0.64), 3),
                'box' => [
                    'x' => (int) round($width * 0.47),
                    'y' => (int) round($height * 0.38),
                    'width' => (int) round($width * 0.13),
                    'height' => (int) round($height * 0.09),
                ],
                'tile' => ['row' => 2, 'column' => 3],
            ];
        }

        return $detections;
    }

    private function roiVotes(string $seed, array $detections, int $neighbors): array
    {
        $normalLabels = ['normal', 'normal', 'normal', 'cosmetic-pass'];
        $defectLabels = ['scratch', 'dent', 'stain', 'edge-chip', 'missing-part'];
        $rows = [];

        foreach ($detections as $index => $detection) {
            $votes = [];

            for ($k = 0; $k < $neighbors; $k++) {
                $bias = $detection['score'] >= 0.72 ? 0.68 : 0.52;
                $isDefect = $this->unit($seed, 500 + ($index * 31) + $k) < $bias;
                $bank = $isDefect ? $defectLabels : $normalLabels;
                $label = $isDefect && $k % 2 === 0
                    ? $detection['label']
                    : $bank[(int) floor($this->unit($seed, 700 + ($index * 31) + $k) * count($bank))];

                $votes[] = [
                    'rank' => $k + 1,
                    'label' => $label,
                    'distance' => round(0.12 + ($this->unit($seed, 900 + ($index * 31) + $k) * 0.38), 3),
                ];
            }

            $counts = $this->countLabels(array_column($votes, 'label'));
            arsort($counts);
            $majorityLabel = array_key_first($counts);
            $majorityVotes = (int) reset($counts);

            $rows[] = [
                'roi_id' => $detection['id'],
                'object_label' => $detection['label'],
                'majority_label' => $majorityLabel,
                'majority_votes' => $majorityVotes,
                'total_votes' => $neighbors,
                'confidence' => round($majorityVotes / $neighbors, 3),
                'neighbors' => $votes,
            ];
        }

        return $rows;
    }

    private function majority(array $roiVotes): array
    {
        if ($roiVotes === []) {
            return [
                'label' => 'normal',
                'votes' => 0,
                'total' => 0,
                'confidence' => 1.0,
                'distribution' => ['normal' => 1],
            ];
        }

        $counts = $this->countLabels(array_column($roiVotes, 'majority_label'));
        arsort($counts);
        $label = array_key_first($counts);
        $votes = (int) reset($counts);
        $total = count($roiVotes);

        return [
            'label' => $label,
            'votes' => $votes,
            'total' => $total,
            'confidence' => round($votes / max(1, $total), 3),
            'distribution' => $counts,
        ];
    }

    private function countLabels(array $labels): array
    {
        $counts = [];

        foreach ($labels as $label) {
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        return $counts;
    }

    private function decisionConfidence(array $detections, array $majority, float $classificationThreshold): float
    {
        if ($detections === []) {
            return 0.99;
        }

        $maxObjectScore = max(array_column($detections, 'score'));
        $snnScore = max($classificationThreshold, (float) $majority['confidence']);

        return round(min(0.99, (($maxObjectScore * 0.55) + ($snnScore * 0.45))), 3);
    }

    private function severity(float $confidence, int $detections): string
    {
        if ($confidence >= 0.86 || $detections >= 4) {
            return 'critical';
        }

        if ($confidence >= 0.74 || $detections >= 2) {
            return 'major';
        }

        return 'minor';
    }

    private function modeDefault(string $mode, string $key): float
    {
        $defaults = [
            'fast' => ['object_threshold' => 0.68, 'classification_threshold' => 0.6],
            'balanced' => ['object_threshold' => 0.62, 'classification_threshold' => 0.64],
            'strict' => ['object_threshold' => 0.54, 'classification_threshold' => 0.7],
        ];

        return $defaults[$mode][$key] ?? $defaults['balanced'][$key];
    }

    private function oddNeighborCount(int $neighbors): int
    {
        $neighbors = max(3, min(9, $neighbors));

        return $neighbors % 2 === 0 ? $neighbors + 1 : $neighbors;
    }

    private function unit(string $seed, int $index): float
    {
        $hex = substr(hash('sha256', $seed.'|'.$index), 0, 8);

        return hexdec($hex) / 0xffffffff;
    }
}
