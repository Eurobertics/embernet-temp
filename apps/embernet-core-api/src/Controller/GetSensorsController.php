<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Repository\SensorSourceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/api/v1/getsensors', name: 'getsensors', methods: ['GET'])]
class GetSensorsController extends AbstractController
{
    public function __invoke(SensorSourceRepository $repository): JsonResponse
    {
        $sensors = $repository->findAll();

        $data = array_map(fn(SensorSource $sensor) => [
            'id'                       => $sensor->getIdAsString(),
            'identifier'               => $sensor->getIdentifier(),
            'name'                     => $sensor->getName(),
            'sensor_type'              => $sensor->getSensorType()->value,
            'enabled'                  => $sensor->isEnabled(),
            'interval_seconds'         => $sensor->getIntervalSeconds(),
            'analysis_interval_seconds'=> $sensor->getAnalysisIntervalSeconds(),
            'next_run_at'              => $sensor->getNextRunAt()?->format(\DateTimeInterface::ATOM),
            'last_success_at'          => $sensor->getLastSuccessAt()?->format(\DateTimeInterface::ATOM),
            'created_at'               => $sensor->getCreatedAt()?->format(\DateTimeInterface::ATOM),
        ], $sensors);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
