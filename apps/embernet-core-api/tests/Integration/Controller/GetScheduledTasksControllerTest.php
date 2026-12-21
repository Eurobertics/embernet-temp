<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetScheduledTasksControllerTest extends WebTestCase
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

    private function makeTask(string $name = 'test_task', bool $active = true): EmberScheduledTask
    {
        $task = new EmberScheduledTask();
        $task->setName($name);
        $task->setCronExpression('0 7 * * *');
        $task->setExecutePrompt('Do something.');
        $task->setIsActive($active);
        return $task;
    }

    public function testGetAllTasksReturnsEmptyList(): void
    {
        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame([], $data['data']['tasks']);
    }

    public function testGetAllTasksReturnsSavedTasks(): void
    {
        $task = $this->makeTask('morning_briefing');
        $task->setDescription('Morning task description.');
        $task->setConversationTitlePrefix('[Ember] Morning');
        $this->taskRepository->save($task);
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(1, $data['data']['tasks']);

        $t = $data['data']['tasks'][0];
        $this->assertSame('morning_briefing', $t['name']);
        $this->assertSame('Morning task description.', $t['description']);
        $this->assertSame('0 7 * * *', $t['cron_expression']);
        $this->assertSame('[Ember] Morning', $t['conversation_title_prefix']);
        $this->assertTrue($t['is_active']);
        $this->assertArrayHasKey('id', $t);
        $this->assertArrayHasKey('created_at', $t);
        $this->assertArrayHasKey('updated_at', $t);
    }

    public function testGetActiveFilterReturnsOnlyActiveTasks(): void
    {
        $this->taskRepository->save($this->makeTask('active_task', true));
        $this->taskRepository->save($this->makeTask('inactive_task', false));
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT . '?active=true', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $data['data']['tasks']);
        $this->assertSame('active_task', $data['data']['tasks'][0]['name']);
    }

    public function testGetInactiveFilterReturnsOnlyInactiveTasks(): void
    {
        $this->taskRepository->save($this->makeTask('active_task', true));
        $this->taskRepository->save($this->makeTask('inactive_task', false));
        $this->em->clear();

        $client = static::getClient();
        $client->request('GET', self::ENDPOINT . '?active=false', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN]);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $data['data']['tasks']);
        $this->assertSame('inactive_task', $data['data']['tasks'][0]['name']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request('GET', self::ENDPOINT);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
