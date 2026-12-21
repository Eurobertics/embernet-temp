<?php

namespace EmberNet\Hub\Service;

use EmberNet\Hub\Enum\AiRole;
use EmberNet\Hub\Http\HubHttpClient;

class MasterAiMessageService
{
    public function __construct(
        private HubHttpClient $hubHttpClient
    )
    {
    }

    public function persistUserMessage(string $conversationId, string $message): void
    {
        $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            json_encode(['content' => $message, 'role' => AiRole::User->value])
        );
    }

    public function persistAssistantMessage(string $conversationId, string $message, array $usage): void
    {
        $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            json_encode(['content' => $message, 'role' => AiRole::Assistant->value, 'usage' => $usage])
        );
    }

    public function persistToolCallMessage(
    string $conversationId,
    string $toolName,
    string $callId,
    array $arguments
    ): void {
        $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            json_encode([
                'role'    => AiRole::ToolCall->value,
                'content' => json_encode([
                    'name'      => $toolName,
                    'call_id'   => $callId,
                    'arguments' => $arguments,
                ]),
            ])
        );
    }

    public function persistToolResultMessage(
        string $conversationId,
        string $callId,
        array $result
    ): void {
        $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations/' . $conversationId . '/messages',
            [],
            json_encode([
                'role'    => AiRole::ToolResult->value,
                'content' => json_encode([
                    'call_id' => $callId,
                    'result'  => $result,
                ]),
            ])
        );
    }
}
