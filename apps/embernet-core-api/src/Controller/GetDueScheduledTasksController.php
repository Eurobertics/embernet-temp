<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class GetDueScheduledTasksController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks/due', name: 'get_due_scheduled_tasks', methods: ['GET'], priority: 1)]
    public function __invoke(
        EmberScheduledTaskRepository $taskRepository,
    ): JsonResponse {
        $tasks = $taskRepository->findDue();

        $data = array_map(static fn ($task) => [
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
        ], $tasks);

        return new JsonResponse(['status' => 'ok', 'data' => ['tasks' => $data]]);
    }
}
