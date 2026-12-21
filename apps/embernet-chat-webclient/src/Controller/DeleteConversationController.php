<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DeleteConversationController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/conversations/{id}', name: 'conversation_delete', methods: ['DELETE'])]
    public function __invoke(string $id, HttpClientInterface $httpClient): JsonResponse
    {
        $response = $httpClient->request(
            'DELETE',
            $this->coreApiUrl . '/api/v1/master-ai/conversation',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type'  => 'application/json',
                ],
                'json' => ['conversation_id' => $id],
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not delete conversation'], 500);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
