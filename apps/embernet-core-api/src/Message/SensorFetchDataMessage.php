<?php

namespace EmberNet\Core\Message;

class SensorFetchDataMessage
{
    public function __construct(private string $uuid)
    {
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }
}
