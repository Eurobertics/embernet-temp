<?php

namespace EmberNet\WaterLevelSensor\Tests\Functional\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\WaterLevelSensor\Entity\TempData;
use EmberNet\WaterLevelSensor\Entity\ZisternData;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetDataControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        // IMPORTANT: createClient() boots the kernel. Do not call bootKernel() manually in a WebTestCase.
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();

        $this->cleanupTestData();
    }

    protected function tearDown(): void
    {
        // Best effort cleanup, even if a test failed.
        try {
            $this->cleanupTestData();
        } catch (\Throwable) {
            // ignore
        }

        $this->entityManager->clear();

        parent::tearDown();
        static::ensureKernelShutdown();
    }

    private function cleanupTestData(): void
    {
        $this->entityManager->createQuery('DELETE FROM ' . TempData::class)->execute();
        $this->entityManager->createQuery('DELETE FROM ' . ZisternData::class)->execute();
        $this->entityManager->clear();
    }

    // ========================================
    // Tests für /api/v1/tempdata
    // ========================================

    public function testGetTempDataWithValidTokenReturnsOk(): void
    {
        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('ok', $response['status']);
    }

    public function testGetTempDataWithoutTokenReturns401(): void
    {
        $this->client->request('GET', '/api/v1/tempdata');
        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetTempDataWithInvalidTokenReturns401(): void
    {
        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer invalid-token-123',
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetTempDataReturnsExpectedStructure(): void
    {
        $tempData = new TempData();
        $tempData->setTempsensor('22.5');
        $tempData->setCreatedAt(new \DateTimeImmutable());
        $tempData->setIsTransmitted(false);

        $this->entityManager->persist($tempData);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('status', $response);
        $this->assertArrayHasKey('data', $response);
        $this->assertEquals('ok', $response['status']);
        $this->assertIsArray($response['data']);
        $this->assertCount(1, $response['data']);
    }

    public function testGetTempDataReturnsOnlyNonTransmittedData(): void
    {
        // Nicht übermittelte Daten
        $tempData1 = new TempData();
        $tempData1->setTempsensor('20.0');
        $tempData1->setCreatedAt(new \DateTimeImmutable('-2 hours'));
        $tempData1->setIsTransmitted(false);

        $tempData2 = new TempData();
        $tempData2->setTempsensor('21.0');
        $tempData2->setCreatedAt(new \DateTimeImmutable('-1 hour'));
        $tempData2->setIsTransmitted(false);

        // Bereits übermittelte Daten (sollten NICHT zurückkommen)
        $tempData3 = new TempData();
        $tempData3->setTempsensor('22.0');
        $tempData3->setCreatedAt(new \DateTimeImmutable('-3 hours'));
        $tempData3->setIsTransmitted(true);

        $this->entityManager->persist($tempData1);
        $this->entityManager->persist($tempData2);
        $this->entityManager->persist($tempData3);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertCount(2, $response['data'], 'Should return exactly 2 non-transmitted records');

        // Prüfen, dass nur nicht-übermittelte Daten zurückkommen
        foreach ($response['data'] as $item) {
            $this->assertFalse((bool) $item['isTransmitted'], 'All returned records should have isTransmitted=false');
        }
    }

    public function testGetTempDataReturnsDataInDescendingOrder(): void
    {
        // Daten in verschiedenen Zeitpunkten
        $tempData1 = new TempData();
        $tempData1->setTempsensor('20');
        $tempData1->setCreatedAt(new \DateTimeImmutable('-3 hours'));
        $tempData1->setIsTransmitted(false);

        $tempData2 = new TempData();
        $tempData2->setTempsensor('21');
        $tempData2->setCreatedAt(new \DateTimeImmutable('-1 hour'));
        $tempData2->setIsTransmitted(false);

        $tempData3 = new TempData();
        $tempData3->setTempsensor('22');
        $tempData3->setCreatedAt(new \DateTimeImmutable('-2 hours'));
        $tempData3->setIsTransmitted(false);

        $this->entityManager->persist($tempData1);
        $this->entityManager->persist($tempData2);
        $this->entityManager->persist($tempData3);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertCount(3, $response['data'], 'Should return exactly 3 records');

        // Neueste Daten zuerst (DESC) - vergleiche numerisch
        $this->assertEquals(21, (int) $response['data'][0]['tempsensor']);
        $this->assertEquals(22, (int) $response['data'][1]['tempsensor']);
        $this->assertEquals(20, (int) $response['data'][2]['tempsensor']);
    }

    public function testGetTempDataRespectsMaxLimit500(): void
    {
        // Mehr als 500 Einträge erstellen
        for ($i = 0; $i < 550; $i++) {
            $tempData = new TempData();
            $tempData->setTempsensor((string) (20 + $i));
            $tempData->setCreatedAt(new \DateTimeImmutable("-{$i} minutes"));
            $tempData->setIsTransmitted(false);

            $this->entityManager->persist($tempData);

            // Flush in Batches für Performance
            if ($i % 100 === 0) {
                $this->entityManager->flush();
                $this->entityManager->clear();
            }
        }
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/tempdata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        // Sollte maximal 500 zurückgeben
        $this->assertCount(500, $response['data']);
    }

    // ========================================
    // Tests für /api/v1/zisterndata
    // ========================================

    public function testGetZisternDataWithValidTokenReturnsOk(): void
    {
        $this->client->request('GET', '/api/v1/zisterndata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('ok', $response['status']);
    }

    public function testGetZisternDataWithoutTokenReturns401(): void
    {
        $this->client->request('GET', '/api/v1/zisterndata');
        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetZisternDataReturnsExpectedStructure(): void
    {
        // Test-Daten anlegen
        $zisternData = new ZisternData();
        $zisternData->setCreatedAt(new \DateTimeImmutable());
        $zisternData->setRangesensor(150);
        $zisternData->setTempsensor(18);
        $zisternData->setWasReboot(0);
        $zisternData->setIsTransmitted(false);

        $this->entityManager->persist($zisternData);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/zisterndata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('status', $response);
        $this->assertArrayHasKey('data', $response);
        $this->assertEquals('ok', $response['status']);
        $this->assertIsArray($response['data']);
        $this->assertCount(1, $response['data']);

        // Prüfe Datenstruktur
        $data = $response['data'][0];
        $this->assertArrayHasKey('rangesensor', $data);
        $this->assertArrayHasKey('tempsensor', $data);
        $this->assertArrayHasKey('wasReboot', $data);
    }

    public function testGetZisternDataReturnsOnlyNonTransmittedData(): void
    {
        // Nicht übermittelte Daten
        $zisternData1 = new ZisternData();
        $zisternData1->setCreatedAt(new \DateTimeImmutable('-2 hours'));
        $zisternData1->setRangesensor(150);
        $zisternData1->setTempsensor(18);
        $zisternData1->setWasReboot(0);
        $zisternData1->setIsTransmitted(false);

        $zisternData2 = new ZisternData();
        $zisternData2->setCreatedAt(new \DateTimeImmutable('-1 hour'));
        $zisternData2->setRangesensor(151);
        $zisternData2->setTempsensor(19);
        $zisternData2->setWasReboot(0);
        $zisternData2->setIsTransmitted(false);

        // Bereits übermittelte Daten
        $zisternData3 = new ZisternData();
        $zisternData3->setCreatedAt(new \DateTimeImmutable('-3 hours'));
        $zisternData3->setRangesensor(149);
        $zisternData3->setTempsensor(17);
        $zisternData3->setWasReboot(0);
        $zisternData3->setIsTransmitted(true);

        $this->entityManager->persist($zisternData1);
        $this->entityManager->persist($zisternData2);
        $this->entityManager->persist($zisternData3);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/zisterndata', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
        ]);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertCount(2, $response['data'], 'Should return exactly 2 non-transmitted records');

        foreach ($response['data'] as $item) {
            $this->assertFalse((bool) $item['isTransmitted'], 'All returned records should have isTransmitted=false');
        }
    }

    // ========================================
    // Tests für /api/v1/confirm (POST)
    // ========================================

    public function testConfirmTransmittedDataWithValidZisternTypeReturnsOk(): void
    {
        // Test-Daten anlegen
        $oldDate = new \DateTimeImmutable('-2 hours');
        $newerDate = new \DateTimeImmutable('-1 hour');

        $zisternData1 = new ZisternData();
        $zisternData1->setCreatedAt($oldDate);
        $zisternData1->setRangesensor(150);
        $zisternData1->setTempsensor(18);
        $zisternData1->setWasReboot(0);
        $zisternData1->setIsTransmitted(false);

        $zisternData2 = new ZisternData();
        $zisternData2->setCreatedAt($newerDate);
        $zisternData2->setRangesensor(151);
        $zisternData2->setTempsensor(19);
        $zisternData2->setWasReboot(0);
        $zisternData2->setIsTransmitted(false);

        $this->entityManager->persist($zisternData1);
        $this->entityManager->persist($zisternData2);
        $this->entityManager->flush();

        $id1 = $zisternData1->getId();
        $id2 = $zisternData2->getId();

        // Bestätige Übermittlung NUR für die Datensätze, die der Client wirklich verarbeitet hat.
        // (In der Praxis: IDs aus der GET-Response übernehmen)
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'zistern',
            'ids' => [$id1],
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('ok', $response['status']);
        $this->assertArrayHasKey('transmittedRows', $response);
        $this->assertEquals(1, $response['transmittedRows'], 'Only the provided ID should be marked');

        // DB-Check: nur ID1 markiert, ID2 nicht
        $this->entityManager->clear();
        $updated1 = $this->entityManager->find(ZisternData::class, $id1);
        $updated2 = $this->entityManager->find(ZisternData::class, $id2);

        $this->assertTrue($updated1->isTransmitted());
        $this->assertFalse($updated2->isTransmitted());
    }

    public function testConfirmTransmittedDataWithValidLocalTempTypeReturnsOk(): void
    {
        // Test-Daten anlegen
        $oldDate = new \DateTimeImmutable('-2 hours');
        $newerDate = new \DateTimeImmutable('-1 hour');

        $tempData1 = new TempData();
        $tempData1->setTempsensor('20.0');
        $tempData1->setCreatedAt($oldDate);
        $tempData1->setIsTransmitted(false);

        $tempData2 = new TempData();
        $tempData2->setTempsensor('21.0');
        $tempData2->setCreatedAt($newerDate);
        $tempData2->setIsTransmitted(false);

        $this->entityManager->persist($tempData1);
        $this->entityManager->persist($tempData2);
        $this->entityManager->flush();

        $id1 = $tempData1->getId();
        $id2 = $tempData2->getId();

        // Bestätige Übermittlung nur für den einen Datensatz
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'localTemp',
            'ids' => [$id1],
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals('ok', $response['status']);
        $this->assertEquals(1, $response['transmittedRows']);

        $this->entityManager->clear();
        $updated1 = $this->entityManager->find(TempData::class, $id1);
        $updated2 = $this->entityManager->find(TempData::class, $id2);

        $this->assertTrue($updated1->isTransmitted());
        $this->assertFalse($updated2->isTransmitted());
    }

    public function testConfirmTransmittedDataWithoutTokenReturns401(): void
    {
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'zistern',
            'ids' => [1],
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testConfirmTransmittedDataWithInvalidTypeReturns500(): void
    {
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'invalidType',
            'ids' => [1],
        ]));

        $this->assertResponseStatusCodeSame(500);
        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals('error', $response['status']);
        $this->assertEquals('wrong type given', $response['message']);
    }

    public function testConfirmTransmittedDataActuallyMarksRecords(): void
    {
        // Test-Daten anlegen
        $oldDate = new \DateTimeImmutable('-3 hours');
        $middleDate = new \DateTimeImmutable('-2 hours');
        $newerDate = new \DateTimeImmutable('-1 hour');

        $tempData1 = new TempData();
        $tempData1->setTempsensor('20.0');
        $tempData1->setCreatedAt($oldDate);
        $tempData1->setIsTransmitted(false);

        $tempData2 = new TempData();
        $tempData2->setTempsensor('21.0');
        $tempData2->setCreatedAt($middleDate);
        $tempData2->setIsTransmitted(false);

        $tempData3 = new TempData();
        $tempData3->setTempsensor('22.0');
        $tempData3->setCreatedAt($newerDate);
        $tempData3->setIsTransmitted(false);

        $this->entityManager->persist($tempData1);
        $this->entityManager->persist($tempData2);
        $this->entityManager->persist($tempData3);
        $this->entityManager->flush();

        $id1 = $tempData1->getId();
        $id2 = $tempData2->getId();
        $id3 = $tempData3->getId();

        // Bestätige alle Einträge älter als newerDate
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'localTemp',
            'ids' => [$id1, $id2],
        ]));

        $this->assertResponseIsSuccessful();

        // Daten neu aus DB laden
        $this->entityManager->clear();

        $updatedTempData1 = $this->entityManager->find(TempData::class, $id1);
        $updatedTempData2 = $this->entityManager->find(TempData::class, $id2);
        $updatedTempData3 = $this->entityManager->find(TempData::class, $id3);

        // Die beiden älteren sollten als übermittelt markiert sein
        $this->assertTrue($updatedTempData1->isTransmitted());
        $this->assertTrue($updatedTempData2->isTransmitted());

        // Der neueste nicht
        $this->assertFalse($updatedTempData3->isTransmitted());
    }

    public function testConfirmTransmittedDataMarksZeroRecordsWhenNoneMatchCriteria(): void
    {
        // Create data that is NOT going to be confirmed (we confirm a different/non-existing ID)
        $tempData = new TempData();
        $tempData->setTempsensor('20.0');
        $tempData->setCreatedAt(new \DateTimeImmutable());
        $tempData->setIsTransmitted(false);

        $this->entityManager->persist($tempData);
        $this->entityManager->flush();

        $realId = $tempData->getId();
        $nonExistingId = $realId + 999999;

        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'localTemp',
            'ids' => [$nonExistingId],
        ]));

        $this->assertResponseIsSuccessful();

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertSame('ok', $responseData['status']);
        $this->assertSame(0, $responseData['transmittedRows'], 'No records should be marked when none of the given IDs exist');

        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(TempData::class, $realId);
        $this->assertFalse($reloaded->isTransmitted(), 'The real record must not be marked when it was not included in the confirm IDs');
    }


    public function testConfirmDoesNotAffectOtherDataType(): void
    {
        $date = new \DateTimeImmutable('-1 hour');

        // TempData
        $tempData = new TempData();
        $tempData->setTempsensor('20.0');
        $tempData->setCreatedAt($date);
        $tempData->setIsTransmitted(false);

        // ZisternData
        $zisternData = new ZisternData();
        $zisternData->setCreatedAt($date);
        $zisternData->setRangesensor(150);
        $zisternData->setTempsensor(18);
        $zisternData->setWasReboot(0);
        $zisternData->setIsTransmitted(false);

        $this->entityManager->persist($tempData);
        $this->entityManager->persist($zisternData);
        $this->entityManager->flush();

        $tempId = $tempData->getId();
        $zisternId = $zisternData->getId();

        // Nur localTemp bestätigen
        $this->client->request('POST', '/api/v1/confirm', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $_ENV['EMBERNET_API_TOKEN'],
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'type' => 'localTemp',
            'ids' => [$tempId],
        ]));

        $this->entityManager->clear();

        $updatedTempData = $this->entityManager->find(TempData::class, $tempId);
        $updatedZisternData = $this->entityManager->find(ZisternData::class, $zisternId);

        // Nur TempData sollte markiert sein
        $this->assertTrue($updatedTempData->isTransmitted());
        $this->assertFalse($updatedZisternData->isTransmitted());
    }
}
