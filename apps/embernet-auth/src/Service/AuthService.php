<?php

declare(strict_types=1);

namespace EmberNet\Auth\Service;

use EmberNet\Auth\Entity\RefreshToken;
use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Exception\AuthenticationException;
use EmberNet\Auth\Repository\RefreshTokenRepository;
use EmberNet\Auth\Repository\RevokedTokenRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthService
{
    private User $userEntity;
    private string $userPassword;

    public function __construct(
        private UserPasswordHasherInterface $userPasswordHasher,
        private JWTTokenManagerInterface $jWTTokenManager,
        private JWTEncoderInterface $jwtEncoder,
        private RefreshTokenRepository $refreshTokenRepository,
        private RevokedTokenRepository $revokedTokenRepository
    )
    {
    }

    public function setUserToAuthenticate(User $user, string $password): void
    {
        $this->userEntity = $user;
        $this->userPassword = $password;
    }

    public function authenticate(): array
    {
        if (!$this->userEntity->isActive()) {
            throw new AuthenticationException('Login Error!');
        }

        if (!$this->userPasswordHasher->isPasswordValid($this->userEntity, $this->userPassword)) {
            throw new AuthenticationException('Login Error!');
        }

        return $this->createTokensForUser($this->userEntity);
    }

    public function validateToken(string $jwt): bool
    {
        try {
            $this->jwtEncoder->decode($jwt);
        } catch (JWTDecodeFailureException) {
            return false;
        }

        return $this->revokedTokenRepository->findByTokenHash(hash('sha256', $jwt)) === null;
    }

    public function tokenExpireIsValid(string $access_token): bool
    {
        $expiresAt = $this->getJwtExpiresAt($access_token);
        return ((new \DateTimeImmutable()) < $expiresAt);
    }

    public function getJwtExpiresAt(string $jwt): \DateTimeImmutable
    {
        $payload = json_decode(base64_decode(explode('.', $jwt)[1]), true);

        return (new \DateTimeImmutable())->setTimestamp($payload['exp']);
    }

    public function createTokensForUser(User $user): array
    {
        $jwt = $this->jWTTokenManager->create($user);
        $expiresAt = $this->getJwtExpiresAt($jwt);
        $rawToken = $this->createRefreshToken($user);

        return [
            'access_token' => $jwt,
            'refresh_token' => $rawToken,
            'expires_at' => $expiresAt->getTimestamp(),
        ];
    }

    private function createRefreshToken(User $user): string
    {
        $rawToken = bin2hex(random_bytes(64));

        $refreshToken = new RefreshToken();
        $refreshToken->setToken($rawToken);
        $refreshToken->setUser($user);
        $refreshToken->setExpiresAt(new \DateTimeImmutable('+30 days'));

        $this->refreshTokenRepository->save($refreshToken);

        return $rawToken;
    }
}
