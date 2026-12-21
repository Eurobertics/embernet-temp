<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class UpdateScheduledTaskControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;
    private EmberScheduledTaskRepository $taskRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->taskRepository = $container->get(EmberScheduledTaskRepository::class);
    }

    private function createTask(): EmberScheduledTask
    {
        $task = new EmberScheduledTask();
        $task->setName('original_name');
        $task->setCronExpression('0 7 * * *');
        $task->setExecutePrompt('Original prompt.');
        $this->taskRepository->save($task);
        $this->em->clear();
        return $task;
    }

    public function testPutUpdatesAllFields(): void
    {
        $task = $this->createTask();
        $taskId = $task->getId()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'PUT',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'                      => 'updated_name',
                'cron_expression'           => '0 8 * * 1',
                'execute_prompt'            => 'Updated prompt.',
                'description'               => 'Updated desc.',
                'conversation_title_prefix' => '[Ember] Updated',
                'is_active'                 => false,
            ]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);

        $this->em->clear();
        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertSame('updated_name', $found->getName());
        $this->assertSame('0 8 * * 1', $found->getCronExpression());
        $this->assertSame('Updated prompt.', $found->getExecutePrompt());
        $this->assertSame('Updated desc.', $found->getDescription());
        $this->assertSame('[Ember] Updated', $found->getConversationTitlePrefix());
        $this->assertFalse($found->isActive());
        $this->assertNotNull($found->getNextRunAt());
    }

    public function testPutSetsNextRunAtBasedOnCronExpression(): void
    {
        $task = $this->createTask();
        $task = $this->taskRepository->find($task->getId());
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('+23 hours'));
        $this->taskRepository->save($task);
        $taskId = $task->getId()->toRfc4122();
        $this->em->clear();

        $before = new \DateTimeImmutable();

        $client = static::getClient();
        $client->request(
            'PUT',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'task', 'cron_expression' => '*/2 * * * *', 'execute_prompt' => 'Do it.']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertNotNull($found->getNextRunAt());
        $this->assertGreaterThan($before, $found->getNextRunAt());
        $this->assertLessThanOrEqual(new \DateTimeImmutable('+3 minutes'), $found->getNextRunAt());
    }

    public function testPutWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'PUT',
            '/api/v1/scheduled-tasks/' . Uuid::v7()->toRfc4122(),
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'x', 'cron_expression' => '0 7 * * *', 'execute_prompt' => 'y']),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testPutMissingRequiredFieldReturns400(): void
    {
        $task = $this->createTask();

        $client = static::getClient();
        $client->request(
            'PUT',
            '/api/v1/scheduled-tasks/' . $task->getId()->toRfc4122(),
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['cron_expression' => '0 7 * * *', 'execute_prompt' => 'y']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testPatchUpdatesOnlyProvidedFields(): void
    {
        $task = $this->createTask();
        $taskId = $task->getId()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['is_active' => false]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertFalse($found->isActive());
        $this->assertSame('original_name', $found->getName());
    }

    public function testPatchCronExpressionSetsNextRunAtFromCron(): void
    {
        $task = $this->createTask();
        $task = $this->taskRepository->find($task->getId());
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('+23 hours'));
        $this->taskRepository->save($task);
        $taskId = $task->getId()->toRfc4122();
        $this->em->clear();

        $before = new \DateTimeImmutable();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['cron_expression' => '*/2 * * * *']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertSame('*/2 * * * *', $found->getCronExpression());
        $this->assertNotNull($found->getNextRunAt());
        $this->assertGreaterThan($before, $found->getNextRunAt());
        $this->assertLessThanOrEqual(new \DateTimeImmutable('+3 minutes'), $found->getNextRunAt());
    }

    public function testPatchExplicitNextRunAtIsRespectedEvenWhenCronChanges(): void
    {
        $task = $this->createTask();
        $task = $this->taskRepository->find($task->getId());
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('+23 hours'));
        $this->taskRepository->save($task);
        $taskId = $task->getId()->toRfc4122();
        $this->em->clear();

        $explicitNextRun = '2099-01-01T00:00:00+00:00';

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['cron_expression' => '*/2 * * * *', 'next_run_at' => $explicitNextRun]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertSame('2099-01-01', $found->getNextRunAt()->format('Y-m-d'));
    }

    public function testPatchUpdatesLastRunAtAndNextRunAt(): void
    {
        $task = $this->createTask();
        $taskId = $task->getId()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode([
                'last_run_at' => '2026-04-25T07:00:00+00:00',
                'next_run_at' => '2026-04-26T07:00:00+00:00',
            ]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->em->clear();

        $found = $this->taskRepository->find(Uuid::fromString($taskId));
        $this->assertNotNull($found->getLastRunAt());
        $this->assertNotNull($found->getNextRunAt());
    }

    public function testPatchWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/scheduled-tasks/' . Uuid::v7()->toRfc4122(),
            [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN, 'CONTENT_TYPE' => 'application/json'],
            json_encode(['is_active' => false]),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testPutWithoutAuthReturns401(): void
    {
        $task = $this->createTask();

        $client = static::getClient();
        $client->request(
            'PUT',
            '/api/v1/scheduled-tasks/' . $task->getId()->toRfc4122(),
            [], [], ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'x', 'cron_expression' => '0 7 * * *', 'execute_prompt' => 'y']),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
