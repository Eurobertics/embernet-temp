<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Repository\RawSensorDataRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class RawSensorDataRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private RawSensorDataRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(RawSensorDataRepository::class);
    }

    public function testSavePersistsRawSensorData(): void
    {
        $data = new RawSensorData(
            sensor_identifier: 'test-sensor',
            data: json_encode(['temperature' => 22.5]),
            sensor_type: SensorType::Temperature,
        );

        $this->repository->save($data);

        $this->em->clear();

        $results = $this->repository->findAll();
        $identifiers = array_map(fn(RawSensorData $d) => $d->getSensorIdentifier(), $results);
        $this->assertContains('test-sensor', $identifiers);
    }

    public function testFindAllReturnsDataOrderedByCreatedAt(): void
    {
        $first = new RawSensorData('sensor-order-a', json_encode(['t' => 1]), SensorType::Temperature);
        $this->repository->save($first);

        // small delay to ensure different created_at
        usleep(1000);

        $second = new RawSensorData('sensor-order-b', json_encode(['t' => 2]), SensorType::Temperature);
        $this->repository->save($second);

        $this->em->clear();

        $results = $this->repository->findAll();
        $identifiers = array_map(fn(RawSensorData $d) => $d->getSensorIdentifier(), $results);

        $indexA = array_search('sensor-order-a', $identifiers);
        $indexB = array_search('sensor-order-b', $identifiers);

        $this->assertNotFalse($indexA);
        $this->assertNotFalse($indexB);
        $this->assertLessThan($indexB, $indexA);
    }

    public function testFindAllRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $data = new RawSensorData("sensor-limit-$i", json_encode(['i' => $i]), SensorType::Temperature);
            $this->em->persist($data);
        }
        $this->em->flush();
        $this->em->clear();

        $results = $this->repository->findAll(3);
        $this->assertSame(3, count($results));
    }
}
