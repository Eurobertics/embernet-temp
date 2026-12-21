<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Repository\RefreshTokenRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RefreshControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testRefreshHappyPathReturnsNewTokens(): void
    {
        ['refresh_token' => $rawRefreshToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['refresh_token' => $rawRefreshToken])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('access_token', $data['data']);
        $this->assertArrayHasKey('refresh_token', $data['data']);
        $this->assertNotSame($rawRefreshToken, $data['data']['refresh_token']);
    }

    public function testRefreshRevokesOldRefreshToken(): void
    {
        ['refresh_token' => $rawRefreshToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['refresh_token' => $rawRefreshToken])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        // Old token should now be revoked — using it again must fail
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['refresh_token' => $rawRefreshToken])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testRefreshWithInvalidTokenReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['refresh_token' => 'invalidtoken'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testRefreshWithMissingTokenReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([])
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testRefreshWithoutBearerReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['refresh_token' => 'sometoken'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function loginAndGetTokens(): array
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setUsername('refreshuser');
        $user->setEmail('refresh@example.com');
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $this->em->persist($user);
        $this->em->flush();
        $this->em->clear();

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
            json_encode(['username' => 'refreshuser', 'password' => 'password'])
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['data'];
    }
}
