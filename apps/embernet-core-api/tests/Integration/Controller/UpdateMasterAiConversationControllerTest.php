<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class UpdateMasterAiConversationControllerTest extends WebTestCase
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

    // --- PATCH /title ---

    public function testPatchTitleUpdatesTitleInDatabaseAndReturnsOk(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $id = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . $id . '/title',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => 'My new title']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($id, $data['data']['conversation_id']);

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($id));
        $this->assertSame('My new title', $found->getTitle());
    }

    public function testPatchTitleWithNullClearsExistingTitle(): void
    {
        $conversation = new MasterAiConversation();
        $conversation->setTitle('Old title');
        $this->conversationRepository->save($conversation);
        $id = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . $id . '/title',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => null]),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($id));
        $this->assertNull($found->getTitle());
    }

    public function testPatchTitleWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/title',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => 'New title']),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testPatchTitleWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/title',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => 'New title']),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    // --- PATCH /summary ---

    public function testPatchSummaryUpdatesSummaryAndSetsUpdatedAt(): void
    {
        $conversation = new MasterAiConversation();
        $this->conversationRepository->save($conversation);
        $id = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $before = new \DateTimeImmutable('@' . time());

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . $id . '/summary',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'This conversation is about temperature.']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertSame($id, $data['data']['conversation_id']);

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($id));
        $this->assertSame('This conversation is about temperature.', $found->getSummary());
        $this->assertNotNull($found->getSummaryUpdatedAt());
        $this->assertGreaterThanOrEqual($before, $found->getSummaryUpdatedAt());
    }

    public function testPatchSummaryDoesNotAlterTitle(): void
    {
        $conversation = new MasterAiConversation();
        $conversation->setTitle('Existing title');
        $this->conversationRepository->save($conversation);
        $id = $conversation->getId()->toRfc4122();
        $this->em->clear();

        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . $id . '/summary',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'A summary.']),
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->em->clear();
        $found = $this->conversationRepository->find(Uuid::fromString($id));
        $this->assertSame('Existing title', $found->getTitle());
        $this->assertSame('A summary.', $found->getSummary());
    }

    public function testPatchSummaryWithUnknownIdReturns404(): void
    {
        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/summary',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'Some summary']),
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $data['status']);
    }

    public function testPatchSummaryWithoutAuthReturns401(): void
    {
        $client = static::getClient();
        $client->request(
            'PATCH',
            '/api/v1/master-ai/conversations/' . Uuid::v7()->toRfc4122() . '/summary',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['summary' => 'Some summary']),
        );

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
