<?php

declare(strict_types=1);

namespace EmberNet\Auth\Controller;

use EmberNet\Auth\Entity\RevokedToken;
use EmberNet\Auth\Repository\RefreshTokenRepository;
use EmberNet\Auth\Repository\RevokedTokenRepository;
use EmberNet\Auth\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class LogoutController extends AbstractController
{
    #[Route(path: '/api/v1/logout', name: 'client_logout', methods: ['POST'])]
    public function __invoke(
        Request $request,
        RevokedTokenRepository $revokedTokenRepository,
        RefreshTokenRepository $refreshTokenRepository,
        AuthService $authService
    ): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (!isset($body['access_token'], $body['refresh_token'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid request.'], 400);
        }

        try {
            $refreshToken = $refreshTokenRepository->findByTokenHash(hash('sha256', $body['refresh_token']));
            if (!$refreshToken) {
                return new JsonResponse(['status' => 'error', 'message' => 'Invalid refresh token.'], 401);
            }

            $refreshToken->setRevokedAt(new \DateTimeImmutable());
            $refreshTokenRepository->save($refreshToken);

            $revokedToken = new RevokedToken();
            $revokedToken->setTokenHash(hash('sha256', $body['access_token']));
            $revokedToken->setExpiresAt($authService->getJwtExpiresAt($body['access_token']));
            $revokedTokenRepository->save($revokedToken);

            return new JsonResponse(['status' => 'ok', 'data' => []], 200);
        } catch (\Throwable $e) {
            return new JsonResponse(['status' => 'error', 'message' => 'Server error.'], 500);
        }
    }
}
