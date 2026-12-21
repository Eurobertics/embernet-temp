<?php

namespace EmberNet\Core\Tests\Unit\Exception;

use EmberNet\Core\Exception\ValidatorException;
use PHPUnit\Framework\TestCase;

class ValidatorExceptionTest extends TestCase
{
    public function testFieldPropertyIsSet(): void
    {
        $exception = new ValidatorException('my_field', 'some message');
        $this->assertSame('my_field', $exception->field);
    }

    public function testMessageContainsFieldAndText(): void
    {
        $exception = new ValidatorException('identifier', 'must be lowercase');
        $this->assertSame('[identifier] must be lowercase', $exception->getMessage());
    }

    public function testExtendsInvalidArgumentException(): void
    {
        $exception = new ValidatorException('test', 'msg');
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testPreviousExceptionIsChained(): void
    {
        $previous = new \RuntimeException('root cause');
        $exception = new ValidatorException('field', 'message', 0, $previous);
        $this->assertSame($previous, $exception->getPrevious());
    }
}
