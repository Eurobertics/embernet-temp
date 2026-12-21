<?php

namespace EmberNet\Core\Exception;

use \Throwable;
use RuntimeException;
use Symfony\Component\Uid\Uuid;

final class SensorNotFoundException extends RuntimeException
{
    public function __construct(string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public static function forUuid(Uuid $uuid)
    {
        return new self(sprintf('Sensor with UUID %s not found.', $uuid->toRfc4122()));
    }
}
