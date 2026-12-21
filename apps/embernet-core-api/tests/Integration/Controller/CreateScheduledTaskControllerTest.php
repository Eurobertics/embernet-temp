<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class CreateScheduledTaskControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';
    private const ENDPOINT = '/api/v1/scheduled-tasks';

    private EntityManagerInterface $em;
    private EmberScheduledTaskRepository $taskRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->taskRepository = $container->get(EmberScheduledTaskRepository::class);
    }

    public function testCreateTaskWithRequiredFieldsReturns201(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'            => 'morning_briefing',
                'cron_expression' => '0 7 * * *',
                'execute_prompt'  => 'Hole die aktuellen Sensordaten.',
            ]),
        );

        $this->assertSame(201, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('id', $data['data']);

        $this->em->clear();
        $found = $this->taskRepository->find(Uuid::fromString($data['data']['id']));
        $this->assertNotNull($found);
        $this->assertSame('morning_briefing', $found->getName());
        $this->assertSame('0 7 * * *', $found->getCronExpression());
        $this->assertTrue($found->isActive());
    }

    public function testCreateTaskWithAllFieldsPersistsAll(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'                      => 'full_task',
                'cron_expression'           => '0 8 * * 1',
                'execute_prompt'            => 'Weekly briefing.',
                'description'               => 'Runs every Monday at 8.',
                'conversation_title_prefix' => '[Ember] Weekly',
                'is_active'                 => false,
            ]),
        );

        $this->assertSame(201, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($data['data']['id']));
        $this->assertSame('Runs every Monday at 8.', $found->getDescription());
        $this->assertSame('[Ember] Weekly', $found->getConversationTitlePrefix());
        $this->assertFalse($found->isActive());
    }

    public function testCreateTaskSetsNextRunAtFromCron(): void
    {
        $before = new \DateTimeImmutable();

        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'            => 'cron_task',
                'cron_expression' => '*/2 * * * *',
                'execute_prompt'  => 'Run me.',
            ]),
        );

        $this->assertSame(201, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($data['data']['id']));
        $this->assertNotNull($found->getNextRunAt());
        $this->assertGreaterThan($before, $found->getNextRunAt());
        $this->assertLessThanOrEqual(new \DateTimeImmutable('+3 minutes'), $found->getNextRunAt());
    }

    public function testCreateTaskMissingNameReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['cron_expression' => '0 7 * * *', 'execute_prompt' => 'Do it.']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testCreateTaskMissingCronExpressionReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'task', 'execute_prompt' => 'Do it.']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testCreateTaskMissingExecutePromptReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'task', 'cron_expression' => '0 7 * * *']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testCreateTaskWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            self::ENDPOINT,
            [], [], ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'task', 'cron_expression' => '0 7 * * *', 'execute_prompt' => 'Do it.']),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
