<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ListConversationController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/conversations', name: 'conversation_list', methods: ['GET'])]
    public function list(HttpClientInterface $httpClient): JsonResponse
    {
        $response = $httpClient->request(
            'GET',
            $this->coreApiUrl . '/api/v1/master-ai/conversations/list',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                ]
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not load conversations'], 500);
        }

        $body = json_decode($response->getContent(), true);

        return new JsonResponse([
            'status' => 'ok',
            'data' => $body['data']
        ]);
    }
}
