<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Auth\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LogoutControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testLogoutHappyPathReturnsOk(): void
    {
        ['access_token' => $accessToken, 'refresh_token' => $refreshToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $accessToken, 'refresh_token' => $refreshToken])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
    }

    public function testLogoutRevokesAccessToken(): void
    {
        ['access_token' => $accessToken, 'refresh_token' => $refreshToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $accessToken, 'refresh_token' => $refreshToken])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        // Validate should now reject the revoked access token
        $client->request(
            'POST',
            '/api/v1/validate',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $accessToken])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLogoutRevokesRefreshToken(): void
    {
        ['access_token' => $accessToken, 'refresh_token' => $refreshToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $accessToken, 'refresh_token' => $refreshToken])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        // Refresh should now reject the revoked refresh token
        $client->request(
            'POST',
            '/api/v1/refresh',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['refresh_token' => $refreshToken])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLogoutWithInvalidRefreshTokenReturns401(): void
    {
        ['access_token' => $accessToken] = $this->loginAndGetTokens();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $accessToken, 'refresh_token' => 'invalidtoken'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLogoutWithMissingFieldsReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => 'sometoken'])
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testLogoutWithoutBearerReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/logout',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['access_token' => 'sometoken', 'refresh_token' => 'sometoken'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function loginAndGetTokens(): array
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setUsername('logoutuser');
        $user->setEmail('logout@example.com');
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
            json_encode(['username' => 'logoutuser', 'password' => 'password'])
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['data'];
    }
}
