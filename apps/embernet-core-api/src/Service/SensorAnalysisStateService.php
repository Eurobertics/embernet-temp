<?php

namespace EmberNet\Core\Service;

use DateTimeImmutable;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Exception\SensorStateNotFoundException;
use EmberNet\Core\Exception\ValidatorException;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Service\Validation\SensorSourceValidator;
use Psr\Log\LoggerInterface;

class SensorAnalysisStateService
{
    public function __construct(
        private SensorAnalysisStateRepository $sensorStateRepository,
        private LoggerInterface $logger
    )
    {
    }

    public function add(
        string $sensor_identfier,
        int $analyse_interval_seconds
    ): ?SensorAnalysisState
    {
        try {
            SensorSourceValidator::assertIntervalSeconds($analyse_interval_seconds);

            $sensorState = new SensorAnalysisState();
            $sensorState->setSensorIdentifier($sensor_identfier);
            $sensorState->setLastAnalysisAt(null);
            $sensorState->setUnanalysedPointsCount(0);
            $dateTime = (new \DateTimeImmutable())->modify('+' . $analyse_interval_seconds . ' seconds');
            $sensorState->setNextAnalysesDueAt($dateTime);

            $this->sensorStateRepository->save($sensorState);
            return $sensorState;
        } catch(ValidatorException $e) {
            $this->logger->error("Error: ".$e->getMessage());
            return null;
        }
    }

    public function update(string $old_identifier, string $new_identifier): ?SensorAnalysisState
    {
        $sensorState = $this->sensorStateRepository->findBySensorIdentifier($old_identifier);
        if ($sensorState === null) {
            $this->logger->info("Sensor state with old identifier '".$old_identifier."' not found.");
            throw SensorStateNotFoundException::forSensorIdentifier($old_identifier);
        }

        $sensorState->setSensorIdentifier($new_identifier);
        $this->sensorStateRepository->save($sensorState);
        return $sensorState;
    }

    public function delete(string $identifier): void
    {
        $sensorState = $this->sensorStateRepository->findBySensorIdentifier($identifier);
        if ($sensorState === null) {
            $this->logger->info("Sensor state with identifier '".$identifier."' not found.");
            throw SensorStateNotFoundException::forSensorIdentifier($identifier);
        }

        $this->sensorStateRepository->remove($sensorState);
    }

    public function updateAnalysisStateFromAi(
        string $sensor_identifier,
        \DateTimeImmutable $last_analysis_at,
        int $analysis_interval_seconds,
        int $unanalysed_points_count
    ): void
    {
        $stateEntity = $this->sensorStateRepository->findBySensorIdentifier($sensor_identifier);
        if($stateEntity === null) {
            throw new SensorStateNotFoundException("Sensor state for '".$sensor_identifier."' not found!");
        }

        $stateEntity->setLastAnalysisAt($last_analysis_at);
        $stateEntity->setUnanalysedPointsCount($unanalysed_points_count);
        $stateEntity->setNextAnalysesDueAt(
            $last_analysis_at->modify('+' . $analysis_interval_seconds . ' seconds')
        );
        $this->sensorStateRepository->save($stateEntity);
    }
}
