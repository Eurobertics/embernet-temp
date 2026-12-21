<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class DeleteMasterAiConversation extends AbstractController
{
    #[Route(path: '/api/v1/master-ai/conversation', name: 'delete_conversation', methods: ['DELETE'])]
    public function __invoke(
        Request $request,
        MasterAiConversationRepository $conversationRepository
    ): JsonResponse
    {
        $body = $request->toArray();
        $externalId = $body['conversation_id'] ?? null;
        if ($externalId) {
            $existing = $conversationRepository->find(Uuid::fromString($externalId));
            if ($existing) {
                $conversationRepository->remove($existing);
                return new JsonResponse(['status' => 'ok', 'data' => ['conversation_id' => $existing->getId()->toString()]]);
            } else {
                return new JsonResponse(['status' => 'error', 'message' => 'Conversation ' . $externalId . ' not found!'], 404);
            }
        }

        return new JsonResponse(['status' => 'error', 'message' => 'Wrong parameter send!'], 400);
    }
}
