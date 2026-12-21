<?php

namespace EmberNet\Hub\Tests\Unit\Service;

use EmberNet\Hub\Dto\MessageDto;
use EmberNet\Hub\Enum\AiRole;
use EmberNet\Hub\Http\HubHttpClient;
use EmberNet\Hub\Service\MasterAiContextService;
use EmberNet\Hub\Service\ToolDefinitionService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

class MasterAiContextServiceTest extends TestCase
{
    private HubHttpClient&Stub $hubHttpClient;
    private ToolDefinitionService&Stub $toolDefinitionService;
    private MasterAiContextService $service;

    protected function setUp(): void
    {
        $this->hubHttpClient        = $this->createStub(HubHttpClient::class);
        $this->toolDefinitionService = $this->createStub(ToolDefinitionService::class);
        $this->service = new MasterAiContextService($this->hubHttpClient, $this->toolDefinitionService);
    }

    public function testBuildContext_ReturnsArrayWithRequiredTopLevelKeys(): void
    {
        $this->configureHubHttpClient('gpt-4o', 'You are helpful.', []);

        $result = $this->service->buildContext('conv-123', 'Hello!');

        $this->assertArrayHasKey('model', $result);
        $this->assertArrayHasKey('stream', $result);
        $this->assertArrayHasKey('input', $result);
        $this->assertArrayHasKey('tools', $result);
    }

    public function testBuildContext_ToolsComesFromToolDefinitionService(): void
    {
        $toolDef = [['type' => 'function', 'name' => 'get_sensor_data', 'description' => 'Gets sensor data']];
        $this->toolDefinitionService->method('getToolDefinitions')->willReturn($toolDef);
        $this->configureHubHttpClient('gpt-4o', 'Prompt', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $this->assertSame($toolDef, $result['tools']);
    }

    public function testBuildContext_ModelComesFromPromptEndpoint(): void
    {
        $this->configureHubHttpClient('gpt-4o-mini', 'System prompt.', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $this->assertSame('gpt-4o-mini', $result['model']);
    }

    public function testBuildContext_StreamIsAlwaysTrue(): void
    {
        $this->configureHubHttpClient('gpt-4o', 'Prompt', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $this->assertTrue($result['stream']);
    }

    public function testBuildContext_SystemPromptIsFirstInputElement(): void
    {
        $this->configureHubHttpClient('gpt-4o', 'You are the EmberNet Master AI.', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $firstElement = $result['input'][0];
        $this->assertSame('system', $firstElement['role']);
        $this->assertSame('input_text', $firstElement['content'][0]['type']);
        $this->assertSame('You are the EmberNet Master AI.', $firstElement['content'][0]['text']);
    }

    public function testBuildContext_EmptyHistory_InputContainsOnlySystemAndNewUserMessage(): void
    {
        $this->configureHubHttpClient('gpt-4o', 'System prompt', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $this->assertCount(2, $result['input']);
        $this->assertSame('system', $result['input'][0]['role']);
        $this->assertSame('user', $result['input'][1]['role']);
    }

    public function testBuildContext_NewUserMessageIsLastInputElement(): void
    {
        $history = [
            $this->makeMessage(AiRole::User, 'Previous question'),
            $this->makeMessage(AiRole::Assistant, 'Previous answer'),
        ];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'New question');

        $lastElement = end($result['input']);
        $this->assertSame('user', $lastElement['role']);
        $this->assertSame('New question', $lastElement['content'][0]['text']);
    }

    public function testBuildContext_NewUserMessage_UsesInputTextType(): void
    {
        $this->configureHubHttpClient('gpt-4o', 'Prompt', []);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $userMessage = $result['input'][1];
        $this->assertSame('input_text', $userMessage['content'][0]['type']);
    }

    public function testBuildContext_AssistantHistoryMessage_UsesOutputTextType(): void
    {
        $history = [$this->makeMessage(AiRole::Assistant, 'AI response text')];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'Follow-up');

        // input[0] = system, input[1] = assistant from history
        $assistantElement = $result['input'][1];
        $this->assertSame('assistant', $assistantElement['role']);
        $this->assertSame('output_text', $assistantElement['content'][0]['type']);
        $this->assertSame('AI response text', $assistantElement['content'][0]['text']);
    }

    public function testBuildContext_UserHistoryMessage_UsesInputTextType(): void
    {
        $history = [$this->makeMessage(AiRole::User, 'User said this')];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'New message');

        $userHistoryElement = $result['input'][1];
        $this->assertSame('user', $userHistoryElement['role']);
        $this->assertSame('input_text', $userHistoryElement['content'][0]['type']);
    }

    public function testBuildContext_SystemRoleInHistory_UsesInputTextType(): void
    {
        $history = [$this->makeMessage(AiRole::System, 'System override note')];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'Hello');

        $systemHistoryElement = $result['input'][1];
        $this->assertSame('system', $systemHistoryElement['role']);
        $this->assertSame('input_text', $systemHistoryElement['content'][0]['type']);
    }

    public function testBuildContext_HistoryMessagesPreserveOriginalOrder(): void
    {
        $history = [
            $this->makeMessage(AiRole::User, 'First'),
            $this->makeMessage(AiRole::Assistant, 'Second'),
            $this->makeMessage(AiRole::User, 'Third'),
        ];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'New');

        // input[0]=system, input[1..3]=history, input[4]=new message
        $this->assertSame('First', $result['input'][1]['content'][0]['text']);
        $this->assertSame('Second', $result['input'][2]['content'][0]['text']);
        $this->assertSame('Third', $result['input'][3]['content'][0]['text']);
        $this->assertSame('New', $result['input'][4]['content'][0]['text']);
    }

