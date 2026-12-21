<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GetStatsController extends AbstractController
{
    public function __construct(
        private string $coreApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/stats', name: 'stats', methods: ['GET'])]
    public function get(HttpClientInterface $httpClient): JsonResponse
    {
        $response = $httpClient->request(
            'GET',
            $this->coreApiUrl . '/api/v1/master-ai/stats',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                ]
            ]
        );

        if ($response->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Could not load stats'], 500);
        }

        return new JsonResponse(json_decode($response->getContent(), true));
    }
}
