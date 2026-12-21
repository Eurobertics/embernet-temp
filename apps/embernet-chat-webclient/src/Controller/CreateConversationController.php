<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CreateConversationController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/conversations/create', name: 'conversation_create', methods: ['POST'])]
    public function create(HttpClientInterface $httpClient): JsonResponse
    {
        $conversationId = Uuid::v4()->toRfc4122();

        $response = $httpClient->request(
            'POST',
            $this->coreApiUrl . '/api/v1/master-ai/conversations',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ],
                'json' => ['conversation_id' => $conversationId]
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not create conversation'], 500);
        }

        return new JsonResponse([
            'status' => 'ok',
            'data' => [
                'conversation_id' => $conversationId,
                'title' => 'Gespräch ' . (new \DateTime())->format('d.m. H:i')
            ]
        ]);
    }
}
