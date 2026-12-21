<?php

namespace EmberNet\Core\Exception;

use Throwable;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception as DBALException;

final class PersistensException extends \RuntimeException
{
    public function __construct(string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getRootCause(): \Throwable
    {
        $e = $this;
        while ($e->getPrevious()) {
            $e = $e->getPrevious();
        }
        return $e;
    }
}
