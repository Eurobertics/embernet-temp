<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Unit\Entity;

use EmberNet\Auth\Entity\RefreshToken;
use EmberNet\Auth\Entity\User;
use PHPUnit\Framework\TestCase;

class RefreshTokenTest extends TestCase
{
    public function testSetTokenStoresSha256Hash(): void
    {
        $token = new RefreshToken();
        $raw = 'mysecretrawtoken';
        $token->setToken($raw);

        $this->assertSame(hash('sha256', $raw), $token->getToken());
    }

    public function testIsValidReturnsTrueWhenNotRevokedAndNotExpired(): void
    {
        $token = $this->makeToken(new \DateTimeImmutable('+1 hour'));

        $this->assertTrue($token->isValid());
    }

    public function testIsValidReturnsFalseWhenExpired(): void
    {
        $token = $this->makeToken(new \DateTimeImmutable('-1 hour'));

        $this->assertFalse($token->isValid());
    }

    public function testIsValidReturnsFalseWhenRevoked(): void
    {
        $token = $this->makeToken(new \DateTimeImmutable('+1 hour'));
        $token->setRevokedAt(new \DateTimeImmutable());

        $this->assertFalse($token->isValid());
    }

    public function testIsValidReturnsFalseWhenRevokedAndExpired(): void
    {
        $token = $this->makeToken(new \DateTimeImmutable('-1 hour'));
        $token->setRevokedAt(new \DateTimeImmutable('-2 hours'));

        $this->assertFalse($token->isValid());
    }

    private function makeToken(\DateTimeImmutable $expiresAt): RefreshToken
    {
        $user = $this->createStub(User::class);

        $token = new RefreshToken();
        $token->setToken('rawtoken');
        $token->setUser($user);
        $token->setExpiresAt($expiresAt);

        return $token;
    }
}
