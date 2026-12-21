<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class DeleteScheduledTaskControllerTest extends WebTestCase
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
        $task->setName('task_to_delete');
        $task->setCronExpression('0 7 * * *');
        $task->setExecutePrompt('Prompt.');
        $this->taskRepository->save($task);
        $this->em->clear();
        return $task;
    }

    public function testDeleteRemovesTaskAndReturnsOk(): void
    {
        $task = $this->createTask();
        $taskId = $task->getId()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'DELETE',
            '/api/v1/scheduled-tasks/' . $taskId,
            [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($taskId, $data['data']['id']);

        $this->em->clear();
        $this->assertNull($this->taskRepository->find(Uuid::fromString($taskId)));
    }

    public function testDeleteWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'DELETE',
            '/api/v1/scheduled-tasks/' . Uuid::v7()->toRfc4122(),
            [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testDeleteWithoutAuthReturns401(): void
    {
        $task = $this->createTask();

        $client = static::getClient();
        $client->request('DELETE', '/api/v1/scheduled-tasks/' . $task->getId()->toRfc4122());

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
