<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GetMessagesController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/conversations/{conversationId}/messages', name: 'conversation_messages', methods: ['GET'])]
    public function get(Request $request, string $conversationId, HttpClientInterface $httpClient): JsonResponse
    {
        $limit = $request->query->getInt('limit', 1000);
        $response = $httpClient->request(
            'GET',
            $this->coreApiUrl . '/api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                ],
                'query' => [
                    'limit' => $limit
                ]
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not load messages'], 500);
        }

        return new JsonResponse(json_decode($response->getContent(), true));
    }
}
