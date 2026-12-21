<?php

namespace EmberNet\Core\Exception;

use InvalidArgumentException;
use Throwable;

final class ValidatorException extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        parent::__construct(
            sprintf('[%s] %s', $field, $message),
            $code,
            $previous
        );
    }
}
