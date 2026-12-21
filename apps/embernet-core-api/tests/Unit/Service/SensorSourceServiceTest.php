<?php

namespace EmberNet\Core\Tests\Unit\Service;

use DateTimeImmutable;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Exception\SensorNotFoundException;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorSourceService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

class SensorSourceServiceTest extends TestCase
{
    private SensorSourceRepository&MockObject $repository;
    private LoggerInterface $logger;
    private SensorSourceService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(SensorSourceRepository::class);
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->service = new SensorSourceService($this->repository, $this->logger);
    }

    // --- add() ---

    public function testAddWithValidDataReturnsSensorSource(): void
    {
        $this->repository->expects($this->once())->method('save');

        $result = $this->service->add(
            name: 'Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
        );

        $this->assertInstanceOf(SensorSource::class, $result);
        $this->assertSame('Test Sensor', $result->getName());
        $this->assertSame('test-sensor', $result->getIdentifier());
        $this->assertTrue($result->isEnabled());
        $this->assertSame(SensorType::Temperature, $result->getSensorType());
        $this->assertSame(60, $result->getIntervalSeconds());
    }

    public function testAddWithConfirmUrlSetsConfirmUrl(): void
    {
        $this->repository->expects($this->once())->method('save');

        $result = $this->service->add(
            name: 'Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
            confirm_url: 'https://example.com/confirm',
        );

        $this->assertSame('https://example.com/confirm', $result->getConfirmUrl());
    }

    public function testAddWithInvalidIntervalReturnsNull(): void
    {
        $this->repository->expects($this->never())->method('save');

        $result = $this->service->add(
            name: 'Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 5,
        );

        $this->assertNull($result);
    }

    public function testAddWithInvalidIdentifierReturnsNull(): void
    {
        $this->repository->expects($this->never())->method('save');

        $result = $this->service->add(
            name: 'Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'AB',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
        );

        $this->assertNull($result);
    }

    // --- update() ---

    public function testUpdateWithValidDataReturnsSensorSource(): void
    {
        $uuid = Uuid::v7();
        $existingSensor = $this->makeSensor();

        $this->repository->method('findByUuid')->willReturn($existingSensor);
        $this->repository->expects($this->once())->method('save');

        $result = $this->service->update(
            uuid: $uuid,
            name: 'Updated Name',
            sensor_type: SensorType::Temperature,
            identifier: 'updated-sensor',
            enabled: false,
            endpoint_url: 'https://new.example.com/data',
            auth_token: 'newtoken',
            interval_seconds: 120,
            confirm_url: 'https://new.example.com/confirm',
            analysis_interval_seconds: 3600,
        );

        $this->assertInstanceOf(SensorSource::class, $result);
        $this->assertSame('Updated Name', $result->getName());
        $this->assertSame('updated-sensor', $result->getIdentifier());
        $this->assertFalse($result->isEnabled());
        $this->assertSame(120, $result->getIntervalSeconds());
        $this->assertSame('https://new.example.com/confirm', $result->getConfirmUrl());
        $this->assertSame(3600, $result->getAnalysisIntervalSeconds());
    }

    public function testUpdateWithMissingSensorThrowsSensorNotFoundException(): void
    {
        $uuid = Uuid::v7();
        $this->repository->expects($this->once())->method('findByUuid')->willReturn(null);

        $this->expectException(SensorNotFoundException::class);

        $this->service->update(
            uuid: $uuid,
            name: 'Test',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token',
            interval_seconds: 60,
            confirm_url: null,
        );
    }

    public function testUpdateWithInvalidIntervalReturnsNull(): void
    {
        $uuid = Uuid::v7();
        $this->repository->expects($this->never())->method('save');

        $result = $this->service->update(
            uuid: $uuid,
            name: 'Test',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token',
            interval_seconds: 5,
            confirm_url: null,
        );

        $this->assertNull($result);
    }

    public function testUpdateWithInvalidIdentifierReturnsNull(): void
    {
        $uuid = Uuid::v7();
        $this->repository->expects($this->never())->method('save');

        $result = $this->service->update(
            uuid: $uuid,
            name: 'Test',
            sensor_type: SensorType::Temperature,
            identifier: 'AB',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token',
            interval_seconds: 60,
            confirm_url: null,
        );

        $this->assertNull($result);
    }

    // --- delete() ---

    public function testDeleteExistingSensorRemovesIt(): void
    {
        $uuid = Uuid::v7();
        $sensor = $this->makeSensor();

        $this->repository->method('findByUuid')->willReturn($sensor);
        $this->repository->expects($this->once())->method('remove')->with($sensor);

        $this->service->delete($uuid);
    }

    public function testDeleteWithMissingSensorThrowsSensorNotFoundException(): void
    {
        $uuid = Uuid::v7();
        $this->repository->expects($this->once())->method('findByUuid')->willReturn(null);

        $this->expectException(SensorNotFoundException::class);
        $this->service->delete($uuid);
    }

    // --- setNextRunAt() ---

    public function testSetNextRunAtUpdatesSensorInRepository(): void
    {
        $uuid = Uuid::v7();
        $sensor = $this->makeSensor();
        $newDateTime = new DateTimeImmutable('+1 hour');

        $this->repository->method('findByUuid')->willReturn($sensor);
        $this->repository->expects($this->once())->method('save');

        $this->service->setNextRunAt($uuid, $newDateTime);

        $this->assertSame($newDateTime, $sensor->getNextRunAt());
    }

    public function testSetNextRunAtWithMissingSensorReturnsGracefully(): void
    {
        $uuid = Uuid::v7();
        $this->repository->method('findByUuid')->willReturn(null);
        $this->repository->expects($this->never())->method('save');

        $this->service->setNextRunAt($uuid, new DateTimeImmutable());
        $this->addToAssertionCount(1);
    }

    private function makeSensor(): SensorSource
    {
        return new SensorSource(
            name: 'Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: 'test-sensor',
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
        );
    }
}
