<?php

namespace EmberNet\Hub\Controller;

use EmberNet\Hub\Contract\AgentLoopInterface;
use EmberNet\Hub\Contract\AiContextBuilderInterface;
use EmberNet\Hub\Service\MasterAiMessageService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

class ChatController extends AbstractController
{
    public function __construct(
    )
    {
    }
    #[Route(path: '/api/v1/chat', name: 'client_chat', methods: ['POST'])]
    public function __invoke(
    Request $request,
    AiContextBuilderInterface $aiContextService,
    MasterAiMessageService $aiMessageService,
    AgentLoopInterface $agentLoopService,
    ): StreamedResponse {
        $body = $request->toArray();
        $conversationId = $body['conversation_id'] ?? null;
        $message = $body['message'] ?? null;

        $context = $aiContextService->buildContext($conversationId, $message);
        $aiMessageService->persistUserMessage($conversationId, $message);

        return new StreamedResponse(function () use ($agentLoopService, $context, $conversationId) {
            set_time_limit(0);

            $agentLoopService->run(
                $context,
                $conversationId,
                onToken: function (string $token) {
                    echo "event: token\n";
                    echo "data: " . json_encode(['token' => $token]) . "\n\n";
                    ob_flush();
                    flush();
                },
                onDone: function (string $conversationId, array $usage) {
                    echo "event: done\n";
                    echo "data: " . json_encode(['conversationId' => $conversationId, 'usage' => $usage]) . "\n\n";
                    ob_flush();
                    flush();
                }
            );
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