    public function testBuildContext_HistoryMessages_TotalInputCountIsSystemPlusHistoryPlusNewMessage(): void
    {
        $history = [
            $this->makeMessage(AiRole::User, 'Q1'),
            $this->makeMessage(AiRole::Assistant, 'A1'),
            $this->makeMessage(AiRole::User, 'Q2'),
        ];
        $this->configureHubHttpClient('gpt-4o', 'Prompt', $history);

        $result = $this->service->buildContext('conv-123', 'Q3');

        // 1 system + 3 history + 1 new = 5
        $this->assertCount(5, $result['input']);
    }

    public function testBuildContext_CallsEnsureConversationExistsWithConversationId(): void
    {
        $conversationId = 'test-conv-id-456';
        $called = false;

        $this->hubHttpClient->method('buildApiRequest')
            ->willReturnCallback(function (string $method, string $uri, array $params, ?string $body) use ($conversationId, &$called) {
                if ($method === 'POST' && str_contains($uri, 'conversations')) {
                    $data = json_decode($body, true);
                    if ($data['conversation_id'] === $conversationId) {
                        $called = true;
                    }
                    return [];
                }
                if ($method === 'GET' && str_contains($uri, 'context')) {
                    return ['model' => 'gpt-4o', 'base_prompt' => 'Prompt', 'proactive_preprompt' => 'Proactive preprompt.'];
                }
                return ['messages' => []];
            });

        $this->service->buildContext($conversationId, 'Hello');

        $this->assertTrue($called, 'ensureConversationExists was not called with the correct conversation ID');
    }

    /**
     * Configures the HubHttpClient mock to simulate the three API calls made by buildContext:
     * 1. GET master-ai/context → returns model + base_prompt
     * 2. POST master-ai/conversations → ensures conversation exists
     * 3. GET master-ai/conversations/{id}/messages → returns message history
     */
    private function configureHubHttpClient(string $model, string $basePrompt, array $messages): void
    {
        $messagesData = array_map(fn(MessageDto $msg) => [
            'id' => Uuid::v4()->toString(),
            'role' => $msg->role->value,
            'content' => $msg->content,
            'createdAt' => '2026-01-01T00:00:00+00:00',
        ], $messages);

        $this->hubHttpClient->method('buildApiRequest')
            ->willReturnCallback(function (string $method, string $uri) use ($model, $basePrompt, $messagesData) {
                if ($method === 'GET' && str_contains($uri, 'context')) {
                    return ['model' => $model, 'base_prompt' => $basePrompt, 'proactive_preprompt' => 'Proactive preprompt.'];
                }
                if ($method === 'POST' && str_contains($uri, 'conversations')) {
                    return [];
                }
                if ($method === 'GET' && str_contains($uri, 'messages')) {
                    return ['messages' => $messagesData];
                }
                return [];
            });
    }

