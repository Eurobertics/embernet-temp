<?php

namespace EmberNet\Core\Exception;

use \Throwable;
use RuntimeException;

final class SensorStateNotFoundException extends RuntimeException
{
    public function __construct(string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public static function forSensorIdentifier(string $identifier)
    {
        return new self(sprintf('Sensor state for \'%s\' not found.', $identifier));
    }
}
