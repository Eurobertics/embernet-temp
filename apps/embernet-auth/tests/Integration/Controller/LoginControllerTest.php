<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Auth\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testLoginHappyPathReturnsTokens(): void
    {
        $this->persistUser('loginuser', 'login@example.com', 'secret123');

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'loginuser', 'password' => 'secret123'])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('access_token', $data['data']);
        $this->assertArrayHasKey('refresh_token', $data['data']);
        $this->assertArrayHasKey('expires_at', $data['data']);
    }

    public function testLoginWithWrongPasswordReturns401(): void
    {
        $this->persistUser('wrongpwuser', 'wrongpw@example.com', 'correctpassword');

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'wrongpwuser', 'password' => 'wrongpassword'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testLoginWithUnknownUserReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'nobody', 'password' => 'password'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLoginWithInactiveUserReturns401(): void
    {
        $this->persistUser('inactiveuser', 'inactive@example.com', 'password', active: false);

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'inactiveuser', 'password' => 'password'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLoginWithMissingFieldsReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'someuser'])
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testLoginWithoutBearerReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['username' => 'someuser', 'password' => 'password'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLoginWithWrongBearerReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/login',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer wrongtoken',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['username' => 'someuser', 'password' => 'password'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function persistUser(string $username, string $email, string $plainPassword, bool $active = true): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword($hasher->hashPassword($user, $plainPassword));
        $user->setIsActive($active);

        $this->em->persist($user);
        $this->em->flush();
        $this->em->clear();
    }
}
