<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Repository\SensorSourceRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

class SensorSourceRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SensorSourceRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(SensorSourceRepository::class);
    }

    public function testFindAllReturnsPersistedSensors(): void
    {
        $sensor = $this->makeSensor('sensor-a', 'Sensor A');
        $this->em->persist($sensor);
        $this->em->flush();

        $results = $this->repository->findAll();

        $identifiers = array_map(fn(SensorSource $s) => $s->getIdentifier(), $results);
        $this->assertContains('sensor-a', $identifiers);
    }

    public function testFindByUuidReturnsCorrectSensor(): void
    {
        $sensor = $this->makeSensor('sensor-uuid-test', 'UUID Test');
        $this->em->persist($sensor);
        $this->em->flush();

        $uuid = $sensor->getId();
        $this->em->clear();

        $found = $this->repository->findByUuid($uuid);

        $this->assertNotNull($found);
        $this->assertSame('sensor-uuid-test', $found->getIdentifier());
    }

    public function testFindByUuidReturnsNullForUnknownUuid(): void
    {
        $result = $this->repository->findByUuid(Uuid::v7());
        $this->assertNull($result);
    }

    public function testFindDueToReturnsEnabledSensorWithNullNextRunAt(): void
    {
        $sensor = $this->makeSensor('sensor-null-next', 'Null NextRunAt');
        $sensor->setNextRunAt(null);
        $this->em->persist($sensor);
        $this->em->flush();

        $due = $this->repository->findDueTo();

        $identifiers = array_map(fn(SensorSource $s) => $s->getIdentifier(), $due);
        $this->assertContains('sensor-null-next', $identifiers);
    }

    public function testFindDueToReturnsEnabledSensorWithPastNextRunAt(): void
    {
        $sensor = $this->makeSensor('sensor-past-next', 'Past NextRunAt');
        $sensor->setNextRunAt(new DateTimeImmutable('-1 minute'));
        $this->em->persist($sensor);
        $this->em->flush();

        $due = $this->repository->findDueTo();

        $identifiers = array_map(fn(SensorSource $s) => $s->getIdentifier(), $due);
        $this->assertContains('sensor-past-next', $identifiers);
    }

    public function testFindDueToExcludesDisabledSensor(): void
    {
        $sensor = $this->makeSensor('sensor-disabled', 'Disabled');
        $sensor->setEnabled(false);
        $sensor->setNextRunAt(new DateTimeImmutable('-1 minute'));
        $this->em->persist($sensor);
        $this->em->flush();

        $due = $this->repository->findDueTo();

        $identifiers = array_map(fn(SensorSource $s) => $s->getIdentifier(), $due);
        $this->assertNotContains('sensor-disabled', $identifiers);
    }

    public function testFindDueToExcludesSensorWithFutureNextRunAt(): void
    {
        $sensor = $this->makeSensor('sensor-future-next', 'Future NextRunAt');
        $sensor->setNextRunAt(new DateTimeImmutable('+1 hour'));
        $this->em->persist($sensor);
        $this->em->flush();

        $due = $this->repository->findDueTo();

        $identifiers = array_map(fn(SensorSource $s) => $s->getIdentifier(), $due);
        $this->assertNotContains('sensor-future-next', $identifiers);
    }

    public function testSavePersistsSensorSource(): void
    {
        $sensor = $this->makeSensor('sensor-save-test', 'Save Test');
        $this->repository->save($sensor);

        $this->em->clear();
        $found = $this->repository->findByUuid($sensor->getId());

        $this->assertNotNull($found);
        $this->assertSame('sensor-save-test', $found->getIdentifier());
    }

    public function testSavePersistsSensorSourceWithLocation(): void
    {
        $sensor = new SensorSource(
            name: 'Location Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'sensor-location-test',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
            location: 'Server Room 1',
        );
        $this->repository->save($sensor);

        $this->em->clear();
        $found = $this->repository->findByUuid($sensor->getId());

        $this->assertNotNull($found);
        $this->assertSame('Server Room 1', $found->getLocation());
    }

    public function testSavePersistsSensorSourceWithNullLocation(): void
    {
        $sensor = $this->makeSensor('sensor-no-location', 'No Location');
        $this->repository->save($sensor);

        $this->em->clear();
        $found = $this->repository->findByUuid($sensor->getId());

        $this->assertNotNull($found);
        $this->assertNull($found->getLocation());
    }

    public function testRemoveDeletesSensorSource(): void
    {
        $sensor = $this->makeSensor('sensor-remove-test', 'Remove Test');
        $this->em->persist($sensor);
        $this->em->flush();

        $uuid = $sensor->getId();
        $this->repository->remove($sensor);
        $this->em->clear();

        $found = $this->repository->findByUuid($uuid);
        $this->assertNull($found);
    }

    private function makeSensor(string $identifier, string $name): SensorSource
    {
        return new SensorSource(
            name: $name,
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
            confirm_url: 'https://example.com/confirm',
        );
    }
}
