<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Repository\SensorDataPointRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class GetSensorDataPointsController extends AbstractController
{
    #[Route(path: '/api/v1/sensor-datapoints', name: 'get_sensor_data_points', methods: ['GET'])]
    public function __invoke(SensorDataPointRepository $repository, Request $request): JsonResponse
    {
        $sensor = $request->query->getString('sensor_identifier');
        $limit = $request->query->getInt('limit', 0);
        if($sensor === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Sensor identifier missing!'], 500);
        }
        $dataPoints = $repository->findBy(['ai_analysed_at' => null, 'sensor_identifier' => $sensor], ['created_at' => 'DESC'], $limit > 0 ? $limit : null);
        $dataPoints = array_reverse($dataPoints);

        $data = array_map(fn(SensorDataPoint $dataPoint) => [
            'created_at'    => $dataPoint->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'measured_at'   => $dataPoint->getMeasuredAt()?->format(\DateTimeInterface::ATOM),
            'sensor_identifier' => $dataPoint->getSensorIdentifier(),
            'sensor_type'   => $dataPoint->getSensorType(),
            'value'         => $dataPoint->getValue(),
            'unit'          => $dataPoint->getUnit(),
            'ai_analysed_at'=> $dataPoint->getAiAnalysedAt()?->format(\DateTimeInterface::ATOM)
        ], $dataPoints);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
