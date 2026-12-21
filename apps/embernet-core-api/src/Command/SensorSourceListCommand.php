<?php

namespace EmberNet\Core\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use EmberNet\Core\Repository\SensorSourceRepository;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'embernet:sensors:list',
    description: 'Lists all implemented sensors from sensor_source table.'
)]
class SensorSourceListCommand extends Command
{
    public function __construct(
        private SensorSourceRepository $repository,
    )
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $Sensors = $this->repository->findAll();
        if (empty($Sensors)) {
            $io->warning('No sensors found.');
            return COMMAND::SUCCESS;
        }

        $io->title('List of all registered sensor sources');

        $rows = [];
        foreach ($Sensors as $sensor) {
            $rows[] = [
                $sensor->getIdAsString(),
                $sensor->getName(),
                $sensor->getSensorType()->value,
                $sensor->getIdentifier(),
                $sensor->isEnabled() ? 'yes' : 'no',
                $sensor->getEndpointUrl(),
                $sensor->getConfirmUrl(),
                substr($sensor->getAuthToken(), 0, 5)."***".substr($sensor->getAuthToken(), -5),
                $sensor->getIntervalSeconds(),
                $sensor->getAnalysisIntervalSeconds(),
                $sensor->getNextRunAt() ? $sensor->getNextRunAt()->format("d-m-Y H:i:s") : "never",
                $sensor->getLastSuccessAt() ? $sensor->getLastSuccessAt()->format("d-m-Y H:i:s") : "never",
                $sensor->getCreatedAt()->format("d-m-Y H:i:s"),
                $sensor->getUpdatedAt()->format("d-m-Y H:i:s"),
                $sensor->getLocation()
            ];
        }

        $io->table(
            ['UUID', 'Name', 'Type', 'Unique Identifier', 'Active', 'Source', 'Confirmation', 'Auth-Token', 'Inverval', 'AI Analysis Interval', 'Next Run', 'Last Success Run', 'Created', 'Updated', 'Location'],
            $rows
        );

        $io->success(sprintf('%d sensor(s) listed.', count($rows)));

        return COMMAND::SUCCESS;
    }
}
