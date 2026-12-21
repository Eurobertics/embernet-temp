<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\ResultStatus;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Enum\SensorUnit;
use EmberNet\Core\Repository\AiAnalysisResultRepository;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorDataPointRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class SaveAiAnalysedResultsControllerTest extends WebTestCase
{
    private const SENSOR_IDENTIFIER = 'ai-test-sensor';
    private const API_TOKEN = 'test-api-token';
    private const PERIOD_FROM = '2026-03-01T00:00:00+00:00';
    private const PERIOD_TO = '2026-03-12T00:00:00+00:00';

    private EntityManagerInterface $em;
    private AiAnalysisResultRepository $resultRepo;
    private SensorAnalysisStateRepository $stateRepo;
    private SensorDataPointRepository $dataPointRepo;

    protected function setUp(): void
    {
        // createClient() must be called first — it boots the kernel
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->resultRepo = $container->get(AiAnalysisResultRepository::class);
        $this->stateRepo = $container->get(SensorAnalysisStateRepository::class);
        $this->dataPointRepo = $container->get(SensorDataPointRepository::class);
    }

    public function testPostValidPayloadReturnsOkAndPersistsData(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/analysis-results',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            $this->buildAiResultJson(),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $responseData['status']);

        // Assert AiAnalysisResult was persisted
        $this->em->clear();
        $results = $this->resultRepo->findBy(['sensor_identifier' => self::SENSOR_IDENTIFIER]);
        $this->assertCount(1, $results);
        $this->assertSame(ResultStatus::OK, $results[0]->getStatus());
        $this->assertSame('Normal temperature readings', $results[0]->getSummary());

        // Assert SensorAnalysisState was updated
        $state = $this->stateRepo->findBySensorIdentifier(self::SENSOR_IDENTIFIER);
        $this->assertNotNull($state->getLastAnalysisAt());
        $this->assertSame(1, $state->getUnanalysedPointsCount());
        $expectedDue = new \DateTimeImmutable(self::PERIOD_TO);
        $expectedDue = $expectedDue->modify('+3600 seconds');
        $this->assertEquals($expectedDue, $state->getNextAnalysesDueAt());

        // Assert SensorDataPoints within the period were marked as analysed
        $dataPoints = $this->dataPointRepo->findBy(['sensor_identifier' => self::SENSOR_IDENTIFIER]);
        foreach ($dataPoints as $point) {
            $measuredAt = $point->getMeasuredAt();
            $isInPeriod = $measuredAt >= new \DateTimeImmutable(self::PERIOD_FROM)
                && $measuredAt <= new \DateTimeImmutable(self::PERIOD_TO);

            if ($isInPeriod) {
                $this->assertNotNull($point->getAiAnalysedAt(), 'DataPoint within period should be marked as analysed');
            } else {
                $this->assertNull($point->getAiAnalysedAt(), 'DataPoint outside period should not be marked');
            }
        }
    }

    // public function testPostWithEmptyBodyReturns500AndPersistsNothing(): void
    // {
    //     $client = static::getClient();
    //     $client->request(
    //         'POST',
    //         '/api/v1/analysis-results',
    //         [],
    //         [],
    //         [
    //             'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
    //             'CONTENT_TYPE' => 'application/json',
    //         ],
    //         '',
    //     );

    //     $this->assertSame(500, $client->getResponse()->getStatusCode());

    //     $this->em->clear();
    //     $results = $this->resultRepo->findAll();
    //     $this->assertCount(0, $results);
    // }

    // public function testPostWithInvalidJsonReturns500AndPersistsNothing(): void
    // {
    //     $client = static::getClient();
    //     $client->request(
    //         'POST',
    //         '/api/v1/analysis-results',
    //         [],
    //         [],
    //         [
    //             'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
    //             'CONTENT_TYPE' => 'application/json',
    //         ],
    //         'this is not json',
    //     );

    //     $this->assertSame(500, $client->getResponse()->getStatusCode());

    //     $this->em->clear();
    //     $results = $this->resultRepo->findAll();
    //     $this->assertCount(0, $results);
    // }

    private function persistFixtures(): void
    {
        $sensor = new SensorSource(
            name: 'AI Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: self::SENSOR_IDENTIFIER,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            analysis_interval_seconds: 3600,
        );
        $this->em->persist($sensor);

        $state = new SensorAnalysisState();
        $state->setSensorIdentifier(self::SENSOR_IDENTIFIER);
        $state->setUnanalysedPointsCount(3);
        $state->setNextAnalysesDueAt(new \DateTimeImmutable('+3600 seconds'));
        $this->em->persist($state);

        // Two data points within the analysis period
        $pointInPeriodA = $this->makeDataPoint(new \DateTimeImmutable('2026-03-05T10:00:00+00:00'));
        $pointInPeriodB = $this->makeDataPoint(new \DateTimeImmutable('2026-03-10T08:00:00+00:00'));
        $this->em->persist($pointInPeriodA);
        $this->em->persist($pointInPeriodB);

        // One data point outside the analysis period — should not be marked
        $pointOutsidePeriod = $this->makeDataPoint(new \DateTimeImmutable('2026-02-28T12:00:00+00:00'));
        $this->em->persist($pointOutsidePeriod);

        $this->em->flush();
        $this->em->clear();
    }

    private function makeDataPoint(\DateTimeImmutable $measuredAt): SensorDataPoint
    {
        $point = new SensorDataPoint(
            sensor_identifier: self::SENSOR_IDENTIFIER,
            measured_at: $measuredAt,
            sensor_type: SensorType::Temperature,
            value: 21.5,
            unit: SensorUnit::Celsius,
            ref_uuid: Uuid::v7(),
        );
        // Simulate delayed ingestion: persistence happens after the measurement
        // period, but the point still belongs to the analysis by measured_at.
        $point->setCreatedAt(new \DateTimeImmutable('2026-03-20T00:00:00+00:00'));
        return $point;
    }

    private function buildAiResultJson(): string
    {
        return json_encode([
            'sensor_identifier'    => self::SENSOR_IDENTIFIER,
            'sensor_type'          => 'Temperature',
            'analysis_period_from' => self::PERIOD_FROM,
            'analysis_period_to'   => self::PERIOD_TO,
            'status'               => 'ok',
            'summary'              => 'Normal temperature readings',
            'findings'             => 'Stable readings throughout the period',
            'anomalies'            => 'None detected',
            'model_used'           => 'llama3.2:3b',
            'confidence'           => 0.95,
            'created_at'           => '2026-03-12T10:00:00+00:00',
        ]);
    }
}
