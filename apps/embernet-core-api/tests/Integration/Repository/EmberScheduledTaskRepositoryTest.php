<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

class EmberScheduledTaskRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private EmberScheduledTaskRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(EmberScheduledTaskRepository::class);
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

    public function testSavePersistsTask(): void
    {
        $task = $this->makeTask();
        $this->repository->save($task);
        $savedId = $task->getId();

        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertNotNull($found);
        $this->assertSame('test_task', $found->getName());
        $this->assertSame('0 7 * * *', $found->getCronExpression());
        $this->assertSame('Do something.', $found->getExecutePrompt());
        $this->assertTrue($found->isActive());
        $this->assertNotNull($found->getCreatedAt());
        $this->assertNotNull($found->getUpdatedAt());
    }

    public function testSavePersistsOptionalFields(): void
    {
        $task = $this->makeTask();
        $task->setDescription('A description.');
        $task->setConversationTitlePrefix('[Ember] Morning');
        $this->repository->save($task);
        $savedId = $task->getId();

        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertSame('A description.', $found->getDescription());
        $this->assertSame('[Ember] Morning', $found->getConversationTitlePrefix());
    }

    public function testFindReturnsNullForUnknownUuid(): void
    {
        $this->assertNull($this->repository->find(Uuid::v7()));
    }

    public function testFindAllTasksReturnsAll(): void
    {
        $this->repository->save($this->makeTask('task_a', true));
        $this->repository->save($this->makeTask('task_b', false));
        $this->em->clear();

        $results = $this->repository->findAllTasks();
        $this->assertCount(2, $results);
    }

    public function testFindAllTasksFilterByActive(): void
    {
        $this->repository->save($this->makeTask('active_task', true));
        $this->repository->save($this->makeTask('inactive_task', false));
        $this->em->clear();

        $active = $this->repository->findAllTasks(true);
        $this->assertCount(1, $active);
        $this->assertSame('active_task', $active[0]->getName());

        $inactive = $this->repository->findAllTasks(false);
        $this->assertCount(1, $inactive);
        $this->assertSame('inactive_task', $inactive[0]->getName());
    }

    public function testFindDueIncludesTaskWithNullNextRunAt(): void
    {
        $task = $this->makeTask();
        $this->repository->save($task);
        $this->em->clear();

        $due = $this->repository->findDue();
        $this->assertCount(1, $due);
    }

    public function testFindDueReturnsTasksWithPastNextRunAt(): void
    {
        $task = $this->makeTask();
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('-1 minute'));
        $this->repository->save($task);
        $this->em->clear();

        $due = $this->repository->findDue();
        $this->assertCount(1, $due);
    }

    public function testFindDueExcludesTasksWithFutureNextRunAt(): void
    {
        $task = $this->makeTask();
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $task->setNextRunAt(new \DateTimeImmutable('+1 hour'));
        $this->repository->save($task);
        $this->em->clear();

        $due = $this->repository->findDue();
        $this->assertCount(0, $due);
    }

    public function testFindDueExcludesInactiveTasks(): void
    {
        $task = $this->makeTask('inactive', false);
        $this->repository->save($task);
        $this->em->clear();

        $due = $this->repository->findDue();
        $this->assertCount(0, $due);
    }

    public function testFindDueIncludesTaskWithNullNextRunAtRegardlessOfLastRunAt(): void
    {
        $task = $this->makeTask();
        $task->setLastRunAt(new \DateTimeImmutable('-1 hour'));
        $this->repository->save($task);
        $this->em->clear();

        $due = $this->repository->findDue();
        $this->assertCount(1, $due);
    }

    public function testRemoveDeletesTask(): void
    {
        $task = $this->makeTask();
        $this->repository->save($task);
        $savedId = $task->getId();
        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertNotNull($found);

        $this->repository->remove($found);
        $this->em->clear();

        $this->assertNull($this->repository->find($savedId));
    }
}
