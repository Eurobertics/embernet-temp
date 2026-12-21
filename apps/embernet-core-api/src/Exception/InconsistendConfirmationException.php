<?php

namespace EmberNet\Core\Exception;

use Throwable;

final class InconsistendConfirmationException extends \RuntimeException
{
    public function __construct(string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        return parent::__construct($message, $code, $previous);
    }
}
