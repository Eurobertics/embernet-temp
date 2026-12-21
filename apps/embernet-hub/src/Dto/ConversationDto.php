<?php

namespace EmberNet\Hub\Dto;

use Symfony\Component\Uid\Uuid;

final readonly class ConversationDto
{
    public function __construct(
        public Uuid $id,
        public string $title,
        public ?\DateTimeImmutable $created_at,
        public ?\DateTimeImmutable $updated_at,
        public string $summary,
        public ?\DateTimeImmutable $summary_updated_at
    )
    {
    }
}
