<?php

namespace EmberNet\Hub\Service;

use EmberNet\Hub\Contract\AgentLoopInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AgentLoopService implements AgentLoopInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private ToolDispatchService $toolDispatchService,
        private ToolDefinitionService $toolDefinitionService,
        private MasterAiMessageService $aiMessageService,
        private string $openAiApiKey,
        private string $openAiEndpoint,
    ) {}

    /**
     * @param callable $onToken  fn(string $token): void
     * @param callable $onDone   fn(string $conversationId, array $usage): void
     */
    public function run(
        array $context,
        string $conversationId,
        callable $onToken,
        callable $onDone
    ): void {
        $input = $context['input'];
        $fullText = '';
        $usage = [];

        try {
            while (true) {
                $context['input'] = $input;
                $response = $this->requestOpenAi($context);

                $toolCalls = [];
                $currentToolCall = null;
                $buffer = '';
                $currentEvent = '';

                foreach ($this->httpClient->stream($response) as $chunk) {
                    if ($chunk->isTimeout()) {
                        continue;
                    }

                    $buffer .= $chunk->getContent();

                    while (($pos = strpos($buffer, "\n")) !== false) {
                        $line = trim(substr($buffer, 0, $pos));
                        $buffer = substr($buffer, $pos + 1);

                        if ($line === '') {
                            continue;
                        }

                        if (str_starts_with($line, 'event:')) {
                            $currentEvent = trim(str_replace('event:', '', $line));
                            continue;
                        }

                        if (!str_starts_with($line, 'data:')) {
                            continue;
                        }

                        $data = json_decode(trim(str_replace('data:', '', $line)), true);

                        // Text-Token an Client durchstreamen
                        if ($currentEvent === 'response.output_text.delta') {
                            $token = $data['delta'];
                            $fullText .= $token;
                            ($onToken)($token);
                        }

                        // Neues Output-Item — name und call_id hier holen
                        if ($currentEvent === 'response.output_item.added') {
                            if (isset($data['item']['type']) && $data['item']['type'] === 'function_call') {
                                $currentToolCall = [
                                    'item_id'       => $data['item']['id'],
                                    'call_id'       => $data['item']['call_id'],
                                    'name'          => $data['item']['name'],
                                    'arguments_raw' => '',
                                ];
                            }
                        }

                        // delta — per item_id zuordnen, arguments sammeln
                        if ($currentEvent === 'response.function_call_arguments.delta') {
                            if ($currentToolCall !== null && $currentToolCall['item_id'] === $data['item_id']) {
                                $currentToolCall['arguments_raw'] .= $data['delta'];
                            }
                        }

                        // done — finale arguments setzen und speichern
                        if ($currentEvent === 'response.function_call_arguments.done') {
                            if ($currentToolCall !== null && $currentToolCall['item_id'] === $data['item_id']) {
                                $currentToolCall['arguments_raw'] = $data['arguments'];
                                $toolCalls[]                      = $currentToolCall;
                                $currentToolCall                  = null;
                            }
                        }

                        // Response abgeschlossen
                        if ($currentEvent === 'response.completed') {
                            $usage = [
                                'input_tokens'     => $data['response']['usage']['input_tokens'] ?? null,
                                'output_tokens'    => $data['response']['usage']['output_tokens'] ?? null,
                                'total_tokens'     => $data['response']['usage']['total_tokens'] ?? null,
                                'cached_tokens'    => $data['response']['usage']['input_tokens_details']['cached_tokens'] ?? null,
                                'reasoning_tokens' => $data['response']['usage']['output_tokens_details']['reasoning_tokens'] ?? null,
                            ];
                        }
                    }
                }

                // Keine Tool-Calls → Loop beenden
                if (empty($toolCalls)) {
                    $this->aiMessageService->persistAssistantMessage($conversationId, $fullText, $usage);
                    ($onDone)($conversationId, $usage);
                    break;
                }

                // Tool-Calls ausführen und Input erweitern
                foreach ($toolCalls as $toolCall) {
                    $arguments = json_decode($toolCall['arguments_raw'], true) ?? [];

                    // Tool-Call als Message persistieren
                    $this->aiMessageService->persistToolCallMessage(
                        $conversationId,
                        $toolCall['name'],
                        $toolCall['call_id'],
                        $arguments
                    );

                    // Tool ausführen
                    try {
                        $result = $this->toolDispatchService->dispatch(
                            $toolCall['name'],
                            $arguments,
                            $this->toolDefinitionService
                        );
                    } catch (\Throwable $e) {
                        $result = ['error' => $e->getMessage()];
                    }

                    // Tool-Result als Message persistieren
                    $this->aiMessageService->persistToolResultMessage(
                        $conversationId,
                        $toolCall['call_id'],
                        $result
                    );

                    // Input für nächsten OpenAI-Request erweitern
                    $input[] = [
                        'type'      => 'function_call',
                        'call_id'   => $toolCall['call_id'],
                        'name'      => $toolCall['name'],
                        'arguments' => $toolCall['arguments_raw'],
                    ];
                    $input[] = [
                        'type'    => 'function_call_output',
                        'call_id' => $toolCall['call_id'],
                        'output'  => json_encode($result),
                    ];
                }

                // Text für nächsten Durchlauf zurücksetzen
                $fullText = '';
            }
        } catch (\Throwable $e) {
            ($onToken)('Fehler: ' . $e->getMessage());
            ($onDone)($conversationId, []);
        }
    }

    private function requestOpenAi(array $context): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        $response = $this->httpClient->request('POST', $this->openAiEndpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->openAiApiKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'text/event-stream',
            ],
            'json'   => $context,
            'buffer' => false,
        ]);

        if ($response->getStatusCode() !== 200) {
            $error = json_decode($response->getContent(false), true);
            $message = $error['error']['message'] ?? 'Unknown OpenAI error';
            throw new \RuntimeException($message);
        }

        return $response;
    }
}
