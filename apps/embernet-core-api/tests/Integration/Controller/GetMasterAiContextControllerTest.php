<?php

namespace EmberNet\Core\Tests\Integration\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GetMasterAiContextControllerTest extends WebTestCase
{
    private const API_TOKEN = 'test-api-token';

    public function testGetReturnsPromptConfig(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/api/v1/master-ai/context',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_TOKEN],
        );

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('model', $data['data']);
        $this->assertArrayHasKey('base_prompt', $data['data']);
        $this->assertArrayHasKey('proactive_preprompt', $data['data']);
        $this->assertNotEmpty($data['data']['model']);
        $this->assertNotEmpty($data['data']['base_prompt']);
        $this->assertNotEmpty($data['data']['proactive_preprompt']);
    }

    public function testGetWithoutAuthReturns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/master-ai/context');

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
