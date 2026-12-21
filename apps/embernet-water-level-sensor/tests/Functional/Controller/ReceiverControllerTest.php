<?php

namespace EmberNet\WaterLevelSensor\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReceiverControllerTest extends WebTestCase
{
    public function testReceiveWithValidData(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/savewaterlevedata', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'temp' => 21.5,
            'dist' => 150.2,
            'watchdogreboot' => 0
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);

        // Prüfe auf 'status' Key
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('ok', $response['status']);
    }

    public function testReceiveWithEmptyBodyReturns500(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/savewaterlevedata', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '');

        $this->assertResponseStatusCodeSame(500);
        $response = json_decode($client->getResponse()->getContent(), true);

        // Prüfe auf Error-Response
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('error', $response['status']);
        $this->assertArrayHasKey('message', $response);
        $this->assertEquals('error format', $response['message']);
    }

    public function testReceiveWithInvalidJsonReturns500(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/savewaterlevedata', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], 'invalid-json{');

        $this->assertResponseStatusCodeSame(500);
        $response = json_decode($client->getResponse()->getContent(), true);

        // Prüfe auf Error-Response
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('error', $response['status']);
        $this->assertArrayHasKey('message', $response);
        $this->assertEquals('invalid json', $response['message']);
    }

    public function testLegacyEndpointWorksWithoutAuthentication(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/savewaterlevedata', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'temp' => 20.0,
            'dist' => 100.0,
            'watchdogreboot' => 0
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('ok', $response['status']);
    }
}
