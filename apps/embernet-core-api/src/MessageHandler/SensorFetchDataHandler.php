<?php

namespace EmberNet\Core\MessageHandler;

use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Enum\SensorUnit;
use EmberNet\Core\Exception\InconsistendConfirmationException;
use EmberNet\Core\Exception\PersistensException;
use EmberNet\Core\Exception\RawDataParserException;
use EmberNet\Core\Exception\SensorNotFoundException;
use EmberNet\Core\Exception\SensorStateNotFoundException;
use EmberNet\Core\Message\SensorFetchDataMessage;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorDataPersistenceService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use UnhandledMatchError;

#[AsMessageHandler]
class SensorFetchDataHandler
{
    private SensorSource $sensor;
    private SensorAnalysisState $sensorState;

    public function __construct(
        private SensorSourceRepository $sensorRepository,
        private SensorAnalysisStateRepository $sensorStateRepository,
        private SensorDataPersistenceService $sensorPersistenceService,
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger
        )
    {
    }

    public function __invoke(SensorFetchDataMessage $message)
    {
        $this->sensor = $this->sensorRepository->findByUuid(Uuid::fromRfc4122($message->getUuid()));
        if($this->sensor === null) {
            $this->logger->error("Sensor with UUID '".$message->getUuid()."' not found!");
            throw SensorNotFoundException::forUuid(Uuid::fromRfc4122($message->getUuid()));
        }
        $this->logger->info("Fetch data from sensor: ".$this->sensor->getName()." with identifier ".$this->sensor->getIdentifier()."...");

        $this->sensorState = $this->sensorStateRepository->findBySensorIdentifier($this->sensor->getIdentifier());
        if($this->sensorState === null) {
            $this->logger->error("Sensor with UUID '".$message->getUuid()."' not found!");
            throw SensorStateNotFoundException::forSensorIdentifier($this->sensor->getIdentifier());
        }


        $fetchDataResponse = $this->httpClient->request(
            'GET',
            $this->sensor->getEndpointUrl(),
            [
                'headers' => [
                    'Authorization' => "Bearer ".$this->sensor->getAuthToken(),
                    'Accept' => 'application/json'
                ]
            ]
        )->toArray();

        if(!is_array($fetchDataResponse) || $fetchDataResponse['status'] !== 'ok') {
            throw new RawDataParserException("Error while parsing response from sensor!");
        }

        if(count($fetchDataResponse['data']) === 0) {
            $this->logger->warning("No new data available for sensor ".$this->sensor->getName()." (".$this->sensor->getIdentifier().")?");
            return;
        }

        try {
            $rawDataSaveResult = match($this->sensor->getSensorType()) {
                SensorType::Temperature => $this->handleTemperatureSensor($fetchDataResponse['data'])
            };
        } catch (UnhandledMatchError $e) {
            $this->logger->error("Sensor type unknown and not handled! Message: ".$e->getMessage());
            return;
        }

        // No need for throwing an exception. If no data saved but we passed $response data count check
        // the error might be already thrown by saveing the raw data.
        if(count($rawDataSaveResult['ids']) === 0) {
            return;
        }

        // Some sensors may not have a confirmation API, so the rest is obsolote for those sensors.
        if($this->sensor->getConfirmUrl() === null) {
            return;
        }

        $confirmResponse = $this->httpClient->request(
            'POST',
            $this->sensor->getConfirmUrl(),
            [
                'headers' => [
                    'Authorization' => "Bearer ".$this->sensor->getAuthToken(),
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ],
                'body' => json_encode($rawDataSaveResult)
            ]
        )->toArray(false);

        if(!is_array($confirmResponse) || $confirmResponse['status'] !== 'ok') {
            $this->logger->error("Error on confirmation response from sensor! Message: ".$confirmResponse['message']);
            throw new RawDataParserException("Error on confirmation response from sensor!");
        }

        if($confirmResponse['transmittedRows'] != count($rawDataSaveResult['ids'])) {
            throw new InconsistendConfirmationException("Confirmation of transmitted rows differs to saved raw data rows!");
        }
    }

    private function handleTemperatureSensor(array $data): array
    {
        $savedIdsArray = [
            'type' => 'localTemp'
        ];
        foreach ($data as $entry) {
            $rawSensorData = new RawSensorData(
                sensor_identifier: $this->sensor->getIdentifier(),
                data: json_encode($entry),
                sensor_type: $this->sensor->getSensorType()
            );

            $sensorDataPoint = new SensorDataPoint(
                sensor_identifier: $this->sensor->getIdentifier(),
                measured_at: new \DateTimeImmutable($entry['created_at']),
                sensor_type: SensorType::Temperature,
                value: $entry['tempsensor'],
                unit: SensorUnit::Celsius,
                ref_uuid: $rawSensorData->getId()
            );

            try {
                $this->sensorPersistenceService->persistRawAndDataPointData(
                    $rawSensorData,
                    $sensorDataPoint,
                    $this->sensorState
                );
                $savedIdsArray['ids'][] = $entry['id'];
            } catch (PersistensException $e) {
                $this->logger->error("Error: ".$e->getMessage());
                $root = $e->getRootCause();
                $this->logger->error('<comment>Root cause:</comment> '.get_class($root).': '.$root->getMessage());
            }
        }
        return $savedIdsArray;
    }
}
