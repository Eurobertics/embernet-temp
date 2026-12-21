<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\AiAnalysisResult;
use EmberNet\Core\Repository\AiAnalysisResultRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class GetAnalysedHistoryController extends AbstractController
{
    #[Route(path: '/api/v1/analysis-history', name: 'get_analysed_history', methods: ['GET'])]
    public function __invoke(AiAnalysisResultRepository $repository, Request $request): JsonResponse
    {
        $sensor = $request->query->getString('sensor_identifier');
        $limit = $request->query->getInt('limit', 10);
        if($sensor === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Sensor identifier missing!'], 500);
        }

        $aiAnalysisData = $repository->findBy(['sensor_identifier' => $sensor], ['created_at' => 'DESC'], $limit);

        $data = array_map(fn(AiAnalysisResult $aiResult) => [
            'created_at'        => $aiResult->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'sensor_identifier' => $aiResult->getSensorIdentifier(),
            'analysis_period_from' => $aiResult->getAnalysisPeriodFrom()?->format(\DateTimeInterface::ATOM),
            'analysis_period_to' => $aiResult->getAnalysisPeriodTo()?->format(\DateTimeInterface::ATOM),
            'status'            => $aiResult->getStatus(),
            'summary'           => $aiResult->getSummary(),
            'findings'          => $aiResult->getFindings(),
            'anomalies'         => $aiResult->getAnomalies(),
            'recommendation'    => $aiResult->getRecommendation(),
            'model_used'        => $aiResult->getModelUsed(),
            'confidence'        => $aiResult->getConfidence()
        ], $aiAnalysisData);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
