<?php

namespace EmberNet\Core\Tests\Unit\Validator;

use EmberNet\Core\Exception\ValidatorException;
use EmberNet\Core\Service\Validation\SensorSourceValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SensorSourceValidatorTest extends TestCase
{
    // --- assertIntervalSeconds ---

    #[DataProvider('validIntervalProvider')]
    public function testValidIntervalSecondsDoesNotThrow(int $seconds): void
    {
        SensorSourceValidator::assertIntervalSeconds($seconds);
        $this->addToAssertionCount(1);
    }

    public static function validIntervalProvider(): array
    {
        return [
            'minimum (10)' => [10],
            'maximum (86400)' => [86400],
            'one hour' => [3600],
            'one day minus one' => [86399],
            'eleven seconds' => [11],
        ];
    }

    #[DataProvider('invalidIntervalProvider')]
    public function testInvalidIntervalSecondsThrowsValidatorException(int $seconds): void
    {
        $this->expectException(ValidatorException::class);
        SensorSourceValidator::assertIntervalSeconds($seconds);
    }

    public static function invalidIntervalProvider(): array
    {
        return [
            'one below minimum (9)' => [9],
            'one above maximum (86401)' => [86401],
            'zero' => [0],
            'negative' => [-100],
        ];
    }

    public function testIntervalExceptionHasCorrectField(): void
    {
        try {
            SensorSourceValidator::assertIntervalSeconds(5);
            $this->fail('Expected ValidatorException was not thrown');
        } catch (ValidatorException $e) {
            $this->assertSame('interval_seconds', $e->field);
        }
    }

    // --- assertIdentifier ---

    #[DataProvider('validIdentifierProvider')]
    public function testValidIdentifierDoesNotThrow(string $identifier): void
    {
        SensorSourceValidator::assertIdentifier($identifier);
        $this->addToAssertionCount(1);
    }

    public static function validIdentifierProvider(): array
    {
        return [
            'minimum length (3)' => ['abc'],
            'alphanumeric' => ['sensor1'],
            'with single dash' => ['temp-sensor'],
            'multiple segments' => ['temp-sensor-01'],
            'numbers only' => ['123'],
            'maximum length (64)' => [str_repeat('a', 64)],
        ];
    }

    #[DataProvider('invalidIdentifierProvider')]
    public function testInvalidIdentifierThrowsValidatorException(string $identifier): void
    {
        $this->expectException(ValidatorException::class);
        SensorSourceValidator::assertIdentifier($identifier);
    }

    public static function invalidIdentifierProvider(): array
    {
        return [
            'too short (2 chars)' => ['ab'],
            'too long (65 chars)' => [str_repeat('a', 65)],
            'leading dash' => ['-sensor'],
            'trailing dash' => ['sensor-'],
            'double dash' => ['sen--sor'],
            'uppercase letter' => ['Sensor'],
            'dot separator' => ['sen.sor'],
            'space in middle' => ['sen sor'],
            'underscore' => ['sen_sor'],
        ];
    }

    public function testIdentifierExceptionHasCorrectField(): void
    {
        try {
            SensorSourceValidator::assertIdentifier('ab');
            $this->fail('Expected ValidatorException was not thrown');
        } catch (ValidatorException $e) {
            $this->assertSame('identifier', $e->field);
        }
    }

    // --- assertUuid ---

    public function testNullUuidDoesNotThrow(): void
    {
        SensorSourceValidator::assertUuid(null);
        $this->addToAssertionCount(1);
    }

    public function testEmptyStringUuidDoesNotThrow(): void
    {
        SensorSourceValidator::assertUuid('');
        $this->addToAssertionCount(1);
    }

    public function testValidRfc4122UuidDoesNotThrow(): void
    {
        SensorSourceValidator::assertUuid('550e8400-e29b-41d4-a716-446655440000');
        $this->addToAssertionCount(1);
    }

    public function testInvalidUuidThrowsValidatorException(): void
    {
        $this->expectException(ValidatorException::class);
        SensorSourceValidator::assertUuid('not-a-valid-uuid');
    }

    public function testUuidExceptionHasCorrectField(): void
    {
        try {
            SensorSourceValidator::assertUuid('invalid-uuid-value');
            $this->fail('Expected ValidatorException was not thrown');
        } catch (ValidatorException $e) {
            $this->assertSame('id', $e->field);
        }
    }
}
