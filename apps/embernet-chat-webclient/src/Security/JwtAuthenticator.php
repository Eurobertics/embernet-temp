<?php

namespace EmberNet\Chat\WebClient\Security;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class JwtAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly RouterInterface $router,
        private readonly string $authServiceUrl,
        private string $apiToken
    ) {}

    public function supports(Request $request): ?bool
    {
        return $request->cookies->has('jwt_token') || $request->cookies->has('jwt_refresh_token');
    }

    public function authenticate(Request $request): Passport
    {
        $jwt = $request->cookies->get('jwt_token');

        if (!$jwt) {
            return $this->tryRefresh($request);
        }

        try {
            $response = $this->httpClient->request('POST', $this->authServiceUrl . '/api/v1/validate', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type'  => 'application/json'
                ],
                'json' => ['access_token' => $jwt],
            ]);

            if ($response->getStatusCode() === 200) {
                $payload  = json_decode(base64_decode(explode('.', $jwt)[1]), true);
                $roles    = $payload['roles'] ?? ['ROLE_USER'];
                $username = $payload['username'] ?? 'unknown';

                return new SelfValidatingPassport(
                    new UserBadge($username, fn() => new InMemoryUser($username, null, $roles))
                );
            }

            return $this->tryRefresh($request);

        } catch (\Exception) {
            throw new CustomUserMessageAuthenticationException('Authentication service not available!');
        }
    }

    private function tryRefresh(Request $request): Passport
    {
        $refreshToken = $request->cookies->get('jwt_refresh_token');

        if (!$refreshToken) {
            throw new CustomUserMessageAuthenticationException('No refresh token found!');
        }

        try {
            $response = $this->httpClient->request('POST', $this->authServiceUrl . '/api/v1/refresh', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type'  => 'application/json'
                ],
                'json' => ['refresh_token' => $refreshToken],
            ]);

            if ($response->getStatusCode() !== 200) {
                throw new CustomUserMessageAuthenticationException('Refresh token invalid!');
            }

            $body            = json_decode($response->getContent(), true);
            $newJwt          = $body['data']['access_token'] ?? null;
            $newRefreshToken = $body['data']['refresh_token'] ?? null;
            $expiresAt       = $body['data']['expires_at'] ?? 0;

            if (!$newJwt) {
                throw new CustomUserMessageAuthenticationException('Refresh response invalid!');
            }

            $request->attributes->set('_new_jwt', $newJwt);
            $request->attributes->set('_new_refresh_token', $newRefreshToken);
            $request->attributes->set('_new_expires_at', $expiresAt);

            $payload  = json_decode(base64_decode(explode('.', $newJwt)[1]), true);
            $roles    = $payload['roles'] ?? ['ROLE_USER'];
            $username = $payload['username'] ?? 'unknown';

            return new SelfValidatingPassport(
                new UserBadge($username, fn() => new InMemoryUser($username, null, $roles))
            );

        } catch (CustomUserMessageAuthenticationException $e) {
            throw $e;
        } catch (\Exception) {
            throw new CustomUserMessageAuthenticationException('Authentication service not available!');
        }
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $newJwt          = $request->attributes->get('_new_jwt');
        $newRefreshToken = $request->attributes->get('_new_refresh_token');
        $newExpiresAt    = $request->attributes->get('_new_expires_at', 0);

        if ($newJwt) {
            $response = new Response();
            $response->headers->setCookie(
                Cookie::create('jwt_token')
                    ->withValue($newJwt)
                    ->withHttpOnly(true)
                    ->withSameSite('strict')
            );
            $response->headers->setCookie(
                Cookie::create('jwt_refresh_token')
                    ->withValue($newRefreshToken)
                    ->withExpires($newExpiresAt)
                    ->withHttpOnly(true)
                    ->withSameSite('strict')
            );
            $response->setStatusCode(Response::HTTP_FOUND);
            $response->headers->set('Location', $request->getUri());
            return $response;
        }

        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new RedirectResponse($this->router->generate('chat_login'));
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new RedirectResponse($this->router->generate('chat_login'));
    }
}
