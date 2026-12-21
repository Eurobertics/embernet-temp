<?php

namespace EmberNet\Core\Tests\Unit\Exception;

use EmberNet\Core\Exception\PersistensException;
use PHPUnit\Framework\TestCase;

class PersistensExceptionTest extends TestCase
{
    public function testGetRootCauseReturnsSelfWhenNoPrevious(): void
    {
        $exception = new PersistensException('something failed');
        $this->assertSame($exception, $exception->getRootCause());
    }

    public function testGetRootCauseTraversesSingleLevel(): void
    {
        $root = new \RuntimeException('root');
        $exception = new PersistensException('wrapper', 0, $root);
        $this->assertSame($root, $exception->getRootCause());
    }

    public function testGetRootCauseTraversesMultipleLevels(): void
    {
        $root = new \RuntimeException('root');
        $middle = new \RuntimeException('middle', 0, $root);
        $exception = new PersistensException('outer', 0, $middle);
        $this->assertSame($root, $exception->getRootCause());
    }
}
