<?php

namespace EmberNet\Core\Controller;

use Cron\CronExpression;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class UpdateScheduledTaskController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks/{id}', name: 'update_scheduled_task', methods: ['PUT'])]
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

        if (empty($body['name'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Field "name" is required.'], 400);
        }
        if (empty($body['cron_expression'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Field "cron_expression" is required.'], 400);
        }
        if (empty($body['execute_prompt'])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Field "execute_prompt" is required.'], 400);
        }

        $task->setName($body['name']);
        $task->setCronExpression($body['cron_expression']);
        $task->setExecutePrompt($body['execute_prompt']);
        $task->setDescription($body['description'] ?? null);
        $task->setConversationTitlePrefix($body['conversation_title_prefix'] ?? null);
        $task->setIsActive(isset($body['is_active']) ? (bool) $body['is_active'] : true);
        $task->setNextRunAt($this->calculateNextRunAt($body['cron_expression']));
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
