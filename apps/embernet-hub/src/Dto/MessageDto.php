<?php

namespace EmberNet\Hub\Dto;

use EmberNet\Hub\Enum\AiRole;
use Symfony\Component\Uid\Uuid;

final readonly class MessageDto
{
    public function __construct(
        public Uuid $id,
        public AiRole $role,
        public string $content,
        public ?\DateTimeImmutable $created_at
    )
    {
    }
}
