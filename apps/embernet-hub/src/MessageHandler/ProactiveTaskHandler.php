<?php

namespace EmberNet\Hub\MessageHandler;

use Cron\CronExpression;
use EmberNet\Hub\Contract\AgentLoopInterface;
use EmberNet\Hub\Contract\AiContextBuilderInterface;
use EmberNet\Hub\Http\HubHttpClient;
use EmberNet\Hub\Message\CheckProactiveTasksMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ProactiveTaskHandler
{
    public function __construct(
        private HubHttpClient $hubHttpClient,
        private AgentLoopInterface $agentLoop,
        private AiContextBuilderInterface $aiContextService,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(CheckProactiveTasksMessage $message): void
    {
        $data = $this->hubHttpClient->buildApiRequest('GET', 'api/v1/scheduled-tasks/due');
        $tasks = $data['tasks'] ?? [];

        foreach ($tasks as $task) {
            try {
                $this->runTask($task);
            } catch (\Throwable $e) {
                $this->logger->error('ProactiveTaskHandler: task failed', [
                    'task_id'   => $task['id'] ?? 'unknown',
                    'task_name' => $task['name'] ?? 'unknown',
                    'error'     => $e->getMessage(),
                ]);
            }
        }
    }

    private function runTask(array $task): void
    {
        $title = '[Ember] ' . ($task['conversation_title_prefix'] ?? $task['name']);

        $conversationResult = $this->hubHttpClient->buildApiRequest(
            'POST',
            'api/v1/master-ai/conversations',
            [],
            json_encode(['title' => $title])
        );
        $conversationId = $conversationResult['conversationId'];

        $context = $this->aiContextService->buildProactiveContext($conversationId, $task['execute_prompt']);

        $this->agentLoop->run(
            $context,
            $conversationId,
            fn(string $token) => null,
            fn(string $cid, array $usage) => null,
        );

        $now = new \DateTimeImmutable();
        $nextRunAt = $this->calculateNextRunAt($task['cron_expression']);

        $this->hubHttpClient->buildApiRequest(
            'PATCH',
            'api/v1/scheduled-tasks/' . $task['id'],
            [],
            json_encode([
                'last_run_at' => $now->format(\DateTimeInterface::ATOM),
                'next_run_at' => $nextRunAt->format(\DateTimeInterface::ATOM),
            ])
        );
    }

    private function calculateNextRunAt(string $cronExpression): \DateTimeImmutable
    {
        $cron = new CronExpression($cronExpression);
        return \DateTimeImmutable::createFromMutable($cron->getNextRunDate());
    }
}
