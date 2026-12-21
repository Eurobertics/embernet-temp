<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class DeleteScheduledTaskController extends AbstractController
{
    #[Route(path: '/api/v1/scheduled-tasks/{id}', name: 'delete_scheduled_task', methods: ['DELETE'])]
    public function __invoke(
        string $id,
        EmberScheduledTaskRepository $taskRepository,
    ): JsonResponse {
        $task = $taskRepository->find(Uuid::fromString($id));

        if ($task === null) {
            return new JsonResponse(['status' => 'error', 'message' => 'Task not found.'], 404);
        }

        $taskRepository->remove($task);

        return new JsonResponse(['status' => 'ok', 'data' => ['id' => $id]]);
    }
}
