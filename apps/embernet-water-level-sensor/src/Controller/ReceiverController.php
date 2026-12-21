<?php

namespace EmberNet\WaterLevelSensor\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\WaterLevelSensor\Entity\ZisternData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

class ReceiverController extends AbstractController {

    #[Route('/api/savewaterlevedata', name: 'zisternreceiver', methods: ['POST'])]
    public function receive(EntityManagerInterface $entityManager, LoggerInterface $logger, Request $request): JsonResponse {
        $content = $request->getContent();
        if(!$content) {
            return new JsonResponse(['status' => 'error', 'message' => 'error format'], 500);
        }

        # JSON data: temp, dist, watchdoogreboot
        $data = json_decode($content);

        if(json_last_error() !== JSON_ERROR_NONE) {
            return new JsonResponse(['status' => 'error', 'message' => 'invalid json'], 500);
        }

        $logger->info("Data received: ".json_encode($data));
        $ZisternData = new ZisternData();
        $ZisternData->setCreatedAt(new \DateTimeImmutable());
        $ZisternData->setRangesensor($data->dist);
        $ZisternData->setTempsensor($data->temp);
        $ZisternData->setWasReboot($data->watchdogreboot);
        $ZisternData->setIsTransmitted(0);

        $entityManager->persist($ZisternData);
        $entityManager->flush();

        return new JsonResponse(['status' => 'ok'], 200);
    }
}
