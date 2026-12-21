<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Repository\MasterAiConversationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

class GetMasterAiConversationList extends AbstractController
{
    #[Route(path: '/api/v1/master-ai/conversations/list', name: 'conversations_list', methods: ['GET'])]
    public function __invoke(
        MasterAiConversationRepository $conversationReposository,
        SerializerInterface $serializer
    ): JsonResponse
    {
        $conversations = $conversationReposository->findAllOrdered();
        $data = $serializer->serialize(['status' => 'ok', 'data' => ['conversations' => $conversations]], 'json');

        return new JsonResponse($data, 200, [], true);
    }
}
