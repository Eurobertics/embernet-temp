<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Repository\RawSensorDataRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/api/v1/getrawdata', name: 'getrawdata', methods: ['GET'])]
class GetRawDataController extends AbstractController
{
    public function __invoke(RawSensorDataRepository $repository, Request $request): JsonResponse
    {
        $sensor = $request->query->getString('sensor_identifier');
        $limit = $request->query->getInt('limit', 10);
        if($sensor === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Sensor identifier missing!'], 500);
        }
        $rawDataArray = $repository->findByIdentifier($sensor, $limit);

        $data = array_map(fn(RawSensorData $rawData) => [
            'id'                => $rawData->getId(),
            'created_at'        => $rawData->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'sensor_identifier' => $rawData->getSensorIdentifier(),
            'data'              => $rawData->getData(),
            'sensor_type'       => $rawData->getSensorType()->value,
            'is_processed'      => $rawData->getIsProcessed()
        ], $rawDataArray);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
