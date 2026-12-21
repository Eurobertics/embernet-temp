<?php

namespace EmberNet\Ai\Dto;

use EmberNet\Ai\Enum\SensorType;
use EmberNet\Ai\Enum\SensorUnit;

final readonly class SensorDataPointDto
{
    public function __construct(
        public \DateTimeImmutable $created_at,
        public \DateTimeImmutable $measured_at,
        public string $sensor_identifier,
        public SensorType $sensor_type,
        public float $value,
        public SensorUnit $unit,
        public ?\DateTimeImmutable $ai_analysed_at
    )
    {
    }
}
