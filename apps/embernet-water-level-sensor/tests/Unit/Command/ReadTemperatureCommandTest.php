<?php

namespace EmberNet\WaterLevelSensor\Tests\Unit\Command;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

class ReadTemperatureCommandTest extends KernelTestCase
{
    public function testCommandExecutesSuccessfullyInDevMode(): void
    {
        $kernel = self::bootKernel(['environment' => 'test']);
        $application = new Application($kernel);

        $command = $application->find('app:temperature:read');
        $commandTester = new CommandTester($command);

        $commandTester->execute([]);

        $output = $commandTester->getDisplay();

        $this->assertStringContainsString('DEV-MODE: Mock-Temperatur', $output);
        $this->assertStringContainsString('Temperatur:', $output);
        $this->assertStringContainsString('°C', $output);
        $this->assertSame(0, $commandTester->getStatusCode());
    }

    public function testCommandOutputContainsValidTemperatureRange(): void
    {
        $kernel = self::bootKernel(['environment' => 'test']);
        $application = new Application($kernel);

        $command = $application->find('app:temperature:read');
        $commandTester = new CommandTester($command);

        $commandTester->execute([]);

        $output = $commandTester->getDisplay();

        // Mock-Temperatur ist zwischen 18-22°C
        preg_match('/Temperatur: ([\d.]+)/', $output, $matches);
        $this->assertNotEmpty($matches);

        $temp = (float)$matches[1];
        $this->assertGreaterThanOrEqual(18.0, $temp);
        $this->assertLessThanOrEqual(22.0, $temp);
    }
}
