<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Uid\Uuid;

class GetMasterAiConversation extends AbstractController
{
    #[Route(path: "/api/v1/master-ai/conversations/{id}/messages", name: 'get_master_ai_messages', methods: ['GET'])]
    public function __invoke(
        string $id,
        Request $request,
        MasterAiConversationRepository $conversationRepository,
        MasterAiMessageRepository $messageRepository,
        SerializerInterface $serializer
    ): JsonResponse
    {
        $uuid = Uuid::fromString($id);
        $messageLimit = $request->query->getInt('limit', 20);
        $conversation = $conversationRepository->find($uuid);
        if(!$conversation) {
            return new JsonResponse(['status' => 'error', 'message' => 'Converstion with UUID ' . $id . ' not found!'], 404);
        }

        $messages = $messageRepository->findByConversationId($uuid, $messageLimit);
        $data = $serializer->serialize(['status' => 'ok', 'data' => ['conversation' => $conversation, 'messages' => $messages]], 'json');

        return new JsonResponse($data, 200, [], true);
    }
}
