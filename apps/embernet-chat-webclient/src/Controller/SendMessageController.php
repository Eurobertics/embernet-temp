<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SendMessageController extends AbstractController
{
    public function __construct(
        private string $hubApiUrl,
        private string $apiToken
    ) {}

    #[Route(path: '/api/v1/chat', name: 'chat_send', methods: ['POST'])]
    public function __invoke(Request $request, HttpClientInterface $httpClient): StreamedResponse
    {
        $body = $request->toArray();

        $hubResponse = $httpClient->request(
            'POST',
            $this->hubApiUrl . '/api/v1/chat',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json',
                    'Accept' => 'text/event-stream'
                ],
                'json' => [
                    'conversation_id' => $body['conversation_id'],
                    'message' => $body['message']
                ],
                'buffer' => false
            ]
        );

        return new StreamedResponse(function() use ($httpClient, $hubResponse) {
            set_time_limit(0);

            foreach ($httpClient->stream($hubResponse) as $chunk) {
                if ($chunk->isTimeout()) continue;
                echo $chunk->getContent();
                ob_flush();
                flush();
            }

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no'
        ]);
    }
}
