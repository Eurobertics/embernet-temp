<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LoginController extends AbstractController
{
    public function __construct(
        private string $authApiUrl,
        private string $apiToken
    )
    {
    }

    #[Route(path: '/login', name: 'chat_login', methods: ['GET'])]
    public function loginForm(): Response
    {
        return $this->render('login.html.twig');
    }

    #[Route(path: '/api/v1/login', name: 'do_login', methods: ['POST'])]
    public function login(
        Request $request,
        HttpClientInterface $httpClient
    ): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if(!isset($body['username']) || !isset($body['password'])) {
           return new JsonResponse(['status' => 'error', 'message' => 'Invalid login data!'], 401);
        }

        $httpResponse = $httpClient->request(
            'POST',
            $this->authApiUrl . '/api/v1/login',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ],
                'json' => ['username' => $body['username'], 'password' => $body['password']]
            ]
        );
        if($httpResponse->getStatusCode() === 401) {
            return new JsonResponse(['status' => 'error', 'message' => 'Login error!'], 401);
        }
        if($httpResponse->getStatusCode() !== 200) {
            return new JsonResponse(['status' => 'error', 'message' => 'Auth service error!'], 500);
        }

        $responseBody = json_decode($httpResponse->getContent(), true);
        if(
            isset($responseBody['data']['access_token']) &&
            isset($responseBody['data']['refresh_token']) &&
            isset($responseBody['data']['expires_at'])
        ) {
            $jwt_cookie = $this->saveCookie(
                'jwt_token',
                $responseBody['data']['access_token']
            );
            $refresh_token = $this->saveCookie(
                'jwt_refresh_token',
                $responseBody['data']['refresh_token'],
                $responseBody['data']['expires_at']
            );

            $response = new JsonResponse(['status' => 'ok'], 200);
            $response->headers->setCookie($jwt_cookie);
            $response->headers->setCookie($refresh_token);
            return $response;
        }
        return new JsonResponse(['status' => 'error', 'message' => 'Unknown auth service error!'], 500);
    }

    private function saveCookie(string $name, string $value, int $expire = 0)
    {
        return Cookie::create($name)
            ->withValue($value)
            ->withExpires($expire)
            ->withHttpOnly(true)
            ->withSameSite('strict');
    }
}
