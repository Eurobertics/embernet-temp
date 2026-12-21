<?php

declare(strict_types=1);

namespace EmberNet\Auth\Controller;

use EmberNet\Auth\Repository\RefreshTokenRepository;
use EmberNet\Auth\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class RefreshController extends AbstractController
{
    #[Route(path: '/api/v1/refresh', name: 'client_token_refresh', methods: ['POST'])]
    public function __invoke(
        Request $request,
        RefreshTokenRepository $refreshTokenRepository,
        AuthService $authService
    ): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (!isset($body['refresh_token'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid request.'], 400);
        }

        $refreshToken = $refreshTokenRepository->findByTokenHash(hash('sha256', $body['refresh_token']));
        if (!$refreshToken || !$refreshToken->isValid()) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid token!'], 401);
        }

        $refreshToken->setRevokedAt(new \DateTimeImmutable());
        $refreshTokenRepository->save($refreshToken);

        $authData = $authService->createTokensForUser($refreshToken->getUser());

        return new JsonResponse(['status' => 'ok', 'data' => $authData], 200);
    }
}
