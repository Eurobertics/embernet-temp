<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ChatController extends AbstractController
{
    #[Route(path: '/chat', name: 'chat_index')]
    public function __invoke(): Response
    {
        return $this->render('chat/index.html.twig');
    }
}
