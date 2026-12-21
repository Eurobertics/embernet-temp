<?php

namespace EmberNet\Core\Tests\Integration\MessageHandler;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Message\SensorCheckMessage;
use EmberNet\Core\Message\SensorFetchDataMessage;
use EmberNet\Core\MessageHandler\SensorCheckMessageHandler;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorSourceService;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class SensorCheckMessageHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SensorSourceRepository $sensorRepo;
    private SensorSourceService $sensorService;
    private LoggerInterface $logger;
    private MessageBusInterface&MockObject $messageBus;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->sensorRepo = $container->get(SensorSourceRepository::class);
        $this->sensorService = $container->get(SensorSourceService::class);
        $this->logger = $container->get(LoggerInterface::class);
        $this->messageBus = $this->createMock(MessageBusInterface::class);
    }

    public function testHandlerDispatchesFetchMessageForEachDueSensor(): void
    {
        $sensorA = $this->makeSensor('check-sensor-a', next_run_at: null);
        $sensorB = $this->makeSensor('check-sensor-b', next_run_at: new DateTimeImmutable('-5 minutes'));
        $this->em->persist($sensorA);
        $this->em->persist($sensorB);
        $this->em->flush();

        $dispatchedMessages = [];
        $this->messageBus->expects($this->atLeastOnce())->method('dispatch')
            ->willReturnCallback(function ($message) use (&$dispatchedMessages) {
                $envelope = $message instanceof Envelope ? $message : new Envelope($message);
                $dispatchedMessages[] = $envelope->getMessage();
                return $envelope;
            });

        $handler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $this->messageBus,
            $this->logger,
        );

        $handler(new SensorCheckMessage());

        $fetchMessages = array_filter(
            $dispatchedMessages,
            fn($m) => $m instanceof SensorFetchDataMessage
        );
        $this->assertCount(2, $fetchMessages);
    }

    public function testHandlerUpdatesNextRunAtForDueSensors(): void
    {
        $sensor = $this->makeSensor('check-sensor-next-run', next_run_at: null);
        $this->em->persist($sensor);
        $this->em->flush();
        $sensorId = $sensor->getId();

        $this->messageBus->expects($this->atLeastOnce())->method('dispatch')
            ->willReturnCallback(fn($m) => new Envelope($m instanceof Envelope ? $m->getMessage() : $m));

        $before = new DateTimeImmutable();

        $handler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $this->messageBus,
            $this->logger,
        );
        $handler(new SensorCheckMessage());

        $this->em->clear();
        $updated = $this->sensorRepo->findByUuid($sensorId);

        $this->assertNotNull($updated->getNextRunAt());
        // interval_seconds = 60, so next_run_at must be ~now+60s (allow ±2s for test execution time)
        $this->assertGreaterThan($before->modify('+58 seconds'), $updated->getNextRunAt());
        $this->assertLessThan($before->modify('+62 seconds'), $updated->getNextRunAt());
    }

    public function testHandlerDoesNotDispatchWhenNoSensorsDue(): void
    {
        $sensor = $this->makeSensor('check-sensor-not-due', next_run_at: new DateTimeImmutable('+1 hour'));
        $this->em->persist($sensor);
        $this->em->flush();

        $this->messageBus->expects($this->never())->method('dispatch');

        $handler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $this->messageBus,
            $this->logger,
        );
        $handler(new SensorCheckMessage());
    }

    public function testHandlerDispatchesFetchMessageWithCorrectSensorUuid(): void
    {
        $sensor = $this->makeSensor('check-sensor-uuid-check', next_run_at: null);
        $this->em->persist($sensor);
        $this->em->flush();
        $sensorUuid = $sensor->getIdAsString();

        $dispatchedMessages = [];
        $this->messageBus->expects($this->atLeastOnce())->method('dispatch')
            ->willReturnCallback(function ($message) use (&$dispatchedMessages) {
                $envelope = $message instanceof Envelope ? $message : new Envelope($message);
                $dispatchedMessages[] = $envelope->getMessage();
                return $envelope;
            });

        $handler = new SensorCheckMessageHandler(
            $this->sensorService,
            $this->sensorRepo,
            $this->messageBus,
            $this->logger,
        );
        $handler(new SensorCheckMessage());

        /** @var SensorFetchDataMessage[] $fetchMessages */
        $fetchMessages = array_values(array_filter(
            $dispatchedMessages,
            fn($m) => $m instanceof SensorFetchDataMessage
        ));

        $this->assertCount(1, $fetchMessages);
        $this->assertSame($sensorUuid, $fetchMessages[0]->getUuid());
    }

    private function makeSensor(string $identifier, ?DateTimeImmutable $next_run_at): SensorSource
    {
        $sensor = new SensorSource(
            name: 'Check Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: true,
            endpoint_url: 'https://example.com/data',
            auth_token: 'token123',
            interval_seconds: 60,
            confirm_url: 'https://example.com/confirm',
        );
        $sensor->setNextRunAt($next_run_at);
        return $sensor;
    }
}
