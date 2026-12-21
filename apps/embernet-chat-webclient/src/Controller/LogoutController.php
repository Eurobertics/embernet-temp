<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LogoutController extends AbstractController
{
    public function __construct(
        private string $authApiUrl,
        private string $apiToken
    )
    {
    }

    #[Route(path: '/api/v1/logout', name: 'do_logout', methods: ['POST'])]
    public function logout(
        Request $request,
        HttpClientInterface $httpClient): JsonResponse
    {
        $jwt = $request->cookies->get('jwt_token');
        $refresh = $request->cookies->get('jwt_refresh_token');

        // Auth-Service informieren
        $httpClient->request('POST', $this->authApiUrl . '/api/v1/logout', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json'
            ],
            'json' => ['access_token' => $jwt, 'refresh_token' => $refresh]
        ]);

        // Cookies löschen
        $response = new JsonResponse(['status' => 'ok'], 200);
        $response->headers->clearCookie('jwt_token');
        $response->headers->clearCookie('jwt_refresh_token');
        return $response;
    }
}
