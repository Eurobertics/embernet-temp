<?php

namespace EmberNet\Ai\Dto;

final readonly class AnalysisStateDto
{
    public function __construct(
        public string $sensor_identifier,
        public ?\DateTimeImmutable $last_analysis_at,
        public int $unanalysed_points_count,
        public ?\DateTimeImmutable $next_analysis_due_at
    )
    {
    }
}
