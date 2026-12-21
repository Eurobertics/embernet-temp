<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\MasterAiMessage;
use EmberNet\Core\Enum\AiRole;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class SaveMasterAiMessage extends AbstractController
{
    #[Route(path: "/api/v1/master-ai/conversations/{id}/messages", name: 'save_master_ai_messages', methods: ['POST'])]
    public function __invoke(
        string $id,
        MasterAiConversationRepository $conversationRepository,
        MasterAiMessageRepository $messageRepository,
        Request $request
    ): JsonResponse
    {
        $uuid = Uuid::fromString($id);

        $body = json_decode($request->getContent(), true);
        $usage = $body['usage'] ?? null;
        $role = AiRole::tryFrom($body['role'] ?? '');
        $content = $body['content'] ?? null;

        if(!$role || !$content) {
            return new JsonResponse(['status' => 'error', 'message' => 'Conversation message incomplete, missing fields!'], 400);
        }

        $conversation = $conversationRepository->find($uuid);
        if(!$conversation) {
            return new JsonResponse(['status' => 'error', 'message' => 'Converstion with UUID ' . $id . ' not found!'], 404);
        }

        $newMessage = new MasterAiMessage(
            $conversation,
            $role,
            $content,
            $usage['input_tokens'] ?? null,
            $usage['output_tokens'] ?? null,
            $usage['total_tokens'] ?? null,
            $usage['cached_tokens'] ?? null,
            $usage['reasoning_tokens'] ?? null
        );
        $messageRepository->save($newMessage);

        return new JsonResponse(['status' => 'ok']);
    }
}
