<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\MasterAiConversationRepository;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class GetMasterAiStatsController extends AbstractController
{
    #[Route(path: '/api/v1/master-ai/stats', name: 'get_master_ai_stats', methods: ['GET'])]
    public function __invoke(
        MasterAiConversationRepository $conversationRepository,
        MasterAiMessageRepository $messageRepository,
    ): JsonResponse
    {
        return new JsonResponse([
            'status' => 'ok',
            'data' => [
                'conversations' => [
                    'count' => $conversationRepository->countAll(),
                ],
                'tokens' => $messageRepository->getTokenStats(),
            ],
        ]);
    }
}
