<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetDueScheduledTasksControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';
    private const ENDPOINT = '/api/v1/scheduled-tasks/due';

    private EntityManagerInterface $em;
    private EmberScheduledTaskRepository $taskRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->taskRepository = $container->get(EmberScheduledTaskRepository::class);
    }

    private function makeTask(bool $active = true): EmberScheduledTask
    {
        $task = new EmberScheduledTask();
        $task->setName('test_task');
        $task->setCronExpression('0 7 * * *');
        $task->setExecutePrompt('Do it.');
        $task->setIsActive($active);
        return $task;
    }

    public function testReturnsEmptyWhenNoTasksDue(): void
    {
        $task = $this->makeTask();
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('+1 hour'));
        $this->taskRepository->save($task);
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame([], $data['data']['tasks']);
    }

    public function testReturnsTasksWithNullNextRunAtAndNullLastRunAt(): void
    {
        $task = $this->makeTask();
        $this->taskRepository->save($task);
        $taskId = $task->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $data['data']['tasks']);
        $this->assertSame($taskId, $data['data']['tasks'][0]['id']);
    }

    public function testReturnsTasksWithPastNextRunAt(): void
    {
        $task = $this->makeTask();
        $task->setLastRunAt(new \DateTimeImmutable('-2 hours'));
        $task->setNextRunAt(new \DateTimeImmutable('-5 minutes'));
        $this->taskRepository->save($task);
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $data['data']['tasks']);
    }

    public function testExcludesInactiveTasks(): void
    {
        $task = $this->makeTask(false);
        $this->taskRepository->save($task);
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame([], $data['data']['tasks']);
    }

    public function testResponseIncludesExpectedFields(): void
    {
        $task = $this->makeTask();
        $task->setConversationTitlePrefix('[Ember] Morning');
        $this->taskRepository->save($task);
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $t = $data['data']['tasks'][0];
        $this->assertArrayHasKey('id', $t);
        $this->assertArrayHasKey('name', $t);
        $this->assertArrayHasKey('cron_expression', $t);
        $this->assertArrayHasKey('execute_prompt', $t);
        $this->assertArrayHasKey('conversation_title_prefix', $t);
        $this->assertArrayHasKey('is_active', $t);
        $this->assertSame('[Ember] Morning', $t['conversation_title_prefix']);
    }

    public function testWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request('GET', self::ENDPOINT);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
