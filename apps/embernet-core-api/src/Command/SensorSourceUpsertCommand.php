<?php

namespace EmberNet\Core\Command;

use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Exception\PersistensException;
use EmberNet\Core\Exception\ValidatorException;
use EmberNet\Core\Service\SensorSourceService;
use EmberNet\Core\Service\Validation\SensorSourceValidator;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;
use EmberNet\Core\Exception\SensorNotFoundException;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorAnalysisStateService;

#[AsCommand(
    name: 'embernet:sensors:upsert',
    description: 'Adds a sensor to the sensor_source table.'
)]
class SensorSourceUpsertCommand extends Command
{
    public function __construct(
        private SensorSourceService $sensorService,
        private SensorSourceRepository $sensorServiceRepository,
        private SensorAnalysisStateService $sensorStateService
    )
    {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,

        #[Argument('Sensor name')]
        string $name,

        #[Argument('Unique identifier for this sensor')]
        string $identifier,

        #[Argument('API Endpoint URL (i. e. http://rpi/api/getData)')]
        string $endpoint_url,

        #[Argument('Authentication Token for API')]
        string $auth_token,

        #[Argument('Interval in seconds (between 10 and 84600')]
        int $interval_seconds,

        #[Argument('(Optional) Confirmation API Endpoint URL')]
        ?string $confirm_url = null,

        #[Argument('Sensor Type (possible values: Temperature [| Unknown])')]
        ?string $sensor_type = null,

        #[Argument('Interval in seconds between AI analysis (between 10 and 84600')]
        ?int $analysis_interval_seconds = null,

        #[Argument('Physical location of the sensor')]
        ?string $location = null,

        #[Argument('UUID, if not set sensor will be added, if set, sensor by that UUID will be updated')]
        ?string $uuid = null,

        #[Option(description: 'If the sensor should be disabled upon creation')]
        bool $disabled = false
    ): int
    {
        $io = new SymfonyStyle($input, $output);

        $enabled = !$disabled;

        if($sensor_type === null) {
            $sensor_type = $io->choice('Select type of sensor', array_column(SensorType::cases(), 'value'));
        }
        $sensor_type = SensorType::tryFrom($sensor_type);
        if($sensor_type === null) {
            $io->error("Wrong sensor type selected, valid values: ".implode(', ', array_column(SensorType::cases(), 'value')));
            return COMMAND::FAILURE;
        }

        try {
            // TODO: Services and repositories check if analysis_interval_seconds is injected elswhere and is null for interval_seconds fallback
            if($analysis_interval_seconds === null) {
                $analysis_interval_seconds = $interval_seconds;
            }
            SensorSourceValidator::assertUuid($uuid);
            SensorSourceValidator::assertIntervalSeconds($interval_seconds);
            SensorSourceValidator::assertIdentifier($identifier);
            SensorSourceValidator::assertIntervalSeconds($analysis_interval_seconds);
            if($uuid !== null) {
                $oldSensor = $this->sensorServiceRepository->findByUuid(Uuid::fromRfc4122($uuid));
                if($oldSensor === null) {
                    $io->error("Sensor with UUID '".$uuid."' not found!");
                    return COMMAND::FAILURE;
                }

                $this->sensorService->update(
                    uuid: Uuid::fromRfc4122($uuid),
                    name: $name,
                    sensor_type: $sensor_type,
                    identifier: $identifier,
                    enabled: $enabled,
                    endpoint_url: $endpoint_url,
                    confirm_url: $confirm_url,
                    auth_token: $auth_token,
                    interval_seconds: $interval_seconds,
                    analysis_interval_seconds: $analysis_interval_seconds,
                    location: $location
                );
                $io->success("Sensor with UUID ".$uuid." updated.");

                $this->sensorStateService->update($oldSensor->getIdentifier(), $identifier);
                $io->success("Sensor state updated: identifier '".$oldSensor->getIdentifier()."' -> '".$identifier."'.");
                return COMMAND::SUCCESS;
            } else {
                $this->sensorService->add(
                    name: $name,
                    sensor_type: $sensor_type,
                    identifier: $identifier,
                    enabled: $enabled,
                    endpoint_url: $endpoint_url,
                    confirm_url: $confirm_url,
                    auth_token: $auth_token,
                    interval_seconds: $interval_seconds,
                    analysis_interval_seconds: $analysis_interval_seconds,
                    location: $location
                );
                $io->success("Sensor added.");

                $this->sensorStateService->add(
                    sensor_identfier: $identifier,
                    analyse_interval_seconds: $analysis_interval_seconds
                );
                $io->success("Sensor state added.");
                return COMMAND::SUCCESS;
            }
        } catch (ValidatorException $e) {
            $io->warning($e->getMessage());
            if($e->field === "id") {
                $io->info("Maybe wrong parameter order?");
            }
            return COMMAND::FAILURE;
        } catch (SensorNotFoundException $e) {
            $io->warning($e->getMessage());
            return COMMAND::FAILURE;
        } catch (PersistensException $e) {
            $io->error("Error: ".$e->getMessage());
            $root = $e->getRootCause();
            $io->writeln('<comment>Root cause:</comment> '.get_class($root).': '.$root->getMessage());

            if ($output->isVeryVerbose()) {
                $io->section('Exception trace');
                $io->writeln($e->getRootCause()->getTraceAsString());
            }
            return COMMAND::FAILURE;
        }
    }
}
