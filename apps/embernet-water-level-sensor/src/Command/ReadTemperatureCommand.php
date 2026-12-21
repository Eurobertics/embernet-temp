<?php

namespace EmberNet\WaterLevelSensor\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;
use Doctrine\ORM\EntityManagerInterface;
use EmberNet\WaterLevelSensor\Entity\TempData;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:temperature:read',
    description: 'Liest die Temperatur vom 1-Wire Sensor'
)]
#[AsPeriodicTask(frequency: '5 minutes', schedule: 'default')]
class ReadTemperatureCommand extends Command
{
    private const SENSOR_BASE_PATH = '/sys/bus/w1/devices';

    public function __construct(
        #[Autowire('%kernel.environment%')] private string $environment,
        private LoggerInterface $logger,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            if (in_array($this->environment, ['dev', 'test'])) {
                $temperature = $this->getMockTemperature();
                $io->info('DEV-MODE: Mock-Temperatur verwendet');
                $this->logger->info('DEV-MODE: Mock-Temperatur verwendet');
            } else {
                $sensorPath = $this->findSensor();
                $temperature = $this->readTemperature($sensorPath);
            }

            $io->success(sprintf('Temperatur: %.2f °C', $temperature));
            $this->logger->info(sprintf('Temperatur: %.2f °C', $temperature));

            try {
                // Hier dein DB-Speicher-Code
                $temperatureEntity = new TempData();
                $temperatureEntity->setTempsensor($temperature);
                $temperatureEntity->setCreatedAt(new \DateTimeImmutable());
                $temperatureEntity->setIsTransmitted(0);
                $this->entityManager->persist($temperatureEntity);
                $this->entityManager->flush();
            } catch (\Exception $e) {
                $io->error('Fehler beim Speichern der Temperatur: ' . $e->getMessage());
                $this->logger->error('Fehler beim Speichern der Temperatur: ' . $e->getMessage());
                return Command::FAILURE;
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Fehler beim Auslesen: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function getMockTemperature(): float
    {
        // Zufällige Temperatur zwischen 18-22°C für realistische Tests
        return 18 + (mt_rand(0, 4000) / 1000.0);
    }

    private function findSensor(): string
    {
        if (!is_dir(self::SENSOR_BASE_PATH)) {
            throw new \RuntimeException('1-Wire System nicht verfügbar');
        }

        $devices = glob(self::SENSOR_BASE_PATH . '/28-*');

        if (empty($devices)) {
            throw new \RuntimeException('Kein DS18B20 Sensor gefunden');
        }

        return $devices[0] . '/w1_slave';
    }

    private function readTemperature(string $sensorPath): float
    {
        if (!file_exists($sensorPath)) {
            throw new \RuntimeException('Sensor-Datei nicht gefunden: ' . $sensorPath);
        }

        $content = file_get_contents($sensorPath);

        if ($content === false) {
            throw new \RuntimeException('Kann Sensor nicht lesen');
        }

        if (!str_contains($content, 'YES')) {
            throw new \RuntimeException('CRC Check fehlgeschlagen - Sensor fehlerhaft');
        }

        if (preg_match('/t=(-?\d+)/', $content, $matches)) {
            return (int)$matches[1] / 1000.0;
        }

        throw new \RuntimeException('Temperatur konnte nicht geparst werden');
    }
}
