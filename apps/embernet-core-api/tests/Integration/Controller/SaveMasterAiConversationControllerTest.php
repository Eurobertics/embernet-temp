<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class SaveMasterAiConversationControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    private EntityManagerInterface $em;
    private MasterAiConversationRepository $conversationRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->conversationRepository = $container->get(MasterAiConversationRepository::class);
    }

    public function testPostWithoutConversationIdCreatesNewConversation(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('conversationId', $data['data']);

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($data['data']['conversationId']));
        $this->assertNotNull($found);
    }

    public function testPostWithExistingConversationIdReturnsExistingId(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $existingId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['conversation_id' => $existingId]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($existingId, $data['data']['conversationId']);
    }

    public function testPostWithNewExternalIdCreatesConversationWithThatId(): void
    {
        $externalId = Uuid::v7()->toRfc4122();

        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['conversation_id' => $externalId]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($externalId, $data['data']['conversationId']);

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($externalId));
        $this->assertNotNull($found);
    }

    public function testPostWithTitleCreatesConversationWithTitle(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => '[Ember] Morning Briefing']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('conversationId', $data['data']);

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($data['data']['conversationId']));
        $this->assertNotNull($found);
        $this->assertSame('[Ember] Morning Briefing', $found->getTitle());
    }

    public function testPostWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'POST',
            '/api/v1/master-ai/conversations',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([]),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
