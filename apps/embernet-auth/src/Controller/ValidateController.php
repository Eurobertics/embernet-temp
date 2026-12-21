<?php

declare(strict_types=1);

namespace EmberNet\Auth\Controller;

use EmberNet\Auth\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class ValidateController extends AbstractController
{
    #[Route(path: '/api/v1/validate', name: 'client_token_validate', methods: ['POST'])]
    public function __invoke(
        Request $request,
        AuthService $authService
    ): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (!isset($body['access_token'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid request.'], 400);
        }

        if (!$authService->validateToken($body['access_token'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Token invalid or expired.'], 401);
        }

        return new JsonResponse(['status' => 'ok', 'data' => ['access_token' => $body['access_token']]], 200);
    }
}
