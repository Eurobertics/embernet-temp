<?php

namespace EmberNet\Hub\Tests\Unit\Security;

use EmberNet\Hub\Security\TokenAuthenticator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class TokenAuthenticatorTest extends TestCase
{
    private LoggerInterface&Stub $logger;
    private TokenAuthenticator $authenticator;

    private const VALID_TOKEN = 'valid-api-token-123';

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->authenticator = new TokenAuthenticator(self::VALID_TOKEN, $this->logger);
    }

    public function testSupports_RequestWithAuthorizationHeader_ReturnsTrue(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer ' . self::VALID_TOKEN);

        $this->assertTrue($this->authenticator->supports($request));
    }

    public function testSupports_RequestWithoutAuthorizationHeader_ReturnsFalse(): void
    {
        $request = new Request();

        $this->assertFalse($this->authenticator->supports($request));
    }

    public function testAuthenticate_ValidBearerToken_ReturnsSelfValidatingPassport(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer ' . self::VALID_TOKEN);

        $passport = $this->authenticator->authenticate($request);

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
    }

    public function testAuthenticate_CorrectToken_PassportContainsApiUser(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer ' . self::VALID_TOKEN);

        $passport = $this->authenticator->authenticate($request);
        $user = $passport->getUser();

        $this->assertSame('api_user', $user->getUserIdentifier());
    }

    public function testAuthenticate_CorrectToken_UserHasRoleApi(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer ' . self::VALID_TOKEN);

        $passport = $this->authenticator->authenticate($request);
        $user = $passport->getUser();

        $this->assertContains('ROLE_API', $user->getRoles());
    }

    public function testAuthenticate_WrongToken_ThrowsAuthenticationException(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer wrong-token');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid token');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticate_NonBearerAuthorizationType_ThrowsAuthenticationException(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Basic dXNlcjpwYXNzd29yZA==');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid token type');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticate_EmptyBearerToken_ThrowsAuthenticationException(): void
    {
        $request = new Request();
        $request->headers->set('Authorization', 'Bearer ');

        $this->expectException(AuthenticationException::class);

        $this->authenticator->authenticate($request);
    }

    public function testOnAuthenticationFailure_Returns401Response(): void
    {
        $request = new Request();
        $exception = new AuthenticationException('Test failure');

        $response = $this->authenticator->onAuthenticationFailure($request, $exception);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testOnAuthenticationFailure_ResponseIsJson(): void
    {
        $request = new Request();
        $exception = new AuthenticationException('Test failure');

        $response = $this->authenticator->onAuthenticationFailure($request, $exception);
        $data = json_decode($response->getContent(), true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('error', $data);
        $this->assertSame('Authentication failed', $data['error']);
    }

    public function testOnAuthenticationSuccess_ReturnsNull(): void
    {
        $request = new Request();
        $token = $this->createStub(TokenInterface::class);

        $result = $this->authenticator->onAuthenticationSuccess($request, $token, 'api');

        $this->assertNull($result);
    }
}
