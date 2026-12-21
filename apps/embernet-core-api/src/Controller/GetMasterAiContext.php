<?php

namespace EmberNet\Core\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Yaml\Yaml;

#[Route(path: '/api/v1/master-ai/context', name: 'master_ai_context', methods: ['GET'])]
class GetMasterAiContext extends AbstractController
{
    private array $promptConfig;

    public function __construct(
        #[Autowire('%kernel.project_dir%')] string $projectDir
    )
    {
        $this->promptConfig = Yaml::parseFile(
            $projectDir . '/config/prompts/master_ai_prompts.yaml'
        )['master_ai_prompt'];
    }

    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok', 'data' => $this->promptConfig]);
    }
}
