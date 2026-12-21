<?php

namespace EmberNet\Hub\Service;

use EmberNet\Hub\Contract\AiContextBuilderInterface;
use EmberNet\Hub\Enum\AiRole;
use EmberNet\Hub\Dto\MessageDto;
use EmberNet\Hub\Http\HubHttpClient;
use Symfony\Component\Uid\Uuid;

class MasterAiContextService implements AiContextBuilderInterface
{
    private string $conversationId;

    public function __construct(
        private HubHttpClient $hubHttpClient,
        private ToolDefinitionService $toolDefinition
    )
    {
    }

    public function buildContext(string $conversationId, string $message, int $messageHistoryLimit = 20): array
    {
        $this->conversationId = $conversationId;

        $prompt = $this->getPrompt();
        $this->ensureConversationExists();
        $messageDtoArray = $this->getMessageHistory($messageHistoryLimit);
        $messageHistory = [];
        /** @var MessageDto $oldMesssage **/
        foreach ($messageDtoArray as $oldMessage) {
        // Tool-Call und Tool-Result direkt als Input-Items ohne role
        if ($oldMessage->role === AiRole::ToolCall) {
            $content = json_decode($oldMessage->content, true);
            $messageHistory[] = [
                'type'      => 'function_call',
                'call_id'   => $content['call_id'],
                'name'      => $content['name'],
                'arguments' => json_encode($content['arguments']),
            ];
            continue;
        }

        if ($oldMessage->role === AiRole::ToolResult) {
            $content = json_decode($oldMessage->content, true);
            $messageHistory[] = [
                'type'    => 'function_call_output',
                'call_id' => $content['call_id'],
                'output'  => json_encode($content['result']),
            ];
            continue;
        }

        // Normale user/assistant Messages wie bisher
        $msgType = match($oldMessage->role) {
            AiRole::Assistant => 'output_text',
            default           => 'input_text'
        };
        $messageHistory[] = [
            'role'    => $oldMessage->role->value,
            'content' => [
                [
                    'type' => $msgType,
                    'text' => $oldMessage->content,
                ]
            ],
        ];
    }
        $messageHistory[] =  [
                'role' => AiRole::User->value,
                'content' => [
                    [
                        'type' => 'input_text',
                        'text' => $message
                    ]
                ]
            ];

        $contextArray = [
            'model' => $prompt['model'],
            'stream' => true,
            'input' => [
                [
                    'role' => AiRole::System->value,
                    'content' => [
                        [
                            'type' => 'input_text',
                            'text' => $prompt['base_prompt']
                        ]
                    ]
                ],
                ...$messageHistory
            ]
        ];

        $contextArray['tools'] = $this->toolDefinition->getToolDefinitions();

        return $contextArray;
    }

    private function getPrompt(): array
    {
        return $this->hubHttpClient->buildApiRequest(
            'GET',
            'api/v1/master-ai/context'
        );
    }

    private function ensureConversationExists(): void
    {
        $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations',
            [],
            json_encode(['conversation_id' => $this->conversationId])
        );
    }

    public function buildProactiveContext(string $conversationId, string $executePrompt): array
    {
        $prompt = $this->getPrompt();

        return [
            'model'  => $prompt['model'],
            'stream' => true,
            'input'  => [
                [
                    'role'    => AiRole::System->value,
                    'content' => [[
                        'type' => 'input_text',
                        'text' => $prompt['proactive_preprompt'] . "\n\n" . $prompt['base_prompt'],
                    ]],
                ],
                [
                    'role'    => AiRole::User->value,
                    'content' => [[
                        'type' => 'input_text',
                        'text' => $executePrompt,
                    ]],
                ],
            ],
            'tools' => $this->toolDefinition->getToolDefinitions(),
        ];
    }

    private function getMessageHistory(int $limit = 20): array
    {
        $dtoArray = [];
        $dataArray = $this->hubHttpClient->buildApiRequest(
            'GET',
            'api/v1/master-ai/conversations/' . $this->conversationId . '/messages?limit=' . $limit,
            [],
            json_encode(['conversationId' => $this->conversationId])
        );
        foreach ($dataArray['messages'] as $data) {
            $dtoArray[] = new MessageDto(
                Uuid::fromString($data['id']),
                AiRole::tryFrom($data['role']),
                $data['content'],
                new \DateTimeImmutable($data['createdAt'])
            );
        }
        return $dtoArray;
    }
}
