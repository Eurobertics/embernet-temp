<?php

namespace EmberNet\Ai\Service;

use EmberNet\Ai\Dto\AiAnalysisResultDto;
use EmberNet\Ai\Dto\AnalysisStateDto;
use EmberNet\Ai\Dto\SensorDataPointDto;

final class AnalysisContextBuilder
{
    private const int MAX_SAMPLES = 30;
    private const int MAX_HISTORY = 3;
    private const int MAX_NOTES = 3;

    public function build(
        AnalysisStateDto $state,
        array $dataPoints,
        array $analysisHistory,
        array $sensorNotes
    ): array {
        $periodFrom = $this->resolvePeriodFrom($dataPoints, $state);
        $periodTo = $this->resolvePeriodTo($dataPoints);

        return [
            'sensor_identifier' => $state->sensor_identifier,
            'sensor_type'       => $this->resolveSensorType($dataPoints),
            'analysis_period'   => [
                'from' => $periodFrom?->format(\DateTimeInterface::ATOM),
                'to'   => $periodTo?->format(\DateTimeInterface::ATOM),
            ],
            'data_points'       => $this->buildDataPointsContext($dataPoints),
            'previous_analyses' => $this->buildHistoryContext($analysisHistory),
            'additionalNotes'   => $this->buildSensorNotes($sensorNotes)
        ];
    }

    private function buildDataPointsContext(array $dataPoints): array
    {
        if (empty($dataPoints)) {
            return [
                'count'   => 0,
                'note'    => 'No data points available for this period.',
                'samples' => [],
            ];
        }

        $values = array_map(fn(SensorDataPointDto $dp) => $dp->value, $dataPoints);
        $unit = $dataPoints[0]->unit->value;
        $sampled = $this->sampleDataPoints($dataPoints);
        $totalCount = count($dataPoints);
        $sampleCount = count($sampled);

        return [
            'count'   => $totalCount,
            'oldest'  => $dataPoints[0]->measured_at->format(\DateTimeInterface::ATOM),
            'newest'  => end($dataPoints)->measured_at->format(\DateTimeInterface::ATOM),
            'min'     => round(min($values), 2),
            'max'     => round(max($values), 2),
            'avg'     => round(array_sum($values) / $totalCount, 2),
            'unit'    => $unit,
            'note'    => $totalCount > $sampleCount
                ? "Samples are {$sampleCount} of {$totalCount} total measurements (evenly distributed)."
                : 'All measurements included.',
            'samples' => array_map(
                fn(SensorDataPointDto $dp) => [
                    'measured_at' => $dp->measured_at->format(\DateTimeInterface::ATOM),
                    'value'       => $dp->value,
                ],
                $sampled
            ),
        ];
    }

    private function buildHistoryContext(array $analysisHistory): array
    {
        $limited = array_slice($analysisHistory, 0, self::MAX_HISTORY);

        return array_map(fn(AiAnalysisResultDto $result) => [
            'period_from'    => $result->analysis_period_from->format(\DateTimeInterface::ATOM),
            'period_to'      => $result->analysis_period_to->format(\DateTimeInterface::ATOM),
            'status'         => $result->status->value,
            'summary'        => $result->summary,
            'recommendation' => $result->recommendation,
        ], $limited);
    }

    private function buildSensorNotes(array $sensorNotes): array
    {
        if (count($sensorNotes) === 0) {
            return [
                'note' => 'No additional notes available'
            ];
        }

        $limited = array_slice($sensorNotes, 0, self::MAX_NOTES);
        return array_map(fn($note) => [
                'created_at' => $note->created_at,
                'created_by' => $note->created_by->value,
                'note'       => $note->note
            ], $limited);
    }

    private function sampleDataPoints(array $dataPoints): array
    {
        $count = count($dataPoints);
        if ($count <= self::MAX_SAMPLES) {
            return $dataPoints;
        }

        $step = (int) floor($count / self::MAX_SAMPLES);
        $sampled = [];
        for ($i = 0; $i < $count; $i += $step) {
            $sampled[] = $dataPoints[$i];
        }

        return $sampled;
    }

    private function resolveSensorType(array $dataPoints): string
    {
        if (empty($dataPoints)) {
            return 'Unknown';
        }
        return $dataPoints[0]->sensor_type->value;
    }

    private function resolvePeriodFrom(array $dataPoints, AnalysisStateDto $state): ?\DateTimeImmutable
    {
        if (!empty($dataPoints)) {
            return $dataPoints[0]->measured_at;
        }
        return $state->last_analysis_at;
    }

    private function resolvePeriodTo(array $dataPoints): ?\DateTimeImmutable
    {
        if (!empty($dataPoints)) {
            return end($dataPoints)->measured_at;
        }
        return new \DateTimeImmutable();
    }
}
