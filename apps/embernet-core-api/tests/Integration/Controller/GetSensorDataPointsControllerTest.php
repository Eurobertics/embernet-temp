<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Enum\SensorUnit;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class GetSensorDataPointsControllerTest extends WebTestCase
{
    private const SENSOR_IDENTIFIER = 'datapoints-test-sensor';
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
    }

    public function testGetDataPointsReturnsOnlyUnanalysedPointsForSensor(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/sensor-datapoints?sensor_identifier=' . self::SENSOR_IDENTIFIER,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $responseData['status']);

        // Only unanalysed points should be returned
        $this->assertCount(2, $responseData['data']);
        foreach ($responseData['data'] as $point) {
            $this->assertNull($point['ai_analysed_at']);
            $this->assertSame(self::SENSOR_IDENTIFIER, $point['sensor_identifier']);
        }
    }

    public function testGetDataPointsRespectsLimit(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/sensor-datapoints?sensor_identifier=' . self::SENSOR_IDENTIFIER . '&limit=1',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $responseData['data']);
    }

    public function testGetDataPointsWithoutSensorIdentifierReturns500(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/sensor-datapoints',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(500, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $responseData['status']);
    }

    public function testGetDataPointsDateTimeFieldsAreFormattedCorrectly(): void
    {
        $this->persistFixtures();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/sensor-datapoints?sensor_identifier=' . self::SENSOR_IDENTIFIER,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $point = $responseData['data'][0];

        $atomPattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/';
        $this->assertMatchesRegularExpression($atomPattern, $point['created_at']);
        $this->assertMatchesRegularExpression($atomPattern, $point['measured_at']);
    }

    public function testGetDataPointsDoesNotReturnPointsFromOtherSensors(): void
    {
        $this->persistFixtures();
        $this->persistSinglePoint('other-sensor');

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/sensor-datapoints?sensor_identifier=' . self::SENSOR_IDENTIFIER,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $responseData = json_decode($client->getResponse()->getContent(), true);
        foreach ($responseData['data'] as $point) {
            $this->assertSame(self::SENSOR_IDENTIFIER, $point['sensor_identifier']);
        }
    }

    private function persistFixtures(): void
    {
        $sensor = new SensorSource(
            name: 'DataPoints Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: self::SENSOR_IDENTIFIER,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            analysis_interval_seconds: 3600,
        );
        $this->em->persist($sensor);

        // Two unanalysed points
        $this->em->persist($this->makeDataPoint(self::SENSOR_IDENTIFIER, analysed: false));
        $this->em->persist($this->makeDataPoint(self::SENSOR_IDENTIFIER, analysed: false));

        // One already analysed point — should not be returned
        $this->em->persist($this->makeDataPoint(self::SENSOR_IDENTIFIER, analysed: true));

        $this->em->flush();
        $this->em->clear();
    }

    private function persistSinglePoint(string $identifier): void
    {
        $sensor = new SensorSource(
            name: 'Other Sensor',
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
        );
        $this->em->persist($sensor);
        $this->em->persist($this->makeDataPoint($identifier, analysed: false));
        $this->em->flush();
        $this->em->clear();
    }

    private function makeDataPoint(string $identifier, bool $analysed): SensorDataPoint
    {
        $point = new SensorDataPoint(
            sensor_identifier: $identifier,
            measured_at: new \DateTimeImmutable(),
            sensor_type: SensorType::Temperature,
            value: 21.5,
            unit: SensorUnit::Celsius,
            ref_uuid: Uuid::v7(),
        );
        if ($analysed) {
            $point->setAiAnalysedAt(new \DateTimeImmutable());
        }
        return $point;
    }
}