    private function configureHubHttpClientForProactive(string $model, string $basePrompt, string $proactivePreprompt): void
    {
        $this->hubHttpClient->method('buildApiRequest')
            ->willReturnCallback(function (string $method, string $uri) use ($model, $basePrompt, $proactivePreprompt) {
                if ($method === 'GET' && str_contains($uri, 'context')) {
                    return ['model' => $model, 'base_prompt' => $basePrompt, 'proactive_preprompt' => $proactivePreprompt];
                }
                return [];
            });
    }

    public function testBuildProactiveContext_ReturnsArrayWithRequiredTopLevelKeys(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o', 'Base prompt.', 'Proactive instructions.');

        $result = $this->service->buildProactiveContext('conv-123', 'Check sensors.');

        $this->assertArrayHasKey('model', $result);
        $this->assertArrayHasKey('stream', $result);
        $this->assertArrayHasKey('input', $result);
        $this->assertArrayHasKey('tools', $result);
    }

    public function testBuildProactiveContext_StreamIsTrue(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o', 'Base.', 'Preprompt.');

        $result = $this->service->buildProactiveContext('conv-123', 'Check sensors.');

        $this->assertTrue($result['stream']);
    }

    public function testBuildProactiveContext_ModelComesFromContextEndpoint(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o-mini', 'Base.', 'Preprompt.');

        $result = $this->service->buildProactiveContext('conv-123', 'Check sensors.');

        $this->assertSame('gpt-4o-mini', $result['model']);
    }

    public function testBuildProactiveContext_SystemPromptCombinesPrepromptAndBasePrompt(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o', 'Base prompt text.', 'Proactive instructions.');

        $result = $this->service->buildProactiveContext('conv-123', 'Check sensors.');

        $systemText = $result['input'][0]['content'][0]['text'];
        $this->assertStringContainsString('Proactive instructions.', $systemText);
        $this->assertStringContainsString('Base prompt text.', $systemText);
        $this->assertGreaterThan(
            strpos($systemText, 'Proactive instructions.'),
            strpos($systemText, 'Base prompt text.')
        );
    }

    public function testBuildProactiveContext_ExecutePromptIsUserTurn(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o', 'Base.', 'Preprompt.');

        $result = $this->service->buildProactiveContext('conv-123', 'Check all sensors now.');

        $lastInput = end($result['input']);
        $this->assertSame('user', $lastInput['role']);
        $this->assertSame('Check all sensors now.', $lastInput['content'][0]['text']);
    }

    public function testBuildProactiveContext_InputContainsOnlySystemAndUserTurn(): void
    {
        $this->configureHubHttpClientForProactive('gpt-4o', 'Base.', 'Preprompt.');

        $result = $this->service->buildProactiveContext('conv-123', 'Run task.');

        $this->assertCount(2, $result['input']);
        $this->assertSame('system', $result['input'][0]['role']);
        $this->assertSame('user', $result['input'][1]['role']);
    }

    public function testBuildProactiveContext_DoesNotLoadMessageHistory(): void
    {
        $calledUris = [];
        $this->hubHttpClient->method('buildApiRequest')
            ->willReturnCallback(function (string $method, string $uri) use (&$calledUris) {
                $calledUris[] = $uri;
                if ($method === 'GET' && str_contains($uri, 'context')) {
                    return ['model' => 'gpt-4o', 'base_prompt' => 'Base.', 'proactive_preprompt' => 'Preprompt.'];
                }
                return [];
            });

        $this->service->buildProactiveContext('conv-123', 'Run task.');

        $historyUris = array_filter($calledUris, fn(string $u) => str_contains($u, 'messages'));
        $this->assertEmpty($historyUris, 'buildProactiveContext should not call the message history endpoint');
    }

    private function makeMessage(AiRole $role, string $content): MessageDto
    {
        return new MessageDto(Uuid::v4(), $role, $content, new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
    }
}
