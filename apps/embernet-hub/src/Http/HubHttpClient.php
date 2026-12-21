<?php

namespace EmberNet\Hub\Http;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class HubHttpClient
{

    public function __construct(
        private string $authToken,
        private string $coreApiUrl,
        private HttpClientInterface $httpClient
    )
    {
    }

    public function buildApiRequest(string $method, string $uri, array $params = [], ?string $body = null): array
    {
        $urlParams = '';
        if(count($params) > 0) {
            $urlParams = "?".http_build_query($params);
        }

        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . trim($this->authToken),
                'Content-Type' => "application/json"
            ]
        ];
        if($body !== null) {
            $options['json'] = json_decode($body, true);
        }

        $response = $this->httpClient->request(
            $method,
            rtrim($this->coreApiUrl, '/').'/'.ltrim($uri, '/').$urlParams,
            $options
        );

        $content = json_decode($response->getContent(false), true);
        if ($response->getStatusCode() !== 200 || $content['status'] !== 'ok') {
            throw new \RuntimeException("Error got bad response from EmberNet-Core-API: ".$content['message'] ?? 'no message');
        }

        return !empty($content['data']) ? $content['data'] : [];
    }
}
