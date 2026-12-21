<?php

namespace EmberNet\Core\Service;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Exception\PersistensException;
use EmberNet\Core\Repository\RawSensorDataRepository;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorDataPointRepository;
use Psr\Log\LoggerInterface;

class SensorDataPersistenceService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RawSensorDataRepository $rawSensorDataRepository,
        private SensorDataPointRepository $sensorDataPointRepository,
        private SensorAnalysisStateRepository $sensorAnalysisStateRepository,
        private LoggerInterface $logger)
    {
    }

    public function persistRawAndDataPointData(
        RawSensorData $rawSensorData,
        SensorDataPoint $sensorDataPoint,
        SensorAnalysisState $sensorAnalysisState
    ): void
    {
        $this->logger->info("Saveing entity data from sensor ".$rawSensorData->getSensorIdentifier()."...");

        $this->entityManager->wrapInTransaction(function() use ($rawSensorData, $sensorDataPoint, $sensorAnalysisState) {
            $this->rawSensorDataRepository->save($rawSensorData, false);
            $this->sensorDataPointRepository->save($sensorDataPoint, false);
            $sensorAnalysisState->incrementAnalysisCount();
            $this->sensorAnalysisStateRepository->save($sensorAnalysisState, false);
            $rawSensorData->setIsProcessed(true);
            $this->entityManager->flush();
        });
    }
}
