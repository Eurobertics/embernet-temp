<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class GetScheduledTaskControllerTest extends WebTestCase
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
        $task->setName('single_task');
        $task->setCronExpression('0 7 * * *');
        $task->setExecutePrompt('Fetch the data.');
        $task->setDescription('A single task.');
        $this->taskRepository->save($task);
        $this->em->clear();
        return $task;
    }

    public function testGetSingleTaskReturnsCorrectData(): void
    {
        $task = $this->createTask();
        $taskId = $task->getId()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($taskId, $data['data']['id']);
        $this->assertSame('single_task', $data['data']['name']);
        $this->assertSame('0 7 * * *', $data['data']['cron_expression']);
        $this->assertSame('Fetch the data.', $data['data']['execute_prompt']);
        $this->assertSame('A single task.', $data['data']['description']);
        $this->assertTrue($data['data']['is_active']);
    }

    public function testGetWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/scheduled-tasks/' . Uuid::v7()->toRfc4122(),
            [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $task = $this->createTask();

        $client = static::getClient();
        $client->request('GET', '/api/v1/scheduled-tasks/' . $task->getId()->toRfc4122());

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
