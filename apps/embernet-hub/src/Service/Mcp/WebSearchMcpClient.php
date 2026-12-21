<?php

namespace EmberNet\Hub\Service\Mcp;

use EmberNet\Hub\Contract\McpClientInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WebSearchMcpClient implements McpClientInterface
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function execute(array $arguments, array $definition): array
    {
        $response = $this->httpClient->request(
            $definition['method'],
            $definition['url'],
            [
                'headers' => [
                    'X-Subscription-Token' => $definition['auth']['token'],
                    'Accept'               => 'application/json',
                ],
                'query' => [
                    'q'           => $arguments['query'],
                    'count'       => 5,
                    'search_lang' => 'de',
                    'country'     => 'de',
                ]
            ]
        );

        $data = $response->toArray();

        // Nur das Relevante zurückgeben — nicht den kompletten Response-Blob
        return array_map(fn($result) => [
            'title'       => $result['title'] ?? '',
            'url'         => $result['url'] ?? '',
            'description' => $result['description'] ?? '',
        ], $data['web']['results'] ?? []);
    }
}
