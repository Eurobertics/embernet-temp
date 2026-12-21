<?php

namespace EmberNet\Ai\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class AiBackendClient
{
    private const int TIMEOUT = 1200;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $aiServiceUrl,
        private readonly string $aiModel
    ) {}

    public function chat(array $messages): string
    {
        $response = $this->httpClient->request(
            'POST',
            rtrim($this->aiServiceUrl, '/') . '/api/chat',
            [
                'timeout' => self::TIMEOUT,
                'json'    => [
                    'model'    => $this->aiModel,
                    'stream'   => false,
                    'format'   => 'json',
                    'messages' => $messages,
                ],
            ]
        );

        $content = json_decode($response->getContent(false), true);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(
                'AI backend error: ' . ($content['error'] ?? 'no message')
            );
        }

        return $content['message']['content'];
    }
}
