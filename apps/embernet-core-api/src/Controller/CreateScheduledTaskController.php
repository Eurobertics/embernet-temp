<?php

namespace EmberNet\Core\Controller;

use Cron\CronExpression;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class CreateScheduledTaskController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks', name: 'create_scheduled_task', methods: ['POST'])]
    public function __invoke(
        Request $request,
        EmberScheduledTaskRepository $taskRepository,
    ): JsonResponse {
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

        $task = new EmberScheduledTask();
        $task->setName($body['name']);
        $task->setCronExpression($body['cron_expression']);
        $task->setExecutePrompt($body['execute_prompt']);
        $task->setDescription($body['description'] ?? null);
        $task->setConversationTitlePrefix($body['conversation_title_prefix'] ?? null);
        $task->setNextRunAt($this->calculateNextRunAt($body['cron_expression']));

        if (isset($body['is_active'])) {
            $task->setIsActive((bool) $body['is_active']);
        }

        $taskRepository->save($task);

        return new JsonResponse(['status' => 'ok', 'data' => ['id' => $task->getId()->toRfc4122()]], 201);
    }

    private function calculateNextRunAt(string $cronExpression): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromMutable(
            (new CronExpression($cronExpression))->getNextRunDate()
        );
    }
}
