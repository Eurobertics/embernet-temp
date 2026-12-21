<?php

namespace EmberNet\Core\Tests\Integration\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Exception\InconsistendConfirmationException;
use EmberNet\Core\Exception\RawDataParserException;
use EmberNet\Core\Message\SensorFetchDataMessage;
use EmberNet\Core\MessageHandler\SensorFetchDataHandler;
use EmberNet\Core\Repository\RawSensorDataRepository;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorDataPersistenceService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class SensorFetchDataHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SensorSourceRepository $sensorRepo;
    private RawSensorDataRepository $rawDataRepo;
    private SensorAnalysisStateRepository $stateRepo;
    private SensorDataPersistenceService $persistenceService;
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
        $this->logger = $container->get(LoggerInterface::class);
    }

    public function testHandlerSavesRawDataFromSensorResponse(): void
    {
        $sensor = $this->persistSensor('fetch-sensor-save');
        $uuid = $sensor->getIdAsString();

        $fetchResponse = new MockResponse(
            json_encode(['status' => 'ok', 'data' => [
                ['id' => 1, 'tempsensor' => 22.5, 'created_at' => '2026-03-10T10:00:00+00:00'],
                ['id' => 2, 'tempsensor' => 21.0, 'created_at' => '2026-03-10T11:00:00+00:00'],
            ]]),
            ['response_headers' => ['content-type: application/json']],
        );
        $confirmResponse = new MockResponse(
            json_encode(['status' => 'ok', 'transmittedRows' => 2]),
            ['response_headers' => ['content-type: application/json']],
        );

        $httpClient = new MockHttpClient([$fetchResponse, $confirmResponse]);
        $handler = new SensorFetchDataHandler($this->sensorRepo, $this->stateRepo, $this->persistenceService, $httpClient, $this->logger);

        $handler(new SensorFetchDataMessage($uuid));

        $this->em->clear();
        $savedData = $this->rawDataRepo->findAll();
        $sensorIdentifiers = array_map(fn($d) => $d->getSensorIdentifier(), $savedData);
        $this->assertContains('fetch-sensor-save', $sensorIdentifiers);

        $count = count(array_filter($sensorIdentifiers, fn($id) => $id === 'fetch-sensor-save'));
        $this->assertSame(2, $count);
    }

    public function testHandlerSendsConfirmationWithCorrectRowCount(): void
    {
        $sensor = $this->persistSensor('fetch-sensor-confirm');
        $uuid = $sensor->getIdAsString();

        $capturedConfirmBody = null;
        $httpClient = new MockHttpClient(function (string $method, string $url, array $options) use (&$capturedConfirmBody) {
            if ($method === 'GET') {
                return new MockResponse(
                    json_encode(['status' => 'ok', 'data' => [
                        ['id' => 10, 'tempsensor' => 20.0, 'created_at' => '2026-03-10T10:00:00+00:00'],
                    ]]),
                    ['response_headers' => ['content-type: application/json']],
                );
            }
            $capturedConfirmBody = json_decode($options['body'], true);
            return new MockResponse(
                json_encode(['status' => 'ok', 'transmittedRows' => 1]),
                ['response_headers' => ['content-type: application/json']],
            );
        });

        $handler = new SensorFetchDataHandler($this->sensorRepo, $this->stateRepo, $this->persistenceService, $httpClient, $this->logger);
        $handler(new SensorFetchDataMessage($uuid));

        $this->assertSame(['type' => 'localTemp', 'ids' => [10]], $capturedConfirmBody);
    }

    public function testHandlerThrowsRawDataParserExceptionOnBadFetchResponse(): void
    {
        $sensor = $this->persistSensor('fetch-sensor-bad-response');
        $uuid = $sensor->getIdAsString();

        $httpClient = new MockHttpClient([
            new MockResponse(
                json_encode(['status' => 'error']),
                ['response_headers' => ['content-type: application/json']],
            ),
        ]);

        $handler = new SensorFetchDataHandler($this->sensorRepo, $this->stateRepo, $this->persistenceService, $httpClient, $this->logger);

        $this->expectException(RawDataParserException::class);
        $handler(new SensorFetchDataMessage($uuid));
    }

    public function testHandlerThrowsInconsistendConfirmationExceptionOnRowMismatch(): void
    {
        $sensor = $this->persistSensor('fetch-sensor-mismatch');
        $uuid = $sensor->getIdAsString();

        $httpClient = new MockHttpClient([
            new MockResponse(
                json_encode(['status' => 'ok', 'data' => [
                    ['id' => 1, 'tempsensor' => 22.5, 'created_at' => '2026-03-10T10:00:00+00:00'],
                ]]),
                ['response_headers' => ['content-type: application/json']],
            ),
            new MockResponse(
                json_encode(['status' => 'ok', 'transmittedRows' => 99]),
                ['response_headers' => ['content-type: application/json']],
            ),
        ]);

        $handler = new SensorFetchDataHandler($this->sensorRepo, $this->stateRepo, $this->persistenceService, $httpClient, $this->logger);

        $this->expectException(InconsistendConfirmationException::class);
        $handler(new SensorFetchDataMessage($uuid));
    }

    public function testHandlerSkipsConfirmationWhenNoDataReturned(): void
    {
        $sensor = $this->persistSensor('fetch-sensor-empty');
        $uuid = $sensor->getIdAsString();

        $fetchCalled = false;
        $confirmCalled = false;

        $httpClient = new MockHttpClient(function (string $method) use (&$fetchCalled, &$confirmCalled) {
            if ($method === 'GET') {
                $fetchCalled = true;
                return new MockResponse(
                    json_encode(['status' => 'ok', 'data' => []]),
                    ['response_headers' => ['content-type: application/json']],
                );
            }
            $confirmCalled = true;
            return new MockResponse('{}', ['response_headers' => ['content-type: application/json']]);
        });

        $handler = new SensorFetchDataHandler($this->sensorRepo, $this->stateRepo, $this->persistenceService, $httpClient, $this->logger);
        $handler(new SensorFetchDataMessage($uuid));

        $this->assertTrue($fetchCalled);
        $this->assertFalse($confirmCalled);
    }

    private function persistSensor(string $identifier): SensorSource
    {
        $sensor = new SensorSource(
            name: 'Fetch Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            confirm_url: 'https://sensor.example.com/confirm',
        );
        $this->em->persist($sensor);

        $state = new SensorAnalysisState();
        $state->setSensorIdentifier($identifier);
        $state->setUnanalysedPointsCount(0);
        $state->setNextAnalysesDueAt(new \DateTimeImmutable('+3600 seconds'));
        $this->em->persist($state);

        $this->em->flush();
        $this->em->clear();

        return $this->sensorRepo->findByUuid($sensor->getId());
    }
}
