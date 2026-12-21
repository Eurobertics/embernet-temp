<?php

namespace EmberNet\Hub\Tests\Unit\Controller;

use EmberNet\Hub\Contract\AgentLoopInterface;
use EmberNet\Hub\Contract\AiContextBuilderInterface;
use EmberNet\Hub\Controller\ChatController;
use EmberNet\Hub\Service\MasterAiMessageService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatControllerTest extends TestCase
{
    private AiContextBuilderInterface&Stub $contextService;
    private MasterAiMessageService&Stub $messageService;
    private AgentLoopInterface&Stub $agentLoop;
    private ChatController $controller;

    protected function setUp(): void
    {
        $this->contextService = $this->createStub(AiContextBuilderInterface::class);
        $this->messageService = $this->createStub(MasterAiMessageService::class);
        $this->agentLoop      = $this->createStub(AgentLoopInterface::class);
        $this->controller     = new ChatController();
    }

    public function testInvoke_ReturnsStreamedResponse(): void
    {
        $response = $this->invokeController('conv-123', 'Hello');

        $this->assertInstanceOf(StreamedResponse::class, $response);
    }

    public function testInvoke_StreamedResponse_HasTextEventStreamContentType(): void
    {
        $response = $this->invokeController('conv-123', 'Hello');

        $this->assertSame('text/event-stream', $response->headers->get('Content-Type'));
    }

    public function testInvoke_StreamedResponse_HasNoCacheHeader(): void
    {
        $response = $this->invokeController('conv-123', 'Hello');

        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
    }

    public function testInvoke_StreamedResponse_DisablesProxyBuffering(): void
    {
        $response = $this->invokeController('conv-123', 'Hello');

        $this->assertSame('no', $response->headers->get('X-Accel-Buffering'));
    }

    public function testInvoke_BuildsContextWithConversationIdAndMessage(): void
    {
        $this->contextService = $this->createMock(AiContextBuilderInterface::class);
        $this->contextService->expects($this->once())
            ->method('buildContext')
            ->with('conv-456', 'What is the sensor status?')
            ->willReturn([]);

        $this->captureOutput($this->invokeController('conv-456', 'What is the sensor status?'));
    }

    public function testInvoke_PersistsUserMessageBeforeStreaming(): void
    {
        $this->contextService->method('buildContext')->willReturn([]);

        $this->messageService = $this->createMock(MasterAiMessageService::class);
        $this->messageService->expects($this->once())
            ->method('persistUserMessage')
            ->with('conv-123', 'Hello EmberNet');

        $this->captureOutput($this->invokeController('conv-123', 'Hello EmberNet'));
    }

    public function testInvoke_RunsAgentLoopWithContextAndConversationId(): void
    {
        $context = ['model' => 'gpt-4o', 'stream' => true, 'input' => []];
        $this->contextService->method('buildContext')->willReturn($context);

        $this->agentLoop = $this->createMock(AgentLoopInterface::class);
        $this->agentLoop->expects($this->once())
            ->method('run')
            ->with($context, 'conv-123', $this->isCallable(), $this->isCallable());

        $this->captureOutput($this->invokeController('conv-123', 'Hi'));
    }

    public function testInvoke_OnTokenCallback_EmitsTokenSseEvent(): void
    {
        $this->contextService->method('buildContext')->willReturn([]);
        $this->agentLoop->method('run')->willReturnCallback(
            function (array $ctx, string $cid, callable $onToken, callable $onDone): void {
                $onToken('Hello');
            }
        );

        $output = $this->captureOutput($this->invokeController('conv-123', 'Hi'));

        $this->assertStringContainsString("event: token\n", $output);
        $this->assertStringContainsString('"token":"Hello"', $output);
    }

    public function testInvoke_OnTokenCallback_MultipleTokens_EmitsEachAsSeparateEvent(): void
    {
        $this->contextService->method('buildContext')->willReturn([]);
        $this->agentLoop->method('run')->willReturnCallback(
            function (array $ctx, string $cid, callable $onToken, callable $onDone): void {
                $onToken('Hello');
                $onToken(' World');
            }
        );

        $output = $this->captureOutput($this->invokeController('conv-123', 'Hi'));

        $this->assertSame(2, substr_count($output, 'event: token'));
        $this->assertStringContainsString('"token":"Hello"', $output);
        $this->assertStringContainsString('"token":" World"', $output);
    }

    public function testInvoke_OnDoneCallback_EmitsDoneSseEventWithConversationId(): void
    {
        $this->contextService->method('buildContext')->willReturn([]);
        $this->agentLoop->method('run')->willReturnCallback(
            function (array $ctx, string $cid, callable $onToken, callable $onDone): void {
                $onDone($cid, ['input_tokens' => 10, 'output_tokens' => 5, 'total_tokens' => 15, 'cached_tokens' => 0, 'reasoning_tokens' => 0]);
            }
        );

        $output = $this->captureOutput($this->invokeController('conv-123', 'Hi'));

        $this->assertStringContainsString("event: done\n", $output);
        $doneData = $this->extractSseEventData($output, 'done');
        $this->assertNotNull($doneData);
        $this->assertSame('conv-123', $doneData['conversationId']);
    }

    public function testInvoke_OnDoneCallback_EmitsUsageData(): void
    {
        $this->contextService->method('buildContext')->willReturn([]);
        $this->agentLoop->method('run')->willReturnCallback(
            function (array $ctx, string $cid, callable $onToken, callable $onDone): void {
                $onDone($cid, ['input_tokens' => 100, 'output_tokens' => 50, 'total_tokens' => 150, 'cached_tokens' => 10, 'reasoning_tokens' => 5]);
            }
        );

        $output = $this->captureOutput($this->invokeController('conv-123', 'Hi'));

        $doneData = $this->extractSseEventData($output, 'done');
        $this->assertNotNull($doneData);
        $this->assertArrayHasKey('usage', $doneData);
        $this->assertSame(100, $doneData['usage']['input_tokens']);
        $this->assertSame(50, $doneData['usage']['output_tokens']);
        $this->assertSame(150, $doneData['usage']['total_tokens']);
        $this->assertSame(10, $doneData['usage']['cached_tokens']);
        $this->assertSame(5, $doneData['usage']['reasoning_tokens']);
    }

    private function invokeController(string $conversationId, string $message): StreamedResponse
    {
        $request = Request::create(
            '/api/v1/chat',
            'POST',
            [], [], [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['conversation_id' => $conversationId, 'message' => $message])
        );

        return ($this->controller)($request, $this->contextService, $this->messageService, $this->agentLoop);
    }

    private function captureOutput(StreamedResponse $response): string
    {
        ob_start();
        ob_start();
        $response->sendContent();
        ob_end_flush();
        return ob_get_clean() ?: '';
    }

    private function extractSseEventData(string $output, string $eventName): ?array
    {
        $pattern = '/event: ' . preg_quote($eventName, '/') . '\ndata: (.+)/';
        if (preg_match($pattern, $output, $matches)) {
            return json_decode($matches[1], true);
        }
        return null;
    }
}
