<?php

declare(strict_types=1);

namespace EmberNet\Auth\Controller;

use EmberNet\Auth\Exception\AuthenticationException;
use EmberNet\Auth\Repository\UserRepository;
use EmberNet\Auth\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class LoginController extends AbstractController
{
    #[Route(path: '/api/v1/login', name: 'user_login', methods: ['POST'])]
    public function __invoke(
        Request $request,
        UserRepository $userRepository,
        AuthService $authService
    ): JsonResponse
    {
        $body = json_decode($request->getContent(), true);

        if (!isset($body['username'], $body['password'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid request.'], 400);
        }

        $username = $body['username'];
        $password = $body['password'];

        $userEntity = $userRepository->findByUsername($username);
        if (!$userEntity) {
            return new JsonResponse(['status' => 'error', 'message' => 'Login error!'], 401);
        }

        try {
            $authService->setUserToAuthenticate($userEntity, $password);
            $authData = $authService->authenticate();

            return new JsonResponse(['status' => 'ok', 'data' => $authData]);
        } catch (AuthenticationException $e) {
            return new JsonResponse(['status' => 'error', 'message' => $e->getMessage()], 401);
        }
    }
}
