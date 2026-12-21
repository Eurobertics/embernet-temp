<?php

declare(strict_types=1);

namespace EmberNet\Ai\Tests\Service;

use EmberNet\Ai\Enum\SensorType;
use EmberNet\Ai\Service\AiPromptBuilder;
use PHPUnit\Framework\TestCase;

/**
 * AiPromptBuilder reads its configuration from
 * <projectDir>/config/prompts/ai_prompt.yaml.
 *
 * Tests use the fixture file at tests/fixtures/config/prompts/ai_prompt.yaml
 * so no real Symfony kernel is required.
 */
final class AiPromptBuilderTest extends TestCase
{
    private AiPromptBuilder $builder;

    /** Fixture project root so the YAML path resolves to tests/fixtures/config/… */
    private string $fixtureProjectDir;

    protected function setUp(): void
    {
        $this->fixtureProjectDir = dirname(__DIR__) . '/fixtures';
        $this->builder           = new AiPromptBuilder($this->fixtureProjectDir);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function defaultContext(): array
    {
        return [
            'sensor_identifier' => 'sensor-1',
            'sensor_type'       => 'Temperature',
            'analysis_period'   => [
                'from' => '2025-01-01T00:00:00+00:00',
                'to'   => '2025-01-02T00:00:00+00:00',
            ],
            'data_points' => [
                'count' => 3,
                'min'   => 18.5,
                'max'   => 24.1,
                'avg'   => 21.3,
                'unit'  => '°C',
            ],
            'previous_analyses' => [],
        ];
    }

    // =========================================================================
    // Message structure
    // =========================================================================

    public function testBuildReturnsArrayWithMessagesKey(): void
    {
        $result = $this->builder->build($this->defaultContext(), SensorType::Temperature);

        $this->assertArrayHasKey('messages', $result);
    }

    public function testBuildReturnsTwoMessages(): void
    {
        $result = $this->builder->build($this->defaultContext(), SensorType::Temperature);

        $this->assertCount(2, $result['messages']);
    }

    public function testFirstMessageHasSystemRole(): void
    {
        $result = $this->builder->build($this->defaultContext(), SensorType::Temperature);

        $this->assertSame('system', $result['messages'][0]['role']);
    }

    public function testSecondMessageHasUserRole(): void
    {
        $result = $this->builder->build($this->defaultContext(), SensorType::Temperature);

        $this->assertSame('user', $result['messages'][1]['role']);
    }

    public function testEachMessageHasContentKey(): void
    {
        $result = $this->builder->build($this->defaultContext(), SensorType::Temperature);

        $this->assertArrayHasKey('content', $result['messages'][0]);
        $this->assertArrayHasKey('content', $result['messages'][1]);
    }

    // =========================================================================
    // System prompt composition
    // =========================================================================

    public function testSystemPromptContainsBasePrompt(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('You are an expert sensor data analyst.', $content);
    }

    public function testSystemPromptContainsInputFormat(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('Input: JSON object with sensor data.', $content);
    }

    public function testSystemPromptContainsOutputFormat(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('Output: JSON object with status, summary, findings, anomalies, confidence.', $content);
    }

    public function testSystemPromptContainsDefaultSensorDataset(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('Default dataset guidelines apply.', $content);
    }

    // =========================================================================
    // Sensor-type resolution
    // =========================================================================

    public function testTemperatureSensorTypeInjectsTemperatureSpecificPrompt(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('This is a temperature sensor. Evaluate temperature trends.', $content);
        $this->assertStringNotContainsString('Unknown sensor type.', $content);
    }

    public function testUnknownSensorTypeInjectsGenericPrompt(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Unknown);
        $content = $result['messages'][0]['content'];

        $this->assertStringContainsString('Unknown sensor type. Apply generic analysis.', $content);
        $this->assertStringNotContainsString('Evaluate temperature trends.', $content);
    }

    public function testDifferentSensorTypesProduceDifferentSystemPrompts(): void
    {
        $temperature = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $unknown     = $this->builder->build($this->defaultContext(), SensorType::Unknown);

        $this->assertNotSame(
            $temperature['messages'][0]['content'],
            $unknown['messages'][0]['content'],
        );
    }

    // =========================================================================
    // User prompt / context encoding
    // =========================================================================

    public function testUserMessageContainsUserPromptText(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        $this->assertStringContainsString('Please analyse the following sensor data', $content);
    }

    public function testUserMessageContainsJsonEncodedContext(): void
    {
        $context = $this->defaultContext();
        $result  = $this->builder->build($context, SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        // The context is pretty-printed JSON; verify a known key is present
        $this->assertStringContainsString('"sensor_identifier"', $content);
        $this->assertStringContainsString('sensor-1', $content);
    }

    public function testUserMessageContextIsValidJson(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        // Extract the JSON part after the colon separator
        $jsonStart = strpos($content, '{');
        $this->assertNotFalse($jsonStart, 'No JSON object found in user message.');

        $json = substr($content, $jsonStart);
        $this->assertJson($json);
    }

    public function testUserMessageContextIsJsonPrettyPrinted(): void
    {
        $result  = $this->builder->build($this->defaultContext(), SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        // Pretty-printed JSON contains newlines within the object
        $this->assertStringContainsString("\n", $content);
    }

    public function testUserMessageContextPreservesUnicodeCharacters(): void
    {
        $context                      = $this->defaultContext();
        $context['data_points']['unit'] = '°C'; // degree sign – non-ASCII

        $result  = $this->builder->build($context, SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        // JSON_UNESCAPED_UNICODE: the degree sign must appear literally, not as \u00b0
        $this->assertStringContainsString('°C', $content);
        $this->assertStringNotContainsString('\u00b0', $content);
    }

    public function testContextDataIsReflectedInUserMessage(): void
    {
        $context                         = $this->defaultContext();
        $context['sensor_identifier']    = 'boiler-main-loop';
        $context['data_points']['count'] = 99;

        $result  = $this->builder->build($context, SensorType::Temperature);
        $content = $result['messages'][1]['content'];

        $this->assertStringContainsString('boiler-main-loop', $content);
        $this->assertStringContainsString('99', $content);
    }
}
