<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class UpdateConversationController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/conversations/{id}/title', name: 'conversation_update_title', methods: ['PATCH'])]
    public function __invoke(string $id, Request $request, HttpClientInterface $httpClient): JsonResponse
    {
        $body = $request->toArray();
        $title = $body['title'] ?? null;

        if (!$title) {
            return new JsonResponse(['status' => 'error', 'message' => 'Title missing'], 400);
        }

        $response = $httpClient->request(
            'PATCH',
            $this->coreApiUrl . '/api/v1/master-ai/conversations/' . $id . '/title',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type'  => 'application/json',
                ],
                'json' => ['title' => $title],
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not update title'], 500);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
