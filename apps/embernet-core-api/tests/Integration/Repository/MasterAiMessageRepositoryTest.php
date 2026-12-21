<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Entity\MasterAiMessage;
use EmberNet\Core\Enum\AiRole;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

class MasterAiMessageRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private MasterAiMessageRepository $messageRepository;
    private MasterAiConversationRepository $conversationRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->messageRepository = static::getContainer()->get(MasterAiMessageRepository::class);
        $this->conversationRepository = static::getContainer()->get(MasterAiConversationRepository::class);
    }

    public function testSavePersistsMessage(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $message = new MasterAiMessage($conversation, AiRole::User, 'Hello Ember!');
        $this->messageRepository->save($message);

        $this->em->clear();

        $results = $this->messageRepository->findByConversationId($conversation->getId());
        $this->assertCount(1, $results);
        $this->assertSame('Hello Ember!', $results[0]->getContent());
        $this->assertSame(AiRole::User, $results[0]->getRole());
        $this->assertNotNull($results[0]->getCreatedAt());
    }

    public function testFindByConversationIdReturnsOnlyMessagesForThatConversation(): void
    {
        $convA = new MasterAiConversation();
        $convB = new MasterAiConversation();
        $this->conversationRepository->save($convA);
        $this->conversationRepository->save($convB);

        $this->messageRepository->save(new MasterAiMessage($convA, AiRole::User, 'Message for A'));
        $this->messageRepository->save(new MasterAiMessage($convB, AiRole::Assistant, 'Message for B'));

        $this->em->clear();

        $results = $this->messageRepository->findByConversationId($convA->getId());
        $this->assertCount(1, $results);
        $this->assertSame('Message for A', $results[0]->getContent());
    }

    public function testFindByConversationIdRespectsLimit(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        for ($i = 0; $i < 5; $i++) {
            $this->em->persist(new MasterAiMessage($conversation, AiRole::User, "Message $i"));
        }
        $this->em->flush();
        $this->em->clear();

        $results = $this->messageRepository->findByConversationId($conversation->getId(), 3);
        $this->assertCount(3, $results);
    }

    public function testFindByConversationIdReturnsEmptyForUnknownConversation(): void
    {
        $results = $this->messageRepository->findByConversationId(Uuid::v7());
        $this->assertSame([], $results);
    }

    public function testSavePersistsTokenFields(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $message = new MasterAiMessage(
            $conversation,
            AiRole::Assistant,
            'Token test',
            42,
            17,
            59,
            3,
            7
        );
        $this->messageRepository->save($message);

        $this->em->clear();

        $results = $this->messageRepository->findByConversationId($conversation->getId());
        $this->assertCount(1, $results);
        $this->assertSame(42, $results[0]->getInputTokens());
        $this->assertSame(17, $results[0]->getOutputTokens());
        $this->assertSame(59, $results[0]->getTotalTokens());
        $this->assertSame(3, $results[0]->getCachedTokens());
        $this->assertSame(7, $results[0]->getReasoningTokens());
    }

    public function testFindByConversationIdOrdersByCreatedAtAsc(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $msgA = new MasterAiMessage($conversation, AiRole::User, 'First');
        $msgA->setCreatedAt(new \DateTimeImmutable('2026-04-16T10:00:00+00:00'));
        $msgB = new MasterAiMessage($conversation, AiRole::Assistant, 'Second');
        $msgB->setCreatedAt(new \DateTimeImmutable('2026-04-16T11:00:00+00:00'));

        $this->em->persist($msgB);
        $this->em->persist($msgA);
        $this->em->flush();
        $this->em->clear();

        $results = $this->messageRepository->findByConversationId($conversation->getId());
        $this->assertSame('First', $results[0]->getContent());
        $this->assertSame('Second', $results[1]->getContent());
    }
}
