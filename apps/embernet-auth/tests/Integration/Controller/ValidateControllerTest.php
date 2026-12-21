<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Auth\Entity\RevokedToken;
use EmberNet\Auth\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ValidateControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testValidateWithValidTokenReturnsOk(): void
    {
        $jwt = $this->loginAndGetJwt();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/validate',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $jwt])
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
    }

    public function testValidateWithRevokedTokenReturns401(): void
    {
        $jwt = $this->loginAndGetJwt();

        $revokedToken = new RevokedToken();
        $revokedToken->setTokenHash(hash('sha256', $jwt));
        $revokedToken->setExpiresAt(new \DateTimeImmutable('+1 hour'));
        $this->em->persist($revokedToken);
        $this->em->flush();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/validate',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => $jwt])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testValidateWithInvalidTokenReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/validate',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['access_token' => 'this.is.invalid'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testValidateWithMissingTokenReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/validate',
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

    public function testValidateWithoutBearerReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['access_token' => 'sometoken'])
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function loginAndGetJwt(): string
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setUsername('validateuser');
        $user->setEmail('validate@example.com');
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
            json_encode(['username' => 'validateuser', 'password' => 'password'])
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['data']['access_token'];
    }
}
