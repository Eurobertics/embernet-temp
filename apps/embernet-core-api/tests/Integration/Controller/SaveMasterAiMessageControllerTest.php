<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Enum\AiRole;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class SaveMasterAiMessageControllerTest extends WebTestCase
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

    public function testPostSavesMessageAndReturnsOk(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'user', 'content' => 'What is the temperature?']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);

        $this->em->clear();
        $messages = $this->messageRepository->findByConversationId($conversationId);
        $this->assertCount(1, $messages);
        $this->assertSame('What is the temperature?', $messages[0]->getContent());
        $this->assertSame(AiRole::User, $messages[0]->getRole());
    }

    public function testPostWithAssistantRoleSavesCorrectRole(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'assistant', 'content' => 'The temperature is 21.5°C.']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $messages = $this->messageRepository->findByConversationId($conversationId);
        $this->assertCount(1, $messages);
        $this->assertSame(AiRole::Assistant, $messages[0]->getRole());
        $this->assertSame('The temperature is 21.5°C.', $messages[0]->getContent());
    }

    public function testPostMissingRoleReturns400(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['content' => 'Missing role']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testPostMissingContentReturns400(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'user']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testPostInvalidRoleReturns400(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'invalid-role', 'content' => 'Some content']),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testPostToNonExistentConversationReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'user', 'content' => 'Hello']),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testPostWithUsageSavesTokenCounts(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'role' => 'assistant',
                'content' => 'Usage test response.',
                'usage' => [
                    'input_tokens' => 10,
                    'output_tokens' => 20,
                    'total_tokens' => 30,
                    'cached_tokens' => 5,
                    'reasoning_tokens' => 2,
                ],
            ]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $messages = $this->messageRepository->findByConversationId($conversationId);
        $this->assertCount(1, $messages);
        $this->assertSame(10, $messages[0]->getInputTokens());
        $this->assertSame(20, $messages[0]->getOutputTokens());
        $this->assertSame(30, $messages[0]->getTotalTokens());
        $this->assertSame(5, $messages[0]->getCachedTokens());
        $this->assertSame(2, $messages[0]->getReasoningTokens());
    }

    public function testPostWithToolCallRoleSavesMessage(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'tool_call', 'content' => '{"tool": "get_temperature"}']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $messages = $this->messageRepository->findByConversationId($conversationId);
        $this->assertCount(1, $messages);
        $this->assertSame(AiRole::ToolCall, $messages[0]->getRole());
        $this->assertSame('{"tool": "get_temperature"}', $messages[0]->getContent());
    }

    public function testPostWithToolResultRoleSavesMessage(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . $conversationId->toRfc4122() . '/messages',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['role' => 'tool_result', 'content' => '22.5']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $messages = $this->messageRepository->findByConversationId($conversationId);
        $this->assertCount(1, $messages);
        $this->assertSame(AiRole::ToolResult, $messages[0]->getRole());
        $this->assertSame('22.5', $messages[0]->getContent());
    }

    public function testPostWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/messages',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'user', 'content' => 'Hello']),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
