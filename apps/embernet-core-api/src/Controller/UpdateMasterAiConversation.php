<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class UpdateMasterAiConversation extends AbstractController
{
    #[Route(path: "/api/v1/master-ai/conversations/{id}/title", name: 'update_conversation_title', methods: ['PATCH'])]
    public function updateTitle(
        string $id,
        Request $request,
        MasterAiConversationRepository $conversationRepository,
    ): JsonResponse
    {
        $body = $request->toArray();
        $title = $body['title'] ?? null;

        /** @var MasterAiConversation $conv */
        $conv = $conversationRepository->find(Uuid::fromString($id));
        if (!$conv) {
            return new JsonResponse(['status' => 'error', 'message' => 'Conversation ' . $id . ' not found!'], 404);
        }

        $conv->setTitle($title);
        $conversationRepository->save($conv);
        return new JsonResponse(['status' => 'ok', 'data' => ['conversation_id' => $id]], 200);
    }

    #[Route(path: "/api/v1/master-ai/conversations/{id}/summary", name: 'update_conversation_summary', methods: ['PATCH'])]
    public function updateSummary(
        string $id,
        Request $request,
        MasterAiConversationRepository $conversationRepository,
    ): JsonResponse
    {
        $body = $request->toArray();
        $summary = $body['summary'] ?? null;

        /** @var MasterAiConversation $conv */
        $conv = $conversationRepository->find(Uuid::fromString($id));
        if (!$conv) {
            return new JsonResponse(['status' => 'error', 'message' => 'Conversation ' . $id . ' not found!'], 404);
        }

        $conv->setSummary($summary);
        $conv->setSummaryUpdatedAt(new \DateTimeImmutable());
        $conversationRepository->save($conv);
        return new JsonResponse(['status' => 'ok', 'data' => ['conversation_id' => $id]], 200);
    }
}
