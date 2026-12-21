<?php

namespace EmberNet\Hub\Tests\Unit\Http;

use EmberNet\Hub\Http\HubHttpClient;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class HubHttpClientTest extends TestCase
{
    private HttpClientInterface&Stub $httpClient;
    private HubHttpClient $hubHttpClient;

    protected function setUp(): void
    {
        $this->httpClient = $this->createStub(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);
    }

    public function testBuildApiRequest_SuccessfulGet_ReturnsData(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $responseData = ['model' => 'gpt-4o', 'base_prompt' => 'You are helpful.'];
        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => $responseData]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'http://core-api/api/v1/master-ai/context', $this->anything())
            ->willReturn($response);

        $result = $this->hubHttpClient->buildApiRequest('GET', 'api/v1/master-ai/context');

        $this->assertSame($responseData, $result);
    }

    public function testBuildApiRequest_WithQueryParams_AppendsQueryStringToUrl(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'http://core-api/api/v1/test?foo=bar&baz=qux', $this->anything())
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', 'api/v1/test', ['foo' => 'bar', 'baz' => 'qux']);
    }

    public function testBuildApiRequest_WithoutParams_NoQueryString(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'http://core-api/api/v1/test', $this->anything())
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_BaseUrlWithoutTrailingSlash_AddsSingleSeparator(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'http://core-api/api/v1/test', $this->anything())
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', '/api/v1/test');
    }

    public function testBuildApiRequest_WithBody_DecodesAndSendsAsJson(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                $this->anything(),
                $this->callback(fn($opts) => $opts['json'] === ['content' => 'hello', 'role' => 'user'])
            )
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('POST', 'api/v1/test', [], json_encode(['content' => 'hello', 'role' => 'user']));
    }

    public function testBuildApiRequest_WithoutBody_DoesNotSetJsonOption(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                $this->anything(),
                $this->callback(fn($opts) => !array_key_exists('json', $opts))
            )
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_SetsAuthorizationBearerHeader(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->callback(fn($opts) => $opts['headers']['Authorization'] === 'Bearer test-token')
            )
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_SetsContentTypeJsonHeader(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $this->httpClient);

        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->callback(fn($opts) => $opts['headers']['Content-Type'] === 'application/json')
            )
            ->willReturn($response);

        $this->hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_Non200StatusCode_ThrowsRuntimeException(): void
    {
        $response = $this->createMockResponse(500, ['status' => 'error', 'message' => 'Internal Server Error']);
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);
        $hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $httpClient);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Error got bad response from EmberNet-Core-API/');

        $hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_StatusNotOk_ThrowsRuntimeException(): void
    {
        $response = $this->createMockResponse(200, ['status' => 'error', 'message' => 'Not found']);
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);
        $hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $httpClient);

        $this->expectException(\RuntimeException::class);

        $hubHttpClient->buildApiRequest('GET', 'api/v1/test');
    }

    public function testBuildApiRequest_EmptyData_ReturnsEmptyArray(): void
    {
        $response = $this->createMockResponse(200, ['status' => 'ok']);
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);
        $hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $httpClient);

        $result = $hubHttpClient->buildApiRequest('GET', 'api/v1/test');

        $this->assertSame([], $result);
    }

    public function testBuildApiRequest_NullData_ReturnsEmptyArray(): void
    {
        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => null]);
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);
        $hubHttpClient = new HubHttpClient('test-token', 'http://core-api/', $httpClient);

        $result = $hubHttpClient->buildApiRequest('GET', 'api/v1/test');

        $this->assertSame([], $result);
    }

    public function testBuildApiRequest_TrimsWhitespaceFromToken(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $clientWithPaddedToken = new HubHttpClient('  padded-token  ', 'http://core-api/', $this->httpClient);
        $response = $this->createMockResponse(200, ['status' => 'ok', 'data' => []]);

        $this->httpClient->expects($this->once())
            ->method('request')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->callback(fn($opts) => $opts['headers']['Authorization'] === 'Bearer padded-token')
            )
            ->willReturn($response);

        $clientWithPaddedToken->buildApiRequest('GET', 'api/v1/test');
    }

    private function createMockResponse(int $statusCode, array $data): ResponseInterface&Stub
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getContent')->willReturn(json_encode($data));
        return $response;
    }
}
