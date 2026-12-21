<?php

declare(strict_types=1);

namespace EmberNet\Auth\Tests\Unit\Service;

use EmberNet\Auth\Entity\RevokedToken;
use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Exception\AuthenticationException;
use EmberNet\Auth\Repository\RefreshTokenRepository;
use EmberNet\Auth\Repository\RevokedTokenRepository;
use EmberNet\Auth\Service\AuthService;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthServiceTest extends TestCase
{
    private JWTTokenManagerInterface&Stub $jwtManager;
    private JWTEncoderInterface&Stub $jwtEncoder;
    private RevokedTokenRepository&Stub $revokedTokenRepository;
    private AuthService $service;

    protected function setUp(): void
    {
        $this->jwtManager = $this->createStub(JWTTokenManagerInterface::class);
        $this->jwtEncoder = $this->createStub(JWTEncoderInterface::class);
        $this->revokedTokenRepository = $this->createStub(RevokedTokenRepository::class);

        $this->service = new AuthService(
            $this->createStub(UserPasswordHasherInterface::class),
            $this->jwtManager,
            $this->jwtEncoder,
            $this->createStub(RefreshTokenRepository::class),
            $this->revokedTokenRepository
        );
    }

    // --- authenticate() ---

    public function testAuthenticateHappyPathReturnsTokenArray(): void
    {
        $user = $this->makeActiveUser();
        $jwt = $this->makeFakeJwt(time() + 3600);

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects($this->once())->method('isPasswordValid')->willReturn(true);

        $refreshTokenRepository = $this->createMock(RefreshTokenRepository::class);
        $refreshTokenRepository->expects($this->once())->method('save');

        $this->jwtManager->method('create')->willReturn($jwt);

        $service = new AuthService(
            $hasher,
            $this->jwtManager,
            $this->jwtEncoder,
            $refreshTokenRepository,
            $this->revokedTokenRepository
        );
        $service->setUserToAuthenticate($user, 'password');
        $result = $service->authenticate();

        $this->assertArrayHasKey('access_token', $result);
        $this->assertArrayHasKey('refresh_token', $result);
        $this->assertArrayHasKey('expires_at', $result);
        $this->assertSame($jwt, $result['access_token']);
        $this->assertIsString($result['refresh_token']);
        $this->assertIsInt($result['expires_at']);
    }

    public function testAuthenticateThrowsWhenUserIsInactive(): void
    {
        $user = $this->makeActiveUser();
        $user->setIsActive(false);

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects($this->never())->method('isPasswordValid');

        $refreshTokenRepository = $this->createMock(RefreshTokenRepository::class);
        $refreshTokenRepository->expects($this->never())->method('save');

        $service = new AuthService(
            $hasher,
            $this->jwtManager,
            $this->jwtEncoder,
            $refreshTokenRepository,
            $this->revokedTokenRepository
        );
        $service->setUserToAuthenticate($user, 'password');

        $this->expectException(AuthenticationException::class);
        $service->authenticate();
    }

    public function testAuthenticateThrowsWhenPasswordIsInvalid(): void
    {
        $user = $this->makeActiveUser();

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects($this->once())->method('isPasswordValid')->willReturn(false);

        $refreshTokenRepository = $this->createMock(RefreshTokenRepository::class);
        $refreshTokenRepository->expects($this->never())->method('save');

        $service = new AuthService(
            $hasher,
            $this->jwtManager,
            $this->jwtEncoder,
            $refreshTokenRepository,
            $this->revokedTokenRepository
        );
        $service->setUserToAuthenticate($user, 'wrongpassword');

        $this->expectException(AuthenticationException::class);
        $service->authenticate();
    }

    // --- validateToken() ---

    public function testValidateTokenReturnsTrueForValidToken(): void
    {
        $jwt = $this->makeFakeJwt(time() + 3600);

        $this->jwtEncoder->method('decode')->willReturn(['exp' => time() + 3600]);
        $this->revokedTokenRepository->method('findByTokenHash')->willReturn(null);

        $this->assertTrue($this->service->validateToken($jwt));
    }

    public function testValidateTokenReturnsFalseWhenDecodeFails(): void
    {
        $this->jwtEncoder->method('decode')
            ->willThrowException(new JWTDecodeFailureException(JWTDecodeFailureException::EXPIRED_TOKEN, 'Expired'));

        $this->assertFalse($this->service->validateToken('invalid.token.here'));
    }

    public function testValidateTokenReturnsFalseWhenTokenIsRevoked(): void
    {
        $jwt = $this->makeFakeJwt(time() + 3600);

        $this->jwtEncoder->method('decode')->willReturn(['exp' => time() + 3600]);
        $this->revokedTokenRepository->method('findByTokenHash')->willReturn(new RevokedToken());

        $this->assertFalse($this->service->validateToken($jwt));
    }

    // --- getJwtExpiresAt() ---

    public function testGetJwtExpiresAtReturnsCorrectDateTime(): void
    {
        $exp = time() + 3600;
        $jwt = $this->makeFakeJwt($exp);

        $result = $this->service->getJwtExpiresAt($jwt);

        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame($exp, $result->getTimestamp());
    }

    // --- createTokensForUser() ---

    public function testCreateTokensForUserReturnsCorrectStructure(): void
    {
        $user = $this->makeActiveUser();
        $jwt = $this->makeFakeJwt(time() + 3600);

        $refreshTokenRepository = $this->createMock(RefreshTokenRepository::class);
        $refreshTokenRepository->expects($this->once())->method('save');

        $this->jwtManager->method('create')->willReturn($jwt);

        $service = new AuthService(
            $this->createStub(UserPasswordHasherInterface::class),
            $this->jwtManager,
            $this->jwtEncoder,
            $refreshTokenRepository,
            $this->revokedTokenRepository
        );

        $result = $service->createTokensForUser($user);

        $this->assertArrayHasKey('access_token', $result);
        $this->assertArrayHasKey('refresh_token', $result);
        $this->assertArrayHasKey('expires_at', $result);
        $this->assertSame($jwt, $result['access_token']);
    }

    private function makeActiveUser(): User
    {
        $user = new User();
        $user->setUsername('testuser');
        $user->setEmail('test@example.com');
        $user->setPassword('hashed');
        $user->setIsActive(true);

        return $user;
    }

    private function makeFakeJwt(int $exp): string
    {
        $header = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode(['exp' => $exp, 'username' => 'testuser']));

        return "{$header}.{$payload}.fakesignature";
    }
}
