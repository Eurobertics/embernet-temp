<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\AiAnalysisResult;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\ResultStatus;
use EmberNet\Core\Enum\SensorType;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetAnalysedHistoryControllerTest extends WebTestCase
{
    private const SENSOR_IDENTIFIER = 'history-test-sensor';
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
    }

    public function testGetHistoryReturnsSortedResults(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-history?sensor_identifier=' . self::SENSOR_IDENTIFIER,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $responseData['status']);
        $this->assertCount(2, $responseData['data']);

        // Assert sorted DESC by created_at — newest first
        $this->assertSame('Second analysis', $responseData['data'][0]['summary']);
        $this->assertSame('First analysis', $responseData['data'][1]['summary']);

        // Assert DateTime fields are formatted as ATOM strings
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $responseData['data'][0]['created_at']
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $responseData['data'][0]['analysis_period_from']
        );
    }

    public function testGetHistoryRespectsLimit(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-history?sensor_identifier=' . self::SENSOR_IDENTIFIER . '&limit=1',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $responseData['data']);
        $this->assertSame('Second analysis', $responseData['data'][0]['summary']);
    }

    public function testGetHistoryWithoutSensorIdentifierReturns500(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-history',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(500, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $responseData['status']);
    }

    public function testGetHistoryForUnknownSensorReturnsEmptyData(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-history?sensor_identifier=does-not-exist',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $responseData['status']);
        $this->assertCount(0, $responseData['data']);
    }

    private function persistFixtures(): void
    {
        $sensor = new SensorSource(
            name: 'History Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: self::SENSOR_IDENTIFIER,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            analysis_interval_seconds: 3600,
        );
        $this->em->persist($sensor);

        $resultA = $this->makeAnalysisResult(
            summary: 'First analysis',
            createdAt: new \DateTimeImmutable('2026-03-01T10:00:00+00:00'),
            periodFrom: new \DateTimeImmutable('2026-02-28T00:00:00+00:00'),
            periodTo: new \DateTimeImmutable('2026-03-01T00:00:00+00:00'),
        );
        $resultB = $this->makeAnalysisResult(
            summary: 'Second analysis',
            createdAt: new \DateTimeImmutable('2026-03-02T10:00:00+00:00'),
            periodFrom: new \DateTimeImmutable('2026-03-01T00:00:00+00:00'),
            periodTo: new \DateTimeImmutable('2026-03-02T00:00:00+00:00'),
        );

        $this->em->persist($resultA);
        $this->em->persist($resultB);
        $this->em->flush();
        $this->em->clear();
    }

    private function makeAnalysisResult(
        string $summary,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $periodFrom,
        \DateTimeImmutable $periodTo,
    ): AiAnalysisResult {
        $result = new AiAnalysisResult(
            sensor_identifier: self::SENSOR_IDENTIFIER,
            sensor_type: SensorType::Temperature,
            analysis_period_from: $periodFrom,
            analysis_period_to: $periodTo,
            status: ResultStatus::OK,
            summary: $summary,
            findings: 'Test findings',
            anomalies: 'None',
            model_used: 'llama3.2:3b',
        );
        // Override created_at for deterministic sort order in tests
        $result->setCreatedAt($createdAt);
        return $result;
    }
}
