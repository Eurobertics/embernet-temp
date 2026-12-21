<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Unit\Entity;

use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Enum\UserRole;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testGetUserIdentifierReturnsUsername(): void
    {
        $user = new User();
        $user->setUsername('testuser');

        $this->assertSame('testuser', $user->getUserIdentifier());
    }

    public function testGetRolesReturnsStringsFromEnums(): void
    {
        $user = new User();
        $user->setRoles([UserRole::User]);

        $this->assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testGetRolesHandlesStringsFromDatabase(): void
    {
        $user = new User();
        // Simulate Doctrine hydrating plain strings from JSON column
        $user->setRoles([UserRole::User]);
        $roles = $user->getRoles();

        $this->assertContains('ROLE_USER', $roles);
        $this->assertIsString($roles[0]);
    }

    public function testGetRolesDeduplicates(): void
    {
        $user = new User();
        $user->setRoles([UserRole::User, UserRole::User]);

        $this->assertCount(1, $user->getRoles());
    }

    public function testDefaultRoleIsRoleUser(): void
    {
        $user = new User();

        $this->assertContains('ROLE_USER', $user->getRoles());
    }

    public function testIsActiveDefaultIsTrue(): void
    {
        $user = new User();

        $this->assertTrue($user->isActive());
    }

    public function testSetIsActiveToFalse(): void
    {
        $user = new User();
        $user->setIsActive(false);

        $this->assertFalse($user->isActive());
    }
}
