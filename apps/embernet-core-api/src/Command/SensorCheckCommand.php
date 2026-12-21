<?php

namespace EmberNet\Core\Command;

use EmberNet\Core\Message\SensorCheckMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'embernet:sensors:startcheck',
    description: 'Starts a sensorcheck for alle sensors which are currently due to check.'
)]
#[AsPeriodicTask(frequency: '1 minutes', schedule: 'default')]
class SensorCheckCommand extends Command
{
    public function __construct(private MessageBusInterface $messageBus)
    {
        parent::__construct();
    }

    public function __invoke(InputInterface $input, OutputInterface $output,)
    {
        $io = new SymfonyStyle($input, $output);

        $this->messageBus->dispatch(new SensorCheckMessage());
        $io->info("Sensor check message dispatched.");
        return COMMAND::SUCCESS;
    }
}
