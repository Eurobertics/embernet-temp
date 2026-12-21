<?php

namespace EmberNet\Core\Controller;

use EmberNet\Core\Entity\SensorNote;
use EmberNet\Core\Repository\SensorNoteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class GetSensorNotesController extends AbstractController
{
    #[Route(path: 'api/v1/sensor-notes', name: 'get_sensor_notes', methods: ['GET'])]
    public function __invoke(SensorNoteRepository $sensorNoteRepository, Request $request): JsonResponse
    {
        $sensor = $request->query->getString('sensor_identifier');
        $limit = $request->query->getInt('limit', 5);
        if($sensor === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Sensor identifier missing!'], 500);
        }

        $notes = $sensorNoteRepository->findBy(['sensor_identifier' => $sensor], ['created_at' => 'DESC'], $limit);

        $data = array_map(fn(SensorNote $note) => [
            'created_at'        => $note->getCreatedAt(),
            'sensor_identifier' => $note->getSensorIdentifier(),
            'created_by'        => $note->getCreatedBy()->value,
            'note'              => $note->getNote()
        ], $notes);

        return new JsonResponse(['status' => 'ok', 'data' => $data]);
    }
}
