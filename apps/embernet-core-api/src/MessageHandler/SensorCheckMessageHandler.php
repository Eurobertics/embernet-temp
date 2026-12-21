<?php

namespace EmberNet\Core\MessageHandler;

use EmberNet\Core\Message\SensorCheckMessage;
use EmberNet\Core\Message\SensorFetchDataMessage;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorSourceService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
class SensorCheckMessageHandler
{
    public function __construct(
        private SensorSourceService $sensorService,
        private SensorSourceRepository $sensorRepository,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger
        )
    {
    }

    public function __invoke(SensorCheckMessage $message)
    {
        $sensorsDueTo = $this->sensorRepository->findDueTo();
        $this->logger->info("Found ".count($sensorsDueTo)." sensors due to check...");

        foreach($sensorsDueTo as $sensor) {
            $dateTime = new \DateTimeImmutable();
            $dateTimeNew = $dateTime->modify('+' . $sensor->getIntervalSeconds() . ' seconds');
            $this->sensorService->setNextRunAt($sensor->getId(), $dateTimeNew);
            $this->messageBus->dispatch(new SensorFetchDataMessage($sensor->getIdAsString()));
        }
    }
}
