<?php

namespace EmberNet\Core\Exception;

use JsonException;
use Throwable;

final class RawDataParserException extends JsonException
{
    public function __construct(string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        return parent::__construct($message, $code, $previous);
    }
}
