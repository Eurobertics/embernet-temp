<?php

namespace EmberNet\Core\Service;

use DateTimeImmutable;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Exception\PersistensException;
use EmberNet\Core\Exception\SensorNotFoundException;
use EmberNet\Core\Exception\ValidatorException;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\Validation\SensorSourceValidator;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

class SensorSourceService {
    public function __construct(
        private SensorSourceRepository $repository,
        private LoggerInterface $logger)
    {
    }

    public function add(
        string $name,
        SensorType $sensor_type,
        string $identifier,
        bool $enabled,
        string $endpoint_url,
        string $auth_token,
        int $interval_seconds,
        ?string $confirm_url = null,
        ?int $analysis_interval_seconds = null,
        ?string $location = null
    ): ?SensorSource
    {
        try {
            SensorSourceValidator::assertIntervalSeconds($interval_seconds);
            SensorSourceValidator::assertIdentifier($identifier);
            if ($analysis_interval_seconds !== null) {
                SensorSourceValidator::assertIntervalSeconds($analysis_interval_seconds);
            }

            $Sensor = new SensorSource(
                name: $name,
                sensor_type: $sensor_type,
                identifier: $identifier,
                enabled: $enabled,
                endpoint_url: $endpoint_url,
                auth_token: $auth_token,
                interval_seconds: $interval_seconds,
                confirm_url: $confirm_url,
                analysis_interval_seconds: $analysis_interval_seconds,
                location: $location
            );

            $this->repository->save($Sensor);
            return $Sensor;
        } catch (ValidatorException $e) {
            $this->logger->error("Error: ".$e->getMessage());
            return null;
        }
    }

    public function update(
        Uuid $uuid,
        string $name,
        SensorType $sensor_type,
        string $identifier,
        bool $enabled,
        string $endpoint_url,
        string $auth_token,
        int $interval_seconds,
        ?string $confirm_url,
        ?int $analysis_interval_seconds = null,
        ?string $location = null
    ): ?SensorSource
    {
        try {
        SensorSourceValidator::assertUuid($uuid);
        SensorSourceValidator::assertIntervalSeconds($interval_seconds);
        SensorSourceValidator::assertIdentifier($identifier);
        if ($analysis_interval_seconds !== null) {
            SensorSourceValidator::assertIntervalSeconds($analysis_interval_seconds);
        }

        $Sensor = $this->repository->findByUuid($uuid);
        if ($Sensor === null) {
            $this->logger->info("Sensor with UUID ".$uuid->toRfc4122()." not found.");
            throw SensorNotFoundException::forUuid($uuid);
        }
        $Sensor->setName($name);
        $Sensor->setSensorType($sensor_type);
        $Sensor->setIdentifier($identifier);
        $Sensor->setEnabled($enabled);
        $Sensor->setEndpointUrl($endpoint_url);
        $Sensor->setConfirmUrl($confirm_url);
        $Sensor->setAuthToken($auth_token);
        $Sensor->setIntervalSeconds($interval_seconds);
        $Sensor->setAnalysisIntervalSeconds($analysis_interval_seconds);
        $Sensor->setUpdatedAt(new \DateTimeImmutable());
        $Sensor->setLocation($location);

        $this->repository->save($Sensor);
        return $Sensor;
        } catch (ValidatorException $e) {
            $this->logger->error("Error: ".$e->getMessage());
            return null;
        }
    }

    public function delete(Uuid $uuid): void
    {
        $Sensor = $this->repository->findByUuid($uuid);
        if ($Sensor === null) {
            $this->logger->info("Sensor with UUID ".$uuid->toRfc4122()." not found.");
            throw SensorNotFoundException::forUuid($uuid);
            return;
        }

        $this->repository->remove($Sensor);
    }

    public function setNextRunAt(Uuid $uuid, \DateTimeImmutable $newDateTime): void
    {
        $Sensor = $this->repository->findByUuid($uuid);
        if (is_null($Sensor)) {
            $this->logger->info("Sensor with UUID ".$uuid." not found.");
            return;
        }

        try {
            $Sensor->setNextRunAt($newDateTime);
            $this->repository->save($Sensor);
        } catch (PersistensException $e) {
            $this->logger->error("Error: ".$e->getMessage());
        }
    }
}
