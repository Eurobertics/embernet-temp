<?php

namespace EmberNet\Hub\Tests\Unit\Service;

use EmberNet\Hub\Enum\AiRole;
use EmberNet\Hub\Http\HubHttpClient;
use EmberNet\Hub\Service\MasterAiMessageService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MasterAiMessageServiceTest extends TestCase
{
    private HubHttpClient&MockObject $hubHttpClient;
    private MasterAiMessageService $service;

    protected function setUp(): void
    {
        $this->hubHttpClient = $this->createMock(HubHttpClient::class);
        $this->service = new MasterAiMessageService($this->hubHttpClient);
    }

    public function testPersistUserMessage_CallsPostOnCorrectEndpoint(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with('POST', 'api/v1/master-ai/conversations/conv-abc/messages', $this->anything(), $this->anything());

        $this->service->persistUserMessage('conv-abc', 'Hello world');
    }

    public function testPersistUserMessage_SendsUserRoleInPayload(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return $data['role'] === AiRole::User->value;
                })
            );

        $this->service->persistUserMessage('conv-abc', 'Hello world');
    }

    public function testPersistUserMessage_SendsMessageContentInPayload(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return $data['content'] === 'Hello world';
                })
            );

        $this->service->persistUserMessage('conv-abc', 'Hello world');
    }

    public function testPersistAssistantMessage_CallsPostOnCorrectEndpoint(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with('POST', 'api/v1/master-ai/conversations/conv-xyz/messages', $this->anything(), $this->anything());

        $this->service->persistAssistantMessage('conv-xyz', 'AI response', []);
    }

    public function testPersistAssistantMessage_SendsAssistantRoleInPayload(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return $data['role'] === AiRole::Assistant->value;
                })
            );

        $this->service->persistAssistantMessage('conv-xyz', 'AI response', []);
    }

    public function testPersistAssistantMessage_SendsMessageContentInPayload(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return $data['content'] === 'The AI said this.';
                })
            );

        $this->service->persistAssistantMessage('conv-xyz', 'The AI said this.', []);
    }

    public function testPersistAssistantMessage_IncludesTokenUsageInPayload(): void
    {
        $usage = [
            'input_tokens' => 100,
            'output_tokens' => 50,
            'total_tokens' => 150,
            'cached_tokens' => 5,
            'reasoning_tokens' => 0,
        ];

        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) use ($usage) {
                    $data = json_decode($body, true);
                    return $data['usage'] === $usage;
                })
            );

        $this->service->persistAssistantMessage('conv-xyz', 'Response', $usage);
    }

    public function testPersistAssistantMessage_WithEmptyUsage_StillIncludesUsageKey(): void
    {
        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return array_key_exists('usage', $data);
                })
            );

        $this->service->persistAssistantMessage('conv-xyz', 'Response', []);
    }

    public function testPersistUserMessage_ConversationIdIsEmbeddedInUri(): void
    {
        $conversationId = 'specific-conv-999';

        $this->hubHttpClient->expects($this->once())
            ->method('buildApiRequest')
            ->with(
                $this->anything(),
                $this->callback(fn(string $uri) => str_contains($uri, $conversationId)),
                $this->anything(),
                $this->anything()
            );

        $this->service->persistUserMessage($conversationId, 'Test message');
    }
}
