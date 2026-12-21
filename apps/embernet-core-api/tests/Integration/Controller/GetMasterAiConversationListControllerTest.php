<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetMasterAiConversationListControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';
    private const ENDPOINT = '/api/v1/master-ai/conversations/list';

    private EntityManagerInterface $em;
    private MasterAiConversationRepository $conversationRepository;

    protected function setUp(): void
    {
        static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->conversationRepository = $container->get(MasterAiConversationRepository::class);
    }

    public function testGetReturnsEmptyListWhenNoConversationsExist(): void
    {
        $client = static::getClient();
        $client->request(
            'GET',
            self::ENDPOINT,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('conversations', $data['data']);
        $this->assertCount(0, $data['data']['conversations']);
    }

    public function testGetReturnsSingleConversation(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            self::ENDPOINT,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(1, $data['data']['conversations']);
        $this->assertArrayHasKey('id', $data['data']['conversations'][0]);
        $this->assertSame($conversation->getId()->toRfc4122(), $data['data']['conversations'][0]['id']);
    }

    public function testGetReturnsAllConversations(): void
    {
        $conversationA = new MasterAiConversation();
        $conversationB = new MasterAiConversation();
        $conversationC = new MasterAiConversation();
        $this->conversationRepository->save($conversationA);
        $this->conversationRepository->save($conversationB);
        $this->conversationRepository->save($conversationC);
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            self::ENDPOINT,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertCount(3, $data['data']['conversations']);
    }

    public function testGetReturnsConversationFields(): void
    {
        $conversation = new MasterAiConversation();
        $conversation->setTitle('Test Conversation');
        $conversation->setSummary('A brief summary');
        $this->conversationRepository->save($conversation);
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'GET',
            self::ENDPOINT,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $data = json_decode($client->getResponse()->getContent(), true);
        $item = $data['data']['conversations'][0];

        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('title', $item);
        $this->assertArrayHasKey('createdAt', $item);
        $this->assertArrayHasKey('updatedAt', $item);
        $this->assertSame('Test Conversation', $item['title']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request('GET', self::ENDPOINT);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
