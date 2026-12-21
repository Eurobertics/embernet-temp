<?php

namespace EmberNet\Core\Tests\Flow;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Message\SensorCheckMessage;
use EmberNet\Core\Message\SensorFetchDataMessage;
use EmberNet\Core\MessageHandler\SensorCheckMessageHandler;
use EmberNet\Core\MessageHandler\SensorFetchDataHandler;
use EmberNet\Core\Repository\RawSensorDataRepository;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorDataPersistenceService;
use EmberNet\Core\Service\SensorSourceService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Flow tests verify the complete data pipeline without external API calls.
 *
 * The flow is:
 * SensorCheckMessage → SensorCheckMessageHandler
 *   → schedules next_run_at, dispatches SensorFetchDataMessage
 * SensorFetchDataMessage → SensorFetchDataHandler
 *   → GETs sensor data (mocked), saves RawSensorData, POSTs confirmation (mocked)
 */
class SensorDataFlowTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SensorSourceRepository $sensorRepo;
    private RawSensorDataRepository $rawDataRepo;
    private SensorAnalysisStateRepository $stateRepo;
    private SensorDataPersistenceService $persistenceService;
    private SensorSourceService $sensorService;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->sensorRepo = $container->get(SensorSourceRepository::class);
        $this->rawDataRepo = $container->get(RawSensorDataRepository::class);
        $this->stateRepo = $container->get(SensorAnalysisStateRepository::class);
        $this->persistenceService = $container->get(SensorDataPersistenceService::class);
        $this->sensorService = $container->get(SensorSourceService::class);
        $this->logger = $container->get(LoggerInterface::class);
    }

    public function testCompleteDataFlowFromCheckToRawDataStorage(): void
    {
        // Arrange: sensor that is due to run
        $sensor = $this->persistSensor('flow-sensor-complete', next_run_at: null);
        $sensorUuid = $sensor->getIdAsString();
        $beforeCheck = new DateTimeImmutable();

        $sensorData = [
            ['id' => 101, 'tempsensor' => 22.5, 'created_at' => '2026-03-10T10:00:00+00:00'],
            ['id' => 102, 'tempsensor' => 23.1, 'created_at' => '2026-03-10T11:00:00+00:00'],
        ];

        $httpClient = new MockHttpClient([
            new MockResponse(
                json_encode(['status' => 'ok', 'data' => $sensorData]),
                ['response_headers' => ['content-type: application/json']],
            ),
            new MockResponse(
                json_encode(['status' => 'ok', 'transmittedRows' => 2]),
                ['response_headers' => ['content-type: application/json']],
            ),
        ]);

        // Chain the handlers manually to simulate the full async flow
        $dispatchedFetchMessages = [];
        $mockBus = $this->createCapturingBus($dispatchedFetchMessages);

        $checkHandler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $mockBus,
            $this->logger,
        );

        // Act: trigger the check
        $checkHandler(new SensorCheckMessage());

        // Assert: next_run_at was scheduled
        $this->em->clear();
        $updatedSensor = $this->sensorRepo->findByUuid($sensor->getId());
        $this->assertNotNull($updatedSensor->getNextRunAt());
        $this->assertGreaterThan($beforeCheck, $updatedSensor->getNextRunAt());

        // Assert: one fetch message was dispatched
        $this->assertCount(1, $dispatchedFetchMessages);
        $this->assertInstanceOf(SensorFetchDataMessage::class, $dispatchedFetchMessages[0]);
        $this->assertSame($sensorUuid, $dispatchedFetchMessages[0]->getUuid());

        // Act: process the fetch message
        $fetchHandler = new SensorFetchDataHandler(
            $this->sensorRepo,
            $this->stateRepo,
            $this->persistenceService,
            $httpClient,
            $this->logger,
        );
        $fetchHandler($dispatchedFetchMessages[0]);

        // Assert: raw sensor data was stored for both entries
        $this->em->clear();
        $allRawData = $this->rawDataRepo->findAll();
        $stored = array_filter(
            $allRawData,
            fn($d) => $d->getSensorIdentifier() === 'flow-sensor-complete'
        );

        $this->assertCount(2, $stored);

        foreach ($stored as $rawData) {
            $this->assertSame(SensorType::Temperature, $rawData->getSensorType());
            $this->assertTrue($rawData->getIsProcessed());
            $this->assertNotNull($rawData->getCreatedAt());
        }

        // Verify the actual raw JSON content was stored correctly
        $storedEntries = array_map(fn($d) => json_decode($d->getData(), true), $stored);
        $storedIds = array_column($storedEntries, 'id');
        sort($storedIds);
        $this->assertSame([101, 102], $storedIds);

        $temperatures = array_column($storedEntries, 'tempsensor');
        sort($temperatures);
        $this->assertSame([22.5, 23.1], $temperatures);
    }

    public function testFlowWithMultipleDueSensors(): void
    {
        // Arrange: two sensors both due to run
        $sensorAlpha = $this->persistSensor('flow-multi-alpha', next_run_at: new DateTimeImmutable('-2 minutes'));
        $sensorBeta = $this->persistSensor('flow-multi-beta', next_run_at: new DateTimeImmutable('-1 minute'));

        // Provide two sets of responses (one fetch + one confirm per sensor)
        $httpResponses = [
            new MockResponse(
                json_encode(['status' => 'ok', 'data' => [['id' => 1, 'tempsensor' => 18.0, 'created_at' => '2026-03-10T10:00:00+00:00']]]),
                ['response_headers' => ['content-type: application/json']],
            ),
            new MockResponse(
                json_encode(['status' => 'ok', 'transmittedRows' => 1]),
                ['response_headers' => ['content-type: application/json']],
            ),
            new MockResponse(
                json_encode(['status' => 'ok', 'data' => [['id' => 2, 'tempsensor' => 19.0, 'created_at' => '2026-03-10T11:00:00+00:00']]]),
                ['response_headers' => ['content-type: application/json']],
            ),
            new MockResponse(
                json_encode(['status' => 'ok', 'transmittedRows' => 1]),
                ['response_headers' => ['content-type: application/json']],
            ),
        ];
        $httpClient = new MockHttpClient($httpResponses);

        $dispatchedFetchMessages = [];
        $mockBus = $this->createCapturingBus($dispatchedFetchMessages);

        $checkHandler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $mockBus,
            $this->logger,
        );
        $checkHandler(new SensorCheckMessage());

        // Both sensors should have triggered fetch messages
        $this->assertCount(2, $dispatchedFetchMessages);

        $fetchHandler = new SensorFetchDataHandler(
            $this->sensorRepo,
            $this->stateRepo,
            $this->persistenceService,
            $httpClient,
            $this->logger,
        );

        foreach ($dispatchedFetchMessages as $fetchMessage) {
            $fetchHandler($fetchMessage);
        }

        $this->em->clear();
        $allRawData = $this->rawDataRepo->findAll();
        $storedIdentifiers = array_map(fn($d) => $d->getSensorIdentifier(), $allRawData);

        $countAlpha = count(array_filter($storedIdentifiers, fn($id) => $id === 'flow-multi-alpha'));
        $countBeta  = count(array_filter($storedIdentifiers, fn($id) => $id === 'flow-multi-beta'));
        $this->assertSame(1, $countAlpha);
        $this->assertSame(1, $countBeta);
    }

    public function testFlowExcludesDisabledSensors(): void
    {
        $disabledSensor = $this->persistSensor(
            'flow-sensor-disabled',
            next_run_at: null,
            enabled: false,
        );

        $dispatchedFetchMessages = [];
        $mockBus = $this->createCapturingBus($dispatchedFetchMessages);

        $checkHandler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $mockBus,
            $this->logger,
        );
        $checkHandler(new SensorCheckMessage());

        $dispatchedUuids = array_map(fn($m) => $m->getUuid(), $dispatchedFetchMessages);
        $this->assertNotContains($disabledSensor->getIdAsString(), $dispatchedUuids);
    }

    private function persistSensor(
        string $identifier,
        ?DateTimeImmutable $next_run_at,
        bool $enabled = true,
    ): SensorSource {
        $sensor = new SensorSource(
            name: 'Flow Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: $enabled,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            confirm_url: 'https://sensor.example.com/confirm',
        );
        $sensor->setNextRunAt($next_run_at);
        $this->em->persist($sensor);

        $state = new SensorAnalysisState();
        $state->setSensorIdentifier($identifier);
        $state->setUnanalysedPointsCount(0);
        $state->setNextAnalysesDueAt(new DateTimeImmutable('+3600 seconds'));
        $this->em->persist($state);

        $this->em->flush();
        $this->em->clear();

        return $this->sensorRepo->findByUuid($sensor->getId());
    }

    /** @param SensorFetchDataMessage[] $captured */
    private function createCapturingBus(array &$captured): MessageBusInterface
    {
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')
            ->willReturnCallback(function ($message) use (&$captured) {
                $envelope = $message instanceof Envelope ? $message : new Envelope($message);
                $inner = $envelope->getMessage();
                if ($inner instanceof SensorFetchDataMessage) {
                    $captured[] = $inner;
                }
                return $envelope;
            });
        return $bus;
    }
}
