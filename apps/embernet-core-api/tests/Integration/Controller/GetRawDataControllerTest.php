<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Enum\SensorType;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetRawDataControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testGetReturnsOnlyDataForRequestedSensor(): void
    {
        $this->em->persist(new RawSensorData('rawdata-sensor-a', '{"temp":21.5}', SensorType::Temperature));
        $this->em->persist(new RawSensorData('rawdata-sensor-b', '{"temp":19.0}', SensorType::Temperature));
        $this->em->flush();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/getrawdata?sensor_identifier=rawdata-sensor-a',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(1, $data['data']);
        $this->assertSame('rawdata-sensor-a', $data['data'][0]['sensor_identifier']);
    }

    public function testGetWithNoDataForSensorReturnsEmptyArray(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/getrawdata?sensor_identifier=rawdata-unknown-sensor',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(0, $data['data']);
    }

    public function testGetWithoutSensorIdentifierReturns500(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/getrawdata',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(500, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request('GET', '/api/v1/getrawdata?sensor_identifier=rawdata-sensor-a');

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
