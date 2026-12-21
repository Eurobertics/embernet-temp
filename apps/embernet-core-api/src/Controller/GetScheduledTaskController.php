<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class GetScheduledTaskController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks/{id}', name: 'get_scheduled_task', methods: ['GET'])]
    public function __invoke(
        string $id,
        EmberScheduledTaskRepository $taskRepository,
    ): JsonResponse {
        $task = $taskRepository->find(Uuid::fromString($id));

        if ($task === null) {
            return new JsonResponse(['status' => 'error', 'message' => 'Task not found.'], 404);
        }

        return new JsonResponse(['status' => 'ok', 'data' => [
            'id'                       => $task->getId()->toRfc4122(),
            'name'                     => $task->getName(),
            'description'              => $task->getDescription(),
            'cron_expression'          => $task->getCronExpression(),
            'execute_prompt'           => $task->getExecutePrompt(),
            'conversation_title_prefix' => $task->getConversationTitlePrefix(),
            'is_active'                => $task->isActive(),
            'last_run_at'              => $task->getLastRunAt()?->format(\DateTimeInterface::ATOM),
            'next_run_at'              => $task->getNextRunAt()?->format(\DateTimeInterface::ATOM),
            'created_at'               => $task->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updated_at'               => $task->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        ]]);
    }
}
