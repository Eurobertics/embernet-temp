<?php

namespace EmberNet\WaterLevelSensor\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use EmberNet\WaterLevelSensor\Entity\TempData;
use EmberNet\WaterLevelSensor\Entity\ZisternData;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class GetDataController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private NormalizerInterface $serializer
        ) {
    }

    #[Route('/api/v1/zisterndata', name: 'get_zistern_data', methods: ['GET'])]
    public function getZisternData(): JsonResponse
    {
        $ZisternData = $this->entityManager->getRepository(ZisternData::class)->findBy(['is_transmitted' => false], ['created_at' => 'DESC'], 500);

        // TODO: Replace normalizer with array map due to Doctrine camel case problem (see getLocalTempData())
        $ZisternDataArray = $this->serializer->normalize($ZisternData, 'json');

        return new JsonResponse(['status' => 'ok', 'data' => $ZisternDataArray]);
    }

    #[Route('/api/v1/tempdata', name: 'get_local_temp_sensor_data', methods: ['GET'])]
    public function getLocalTempData(): JsonResponse {
        $TempData = $this->entityManager->getRepository(TempData::class)->findBy(['is_transmitted' => false], ['created_at' => 'DESC'], 500);

        $TempDataArray = array_map(fn(TempData $item) => [
            'id'           => $item->getId(),
            'created_at'   => $item->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'tempsensor'   => $item->getTempsensor(),
            'transmitted'  => $item->isTransmitted(),
        ], $TempData);

        return new JsonResponse(['status' => 'ok', 'data' => $TempDataArray]);
    }

    #[Route('/api/v1/confirm', name: 'confirm_transmitted_data', methods: ['POST'])]
    public function confirmTransmittedData(Request $request): JsonResponse
    {
        $content = $request->getContent();
        if (!$content) {
            return new JsonResponse(['status' => 'error', 'message' => 'empty body'], 400);
        }

        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new JsonResponse(['status' => 'error', 'message' => 'invalid json'], 400);
        }

        $type = $data['type'] ?? null;
        $ids = $data['ids'] ?? null;

        if (!$type || $ids === null) {
            return new JsonResponse(['status' => 'error', 'message' => 'missing required fields'], 400);
        }
        if ($type !== 'zistern' && $type !== 'localTemp') {
            return new JsonResponse(['status' => 'error', 'message' => 'wrong type given'], 500);
        }

        $class = $type === 'localTemp' ? TempData::class : ZisternData::class;

        // Confirm by explicit IDs (the IDs that were actually processed by the client).

        if (!is_array($ids)) {
            return new JsonResponse(['status' => 'error', 'message' => 'ids must be an array'], 400);
        }

        // Empty list is valid -> nothing to mark.
        if (count($ids) === 0) {
            return new JsonResponse(['status' => 'ok', 'transmittedRows' => 0]);
        }

        // Sanitize: ints, unique, max 500 (same as fetch limit)
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_values(array_filter($ids, static fn (int $id) => $id > 0));

        if (count($ids) === 0) {
            return new JsonResponse(['status' => 'ok', 'transmittedRows' => 0]);
        }

        $ids = array_slice($ids, 0, 500);

        $affectedTotal = 0;
        foreach (array_chunk($ids, 250) as $chunk) {
            $qb = $this->entityManager->createQueryBuilder();
            $affectedTotal += $qb->update($class, 'e')
                ->set('e.is_transmitted', ':transmitted')
                ->where('e.id IN (:ids)')
                ->andWhere('e.is_transmitted = false')
                ->setParameter('transmitted', true)
                ->setParameter('ids', $chunk)
                ->getQuery()
                ->execute();
        }

        return new JsonResponse(['status' => 'ok', 'transmittedRows' => $affectedTotal]);
    }
}
