<?php

namespace EmberNet\Core\Command;

use EmberNet\Core\Exception\PersistensException;
use EmberNet\Core\Exception\SensorNotFoundException;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorAnalysisStateService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use EmberNet\Core\Service\SensorSourceService;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Uid\Uuid;

#[AsCommand(
    name: "embernet:sensors:remove",
    description: "Removes a sensor from sensor_source table."
)]
class SensorSourceRemoveCommand extends Command
{
    public function __construct(
        private SensorSourceService $sensorService,
        private SensorSourceRepository $sensorRepository,
        private SensorAnalysisStateService $sensorStateService
    )
    {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,
        #[Argument("The UUID of the sensor")] string $uuid,
        #[Option(description: "Do not ask for removing")] bool $force = false
    ): int
    {
        $io = new SymfonyStyle($input, $output);

        if(!$force) {
            $helper = new QuestionHelper();
            $question = new ConfirmationQuestion('Do you really want to delete the sensor?', false);
            if (!$helper->ask($input, $output, $question)) {
                $io->info("Aborted, nothing was removed.");
                return COMMAND::SUCCESS;
            }
        }

        try {
            $sensor = $this->sensorRepository->findByUuid(Uuid::fromRfc4122($uuid));
            if($sensor === null) {
                $io->error("Sensor not found!");
                return COMMAND::FAILURE;
            }

            $this->sensorService->delete(Uuid::fromRfc4122($uuid));
            $io->success("Sensor with UUID ".$uuid." removed.");

            $this->sensorStateService->delete($sensor->getIdentifier());
            $io->success("Sensor state with identifier '".$sensor->getIdentifier()."' removed.");
            return COMMAND::SUCCESS;
        } catch (SensorNotFoundException $e) {
            $io->warning($e->getMessage());
            return COMMAND::FAILURE;
        } catch (PersistensException $e) {
            $io->error("DB Error: ".$e->getMessage());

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
