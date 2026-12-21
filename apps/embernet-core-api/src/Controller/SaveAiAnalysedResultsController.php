<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\AiAnalysisResult;
use EmberNet\Core\Exception\RawDataParserException;
use EmberNet\Core\Exception\ValidatorException;
use EmberNet\Core\Repository\AiAnalysisResultRepository;
use EmberNet\Core\Repository\SensorDataPointRepository;
use EmberNet\Core\Repository\SensorSourceRepository;
use EmberNet\Core\Service\SensorAnalysisStateService;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

class SaveAiAnalysedResultsController extends AbstractController
{
    #[Route(path: '/api/v1/analysis-results', name: 'save_analysed_results', methods: ['POST'])]
    public function __invoke(
        SerializerInterface $serializer,
        Request $request,
        AiAnalysisResultRepository $aiAnalysisRepository,
        SensorAnalysisStateService $sensorStateService,
        SensorDataPointRepository $sensorDataPointRepository,
        SensorSourceRepository $sensorSourceRepository
    ): JsonResponse
    {
        try {
            /** @var AiAnalysisResult $aidataEntity */
            $aiDataEntity = $serializer->deserialize($request->getContent(), AiAnalysisResult::class, 'json');
        } catch (\RuntimeException $e) {
            return new JsonResponse(['status' => 'error', 'message' => "AI Result format wrong: ".$e->getMessage()."\nGiven data: ".$request->getContent()], 500);
        }
        $aiAnalysisRepository->save($aiDataEntity);

        $sensorIdentifier = $aiDataEntity->getSensorIdentifier();
        $periodFrom = $aiDataEntity->getAnalysisPeriodFrom();
        $periodTo = $aiDataEntity->getAnalysisPeriodTo();
        $sensor = $sensorSourceRepository->findOneBy(['identifier' => $sensorIdentifier]);
        if($sensor === null) {
            return new JsonResponse(['status' => 'error', 'message' => "Sensor '".$sensorIdentifier."' not found!"], 404);
        }

        $sensorDataPointRepository->markAsAnalysed(
            $sensorIdentifier,
            $periodFrom,
            $periodTo
        );
        $sensorStateService->updateAnalysisStateFromAi(
            $sensorIdentifier,
            $periodTo,
            $sensor->getAnalysisIntervalSeconds(),
            $sensorDataPointRepository->countUnanalysed($sensorIdentifier)
        );

        return new JsonResponse(['status' => 'ok'], 200);
    }
}
