<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Entity\MasterAiMessage;
use EmberNet\Core\Enum\AiRole;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class GetMasterAiConversationControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;
    private MasterAiConversationRepository $conversationRepository;
    private MasterAiMessageRepository $messageRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->conversationRepository = $container->get(MasterAiConversationRepository::class);
        $this->messageRepository = $container->get(MasterAiMessageRepository::class);
    }

    public function testGetReturnsConversationAndMessages(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $this->em->persist(new MasterAiMessage($conversation, AiRole::User, 'Hello'));
        $this->em->persist(new MasterAiMessage($conversation, AiRole::Assistant, 'Hi there!'));
        $this->em->flush();

        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('conversation', $data['data']);
        $this->assertArrayHasKey('messages', $data['data']);
        $this->assertCount(2, $data['data']['messages']);
    }

    public function testGetNonExistentConversationReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/messages',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testGetRespectsLimitQueryParam(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        for ($i = 0; $i < 5; $i++) {
            $this->em->persist(new MasterAiMessage($conversation, AiRole::User, "Message $i"));
        }
        $this->em->flush();

        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . $conversationId . '/messages?limit=2',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(2, $data['data']['messages']);
    }

    public function testGetConversationWithNoMessagesReturnsEmptyMessageArray(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(0, $data['data']['messages']);
    }

    public function testGetReturnsMessagesWithCorrectContentAndRole(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $this->em->persist(new MasterAiMessage($conversation, AiRole::User, 'What is the temperature?'));
        $this->em->persist(new MasterAiMessage($conversation, AiRole::Assistant, 'It is 21.5°C.'));
        $this->em->flush();

        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        $messages = $data['data']['messages'];

        $this->assertSame('What is the temperature?', $messages[0]['content']);
        $this->assertSame('user', $messages[0]['role']);
        $this->assertSame('It is 21.5°C.', $messages[1]['content']);
        $this->assertSame('assistant', $messages[1]['role']);
    }

    public function testGetReturnsMessagesOrderedByCreatedAtAsc(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);

        $msgA = new MasterAiMessage($conversation, AiRole::User, 'First message');
        $msgA->setCreatedAt(new \DateTimeImmutable('2026-04-16T10:00:00+00:00'));
        $msgB = new MasterAiMessage($conversation, AiRole::Assistant, 'Second message');
        $msgB->setCreatedAt(new \DateTimeImmutable('2026-04-16T11:00:00+00:00'));

        // Persist in reverse order to verify sorting, not insertion order
        $this->em->persist($msgB);
        $this->em->persist($msgA);
        $this->em->flush();

        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        $messages = $data['data']['messages'];

        $this->assertSame('First message', $messages[0]['content']);
        $this->assertSame('Second message', $messages[1]['content']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/messages',
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
