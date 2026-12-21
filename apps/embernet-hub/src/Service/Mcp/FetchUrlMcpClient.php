<?php

namespace EmberNet\Hub\Service\Mcp;

use EmberNet\Hub\Contract\McpClientInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FetchUrlMcpClient implements McpClientInterface
{
    private const MAX_LENGTH = 8000;

    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function execute(array $arguments, array $definition): array
    {
        $url = $arguments['url'] ?? throw new \RuntimeException('Missing url argument');

        $response = $this->httpClient->request('GET', $url, [
            'headers' => [
                'User-Agent' => 'EmberNet/1.0',
                'Accept'     => 'text/html,application/xhtml+xml,text/plain',
            ],
            'max_redirects' => 5,
        ]);

        $content = $response->getContent();
        $mimeType = $response->getHeaders()['content-type'][0] ?? '';

        // HTML bereinigen — nur Text für Ember
        if (str_contains($mimeType, 'text/html')) {
            $content = $this->extractText($content);
        }

        // Token-Schutz — nicht den kompletten Seiteninhalt an OpenAI schicken
        if (mb_strlen($content) > self::MAX_LENGTH) {
            $content = mb_substr($content, 0, self::MAX_LENGTH) . '... [truncated]';
        }

        return [
            'url'     => $url,
            'content' => $content,
        ];
    }

    private function extractText(string $html): string
    {
        // Script und Style entfernen
        $html = preg_replace('/<script[^>]*>.*?<\/script>/si', '', $html);
        $html = preg_replace('/<style[^>]*>.*?<\/style>/si', '', $html);
        // Tags entfernen, Whitespace normalisieren
        $text = strip_tags($html);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
