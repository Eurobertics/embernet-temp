<?php

declare(strict_types=1);

namespace EmberNet\Ai\Tests\Service;

use EmberNet\Ai\Service\CoreApiClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CoreApiClientTest extends TestCase
{
    public function testGetSensorNotesReturnsEmptyArrayWhenCoreHasNoNotes(): void
    {
        $httpClient = new MockHttpClient(new MockResponse(json_encode([
            'status' => 'ok',
            'data' => [],
        ], JSON_THROW_ON_ERROR)));

        $client = new CoreApiClient('test-token', 'http://embernet-core-api', $httpClient);

        self::assertSame([], $client->getSensorNotes('sensor-1'));
    }

    public function testCoreApiUrlWithTrailingSlashDoesNotCreateDoubleSlashPath(): void
    {
        $httpClient = new MockHttpClient(function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            self::assertSame(
                'http://embernet-core-api/api/v1/analysis-states',
                $url
            );

            return new MockResponse(json_encode([
                'status' => 'ok',
                'data' => [],
            ], JSON_THROW_ON_ERROR));
        });

        $client = new CoreApiClient('test-token', 'http://embernet-core-api/', $httpClient);

        self::assertSame([], $client->getAnalysisState());
    }
}
