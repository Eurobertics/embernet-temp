<?php

namespace EmberNet\Chat\WebClient\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IndexController extends AbstractController
{

    #[Route(path: '/', name: 'root')]
    public function __invoke()
    {
        return $this->redirectToRoute('chat_index');
    }
}
