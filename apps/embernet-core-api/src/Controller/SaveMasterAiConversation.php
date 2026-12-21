<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class SaveMasterAiConversation extends AbstractController
{
    #[Route(path: "/api/v1/master-ai/conversations", name: 'save_master_ai_conversation', methods: ['POST'])]
    public function __invoke(
        Request $request,
        MasterAiConversationRepository $conversationRepository,
    ): JsonResponse
    {
        $body = $request->toArray();
        $externalId = $body['conversation_id'] ?? null;
        if ($externalId) {
            $existing = $conversationRepository->find(Uuid::fromString($externalId));
            if ($existing) {
                return new JsonResponse([
                    'status' => 'ok',
                    'data' => ['conversationId' => $existing->getId()->toString()]
                ]);
            }
        }
        $newConversation = new MasterAiConversation(
            $externalId ? Uuid::fromString($externalId) : null
        );

        if (!empty($body['title'])) {
            $newConversation->setTitle($body['title']);
        }

        $conversationRepository->save($newConversation);

        return new JsonResponse(['status' => 'ok', 'data' => ['conversationId' => $newConversation->getId()->toString()]]);
    }
}
