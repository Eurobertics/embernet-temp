<?php

namespace EmberNet\Core\Controller;

use Cron\CronExpression;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class PatchScheduledTaskController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks/{id}', name: 'patch_scheduled_task', methods: ['PATCH'])]
    public function __invoke(
        string $id,
        Request $request,
        EmberScheduledTaskRepository $taskRepository,
    ): JsonResponse {
        $task = $taskRepository->find(Uuid::fromString($id));

        if ($task === null) {
            return new JsonResponse(['status' => 'error', 'message' => 'Task not found.'], 404);
        }

        $body = $request->toArray();

        if (array_key_exists('name', $body)) {
            $task->setName($body['name']);
        }
        if (array_key_exists('cron_expression', $body)) {
            $task->setCronExpression($body['cron_expression']);
            if (!array_key_exists('next_run_at', $body)) {
                $task->setNextRunAt($this->calculateNextRunAt($body['cron_expression']));
            }
        }
        if (array_key_exists('execute_prompt', $body)) {
            $task->setExecutePrompt($body['execute_prompt']);
        }
        if (array_key_exists('description', $body)) {
            $task->setDescription($body['description']);
        }
        if (array_key_exists('conversation_title_prefix', $body)) {
            $task->setConversationTitlePrefix($body['conversation_title_prefix']);
        }
        if (array_key_exists('is_active', $body)) {
            $task->setIsActive((bool) $body['is_active']);
        }
        if (array_key_exists('last_run_at', $body)) {
            $task->setLastRunAt($body['last_run_at'] !== null ? new \DateTimeImmutable($body['last_run_at']) : null);
        }
        if (array_key_exists('next_run_at', $body)) {
            $task->setNextRunAt($body['next_run_at'] !== null ? new \DateTimeImmutable($body['next_run_at']) : null);
        }

        $task->setUpdatedAt(new \DateTimeImmutable());
        $taskRepository->save($task);

        return new JsonResponse(['status' => 'ok']);
    }

    private function calculateNextRunAt(string $cronExpression): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromMutable(
            (new CronExpression($cronExpression))->getNextRunDate()
        );
    }
}
