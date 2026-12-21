<?php

namespace EmberNet\Hub\Tests\Unit\Security;

use EmberNet\Hub\Security\ApiAuthenticationEntryPoint;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class ApiAuthenticationEntryPointTest extends TestCase
{
    private ApiAuthenticationEntryPoint $entryPoint;

    protected function setUp(): void
    {
        $this->entryPoint = new ApiAuthenticationEntryPoint();
    }

    public function testStart_Returns401UnauthorizedStatus(): void
    {
        $request = new Request();

        $response = $this->entryPoint->start($request);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testStart_ResponseBodyContainsErrorKey(): void
    {
        $request = new Request();

        $response = $this->entryPoint->start($request);
        $data = json_decode($response->getContent(), true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('error', $data);
        $this->assertSame('Authentication required', $data['error']);
    }

    public function testStart_WithAuthException_StillReturns401(): void
    {
        $request = new Request();
        $exception = new AuthenticationException('No token provided');

        $response = $this->entryPoint->start($request, $exception);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testStart_WithNullException_Returns401(): void
    {
        $request = new Request();

        $response = $this->entryPoint->start($request, null);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }
}
