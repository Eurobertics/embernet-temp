<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class DeleteMasterAiConversationControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';
    private const ENDPOINT = '/api/v1/master-ai/conversation';

    private EntityManagerInterface $em;
    private MasterAiConversationRepository $conversationRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->conversationRepository = $container->get(MasterAiConversationRepository::class);
    }

    public function testDeleteRemovesConversationAndReturnsOk(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $conversationId = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'DELETE',
            self::ENDPOINT,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['conversation_id' => $conversationId]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($conversationId, $data['data']['conversation_id']);

        $this->em->clear();
        $this->assertNull($this->conversationRepository->find(Uuid::fromString($conversationId)));
    }

    public function testDeleteWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'DELETE',
            self::ENDPOINT,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['conversation_id' => Uuid::v7()->toRfc4122()]),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testDeleteWithMissingConversationIdReturns400(): void
    {
        $client = static::getClient();
        $client->request(
            'DELETE',
            self::ENDPOINT,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([]),
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testDeleteWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'DELETE',
            self::ENDPOINT,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['conversation_id' => Uuid::v7()->toRfc4122()]),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
