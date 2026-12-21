<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

class MasterAiConversationRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private MasterAiConversationRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(MasterAiConversationRepository::class);
    }

    public function testSavePersistsConversation(): void
    {
        $conversation = new MasterAiConversation();
        $this->repository->save($conversation);
        $savedId = $conversation->getId();

        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertNotNull($found);
        $this->assertEquals($savedId, $found->getId());
        $this->assertNotNull($found->getCreatedAt());
        $this->assertNotNull($found->getUpdatedAt());
    }

    public function testFindReturnsNullForUnknownUuid(): void
    {
        $result = $this->repository->find(Uuid::v7());
        $this->assertNull($result);
    }

    public function testSaveWithExternalIdKeepsGivenId(): void
    {
        $externalId = Uuid::v7();
        $conversation = new MasterAiConversation($externalId);
        $this->repository->save($conversation);

        $this->em->clear();

        $found = $this->repository->find($externalId);
        $this->assertNotNull($found);
        $this->assertEquals($externalId->toRfc4122(), $found->getId()->toRfc4122());
    }

    public function testSaveWithTitlePersistsTitle(): void
    {
        $conversation = new MasterAiConversation();
        $conversation->setTitle('My Test Conversation');
        $this->repository->save($conversation);
        $savedId = $conversation->getId();

        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertSame('My Test Conversation', $found->getTitle());
    }

    public function testSaveWithSummaryPersistsSummary(): void
    {
        $conversation = new MasterAiConversation();
        $conversation->setSummary('This is a summary.');
        $conversation->setSummaryUpdatedAt(new \DateTimeImmutable('2026-04-10T12:00:00+00:00'));
        $this->repository->save($conversation);
        $savedId = $conversation->getId();

        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertSame('This is a summary.', $found->getSummary());
        $this->assertNotNull($found->getSummaryUpdatedAt());
    }

    public function testFindAllOrderedReturnsConversationsDescendingByDefault(): void
    {
        $oldest = new MasterAiConversation();
        $oldest->setCreatedAt(new \DateTimeImmutable('2026-01-01T10:00:00+00:00'));
        $this->repository->save($oldest);

        $newest = new MasterAiConversation();
        $newest->setCreatedAt(new \DateTimeImmutable('2026-01-03T10:00:00+00:00'));
        $this->repository->save($newest);

        $middle = new MasterAiConversation();
        $middle->setCreatedAt(new \DateTimeImmutable('2026-01-02T10:00:00+00:00'));
        $this->repository->save($middle);

        $this->em->clear();

        $results = $this->repository->findAllOrdered();
        $this->assertCount(3, $results);
        $this->assertEquals($newest->getId(), $results[0]->getId());
        $this->assertEquals($middle->getId(), $results[1]->getId());
        $this->assertEquals($oldest->getId(), $results[2]->getId());
    }

    public function testFindAllOrderedRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->repository->save(new MasterAiConversation());
        }
        $this->em->clear();

        $results = $this->repository->findAllOrdered('DESC', 3);
        $this->assertCount(3, $results);
    }

    public function testRemoveDeletesConversationFromDatabase(): void
    {
        $conversation = new MasterAiConversation();
        $this->repository->save($conversation);
        $savedId = $conversation->getId();
        $this->em->clear();

        $found = $this->repository->find($savedId);
        $this->assertNotNull($found);

        $this->repository->remove($found);
        $this->em->clear();

        $this->assertNull($this->repository->find($savedId));
    }
}
