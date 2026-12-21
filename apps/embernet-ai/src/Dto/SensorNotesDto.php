<?php

namespace EmberNet\Ai\Dto;

use EmberNet\Ai\Enum\SensorNoteCreator;

final readonly class SensorNotesDto
{
    public function __construct(
        public \DateTimeImmutable $created_at,
        public string $sensor_identifier,
        public SensorNoteCreator $created_by,
        public string $note
    )
    {
    }
}
