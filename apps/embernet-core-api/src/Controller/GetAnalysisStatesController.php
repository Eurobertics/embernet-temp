<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class GetAnalysisStatesController extends AbstractController
{
    #[Route(path: '/api/v1/analysis-states',name: 'analysis_states', methods: ['GET'])]
    public function __invoke(SensorAnalysisStateRepository $repository, Request $request): JsonResponse
    {
        $limit = $request->query->getInt('limit', 0);
        $sensors = $repository->findByDueTo($limit > 0 ? $limit : null);

        $data = array_map(fn(SensorAnalysisState $state) => [
            'sensor_identifier'         =>  $state->getSensorIdentifier(),
            'last_analysis_at'          =>  $state->getLastAnalysisAt()?->format(\DateTimeInterface::ATOM),
            'unanalysed_points_count'   =>  $state->getUnanalysedPointsCount(),
            'next_analysis_due_at'      =>  $state->getNextAnalysesDueAt()?->format(\DateTimeInterface::ATOM)
        ], $sensors);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
