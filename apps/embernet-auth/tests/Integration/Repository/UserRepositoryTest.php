<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Enum\UserRole;
use EmberNet\Auth\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class UserRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private UserRepository $repository;

    protected function setUp(): void
    {
        static::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->repository = $container->get(UserRepository::class);
    }

    public function testSaveAndFindByUsername(): void
    {
        $user = $this->makeUser('findme', 'findme@example.com');
        $this->repository->save($user);

        $this->em->clear();
        $found = $this->repository->findByUsername('findme');

        $this->assertNotNull($found);
        $this->assertSame('findme', $found->getUsername());
        $this->assertSame('findme@example.com', $found->getEmail());
    }

    public function testFindByUsernameReturnsNullForUnknownUsername(): void
    {
        $this->assertNull($this->repository->findByUsername('doesnotexist'));
    }

    public function testFindByEmail(): void
    {
        $user = $this->makeUser('emailuser', 'unique@example.com');
        $this->repository->save($user);

        $this->em->clear();
        $found = $this->repository->findByEmail('unique@example.com');

        $this->assertNotNull($found);
        $this->assertSame('emailuser', $found->getUsername());
    }

    public function testFindByEmailReturnsNullForUnknownEmail(): void
    {
        $this->assertNull($this->repository->findByEmail('unknown@example.com'));
    }

    public function testSavePersistsRolesCorrectly(): void
    {
        $user = $this->makeUser('adminuser', 'admin@example.com');
        $user->setRoles([UserRole::Admin]);
        $this->repository->save($user);

        $this->em->clear();
        $found = $this->repository->findByUsername('adminuser');

        $this->assertContains('ROLE_ADMIN', $found->getRoles());
    }

    private function makeUser(string $username, string $email): User
    {
        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword('hashed_password');

        return $user;
    }
}
