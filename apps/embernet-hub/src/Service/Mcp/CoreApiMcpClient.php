<?php

namespace EmberNet\Hub\Service\Mcp;

use EmberNet\Hub\Contract\McpClientInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CoreApiMcpClient implements McpClientInterface
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function execute(array $arguments, array $definition): array
    {
        $method = strtoupper($definition['method']);
        $url = $this->interpolateUrl($definition['url'], $arguments);

        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . $definition['auth']['token'],
                'Content-Type' => 'application/json',
            ],
        ];

        if ($method === 'GET') {
            // Filter empty values for query params (GET)
            $options['query'] = array_filter($arguments, fn($v) => $v !== null && $v !== '');
        } elseif (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            // Keep null values in body — controllers use array_key_exists for partial updates
            $options['json'] = $arguments;
        }
        // DELETE: no body

        $response = $this->httpClient->request($method, $url, $options);

        return $response->toArray();
    }

    private function interpolateUrl(string $url, array &$arguments): string
    {
        return preg_replace_callback('/\{(\w+)\}/', function (array $matches) use (&$arguments): string {
            $key = $matches[1];
            $value = $arguments[$key] ?? $matches[0];
            unset($arguments[$key]);
            return (string) $value;
        }, $url);
    }
}
