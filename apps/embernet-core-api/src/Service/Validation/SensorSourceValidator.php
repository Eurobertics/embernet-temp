<?php

namespace EmberNet\Core\Service\Validation;

use EmberNet\Core\Exception\ValidatorException;
use Symfony\Component\Uid\Exception\InvalidArgumentException as UidInvalidArgumentException;
use Symfony\Component\Uid\Uuid;

final class SensorSourceValidator
{
    public const INTERVAL_SECONDS_MIN = 10;
    public const INTERVAL_SECONDS_MAX = 86400;
    public const IDENTIFIER_MIN_LENGTH = 3;
    public const IDENTIFIER_MAX_LENGTH = 64;

    public static function assertIntervalSeconds(int $seconds): void
    {
        if ($seconds < self::INTERVAL_SECONDS_MIN || $seconds > self::INTERVAL_SECONDS_MAX) {
            throw new ValidatorException(
                'interval_seconds',
                sprintf("Interval must be between %d and %d seconds!", self::INTERVAL_SECONDS_MIN, self::INTERVAL_SECONDS_MAX));
        }
    }

    public static function assertUuid(?string $uuid): void
    {
        if($uuid === null || $uuid === '') {
            return; // nullable erlaubt (für create)
        }

        try {
            Uuid::fromRfc4122($uuid);
        } catch (UidInvalidArgumentException $e) {
                throw new ValidatorException(
                'id',
                sprintf('Invalid RFC4122 UUID provided: "%s"', $uuid),
                previous: $e
            );
        }
    }

    public static function assertIdentifier(string $identifier): void
    {
        $length = strlen($identifier);

        if ($length < self::IDENTIFIER_MIN_LENGTH || $length > self::IDENTIFIER_MAX_LENGTH) {
            throw new ValidatorException(
                'identifier',
                sprintf(
                    'Identifier must be between %d and %d characters long!',
                    self::IDENTIFIER_MIN_LENGTH,
                    self::IDENTIFIER_MAX_LENGTH
                )
            );
        }

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $identifier)) {
            throw new ValidatorException(
                'identifier',
                'Identifier may only contain lowercase letters, numbers and single dashes (no leading, trailing or double dashes).'
            );
        }
    }
}
