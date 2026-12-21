<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Enum\SensorType;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetAnalysisStatesControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
    }

    public function testGetAnalysisStatesReturnsDueSensors(): void
    {
        $this->persistFixtures(
            identifier: 'states-due-sensor',
            nextAnalysisDueAt: new \DateTimeImmutable('-1 minute'),
        );

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-states',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $responseData['status']);

        $identifiers = array_column($responseData['data'], 'sensor_identifier');
        $this->assertContains('states-due-sensor', $identifiers);
    }

    public function testGetAnalysisStatesExcludesNotDueSensors(): void
    {
        $this->persistFixtures(
            identifier: 'states-not-due-sensor',
            nextAnalysisDueAt: new \DateTimeImmutable('+1 hour'),
        );

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-states',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $responseData = json_decode($client->getResponse()->getContent(), true);

        $identifiers = array_column($responseData['data'], 'sensor_identifier');
        $this->assertNotContains('states-not-due-sensor', $identifiers);
    }

    public function testGetAnalysisStatesDateTimeFieldsAreFormattedCorrectly(): void
    {
        $this->persistFixtures(
            identifier: 'states-datetime-sensor',
            nextAnalysisDueAt: new \DateTimeImmutable('-1 minute'),
            lastAnalysisAt: new \DateTimeImmutable('-1 hour'),
        );

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-states',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $entry = array_filter(
            $responseData['data'],
            fn($s) => $s['sensor_identifier'] === 'states-datetime-sensor'
        );
        $entry = array_values($entry)[0];

        $atomPattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/';
        $this->assertMatchesRegularExpression($atomPattern, $entry['next_analysis_due_at']);
        $this->assertMatchesRegularExpression($atomPattern, $entry['last_analysis_at']);
    }

    public function testGetAnalysisStatesRespectsLimit(): void
    {
        $this->persistFixtures('states-limit-sensor-a', new \DateTimeImmutable('-2 minutes'));
        $this->persistFixtures('states-limit-sensor-b', new \DateTimeImmutable('-1 minute'));

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/analysis-states?limit=1',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $responseData['data']);
    }

    private function persistFixtures(
        string $identifier,
        \DateTimeImmutable $nextAnalysisDueAt,
        ?\DateTimeImmutable $lastAnalysisAt = null,
    ): void {
        $sensor = new SensorSource(
            name: 'States Test Sensor',
            sensor_type: SensorType::Temperature,
            identifier: $identifier,
            enabled: true,
            endpoint_url: 'https://sensor.example.com/data',
            auth_token: 'secret-token',
            interval_seconds: 60,
            analysis_interval_seconds: 3600,
        );
        $this->em->persist($sensor);

        $state = new SensorAnalysisState();
        $state->setSensorIdentifier($identifier);
        $state->setUnanalysedPointsCount(5);
        $state->setNextAnalysesDueAt($nextAnalysisDueAt);
        if ($lastAnalysisAt !== null) {
            $state->setLastAnalysisAt($lastAnalysisAt);
        }
        $this->em->persist($state);

        $this->em->flush();
        $this->em->clear();
    }
}
