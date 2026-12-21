<?php

namespace EmberNet\Ai\Dto;

use EmberNet\Ai\Enum\ResultStatus;
use EmberNet\Ai\Enum\SensorType;

final readonly class AiAnalysisResultDto
{
    public function __construct(
        public string $sensor_identifier,
        public SensorType $sensor_type,
        public \DateTimeImmutable $analysis_period_from,
        public \DateTimeImmutable $analysis_period_to,
        public ResultStatus $status,
        public string $summary,
        public string $findings,
        public string $anomalies,
        public ?string $recommendation,
        public string $model_used,
        public float $confidence
    )
    {
    }
}
