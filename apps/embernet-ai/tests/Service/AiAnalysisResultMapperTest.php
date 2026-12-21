<?php

declare(strict_types=1);

namespace EmberNet\Ai\Tests\Service;

use EmberNet\Ai\Enum\ResultStatus;
use EmberNet\Ai\Service\AiAnalysisResultMapper;
use PHPUnit\Framework\TestCase;

final class AiAnalysisResultMapperTest extends TestCase
{
    private AiAnalysisResultMapper $mapper;
    private array $defaultContext;

    protected function setUp(): void
    {
        $this->mapper = new AiAnalysisResultMapper('llama3.2:latest');

        $this->defaultContext = [
            'sensor_identifier' => 'sensor-1',
            'sensor_type'       => 'Temperature',
            'analysis_period'   => [
                'from' => '2025-01-01T00:00:00+00:00',
                'to'   => '2025-01-02T00:00:00+00:00',
            ],
        ];
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'status'         => 'ok',
            'summary'        => 'All sensors nominal.',
            'findings'       => ['No anomalies detected.'],
            'anomalies'      => [],
            'confidence'     => 0.95,
            'recommendation' => 'Continue monitoring.',
        ], $overrides);
    }

    private function encodeJson(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    // =========================================================================
    // JSON parsing — happy path
    // =========================================================================

    public function testValidJsonIsMappedToDto(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload()), $this->defaultContext);

        $this->assertSame('sensor-1', $result->sensor_identifier);
        $this->assertSame('All sensors nominal.', $result->summary);
        $this->assertSame(0.95, $result->confidence);
        $this->assertSame('llama3.2:latest', $result->model_used);
    }

    public function testStatusIsMappedToResultStatusEnum(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['status' => 'warning'])), $this->defaultContext);

        $this->assertSame(ResultStatus::WARNING, $result->status);
    }

    public function testUnknownStatusValueMapsToUnknownEnum(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['status' => 'not_a_real_status'])), $this->defaultContext);

        $this->assertSame(ResultStatus::UNKNOWN, $result->status);
    }

    public function testAnalysisPeriodIsReadFromContext(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload()), $this->defaultContext);

        $this->assertSame(
            (new \DateTimeImmutable('2025-01-01T00:00:00+00:00'))->format(\DateTimeInterface::ATOM),
            $result->analysis_period_from->format(\DateTimeInterface::ATOM),
        );
        $this->assertSame(
            (new \DateTimeImmutable('2025-01-02T00:00:00+00:00'))->format(\DateTimeInterface::ATOM),
            $result->analysis_period_to->format(\DateTimeInterface::ATOM),
        );
    }

    public function testFindingsAreJsonEncoded(): void
    {
        $result = $this->mapper->map(
            $this->encodeJson($this->validPayload(['findings' => ['spike at 14:00', 'drop at 18:00']])),
            $this->defaultContext,
        );

        $this->assertJson($result->findings);
        $decoded = json_decode($result->findings, true);
        $this->assertContains('spike at 14:00', $decoded);
    }

    public function testAnomaliesAreJsonEncoded(): void
    {
        $result = $this->mapper->map(
            $this->encodeJson($this->validPayload(['anomalies' => ['outlier at 09:00']])),
            $this->defaultContext,
        );

        $this->assertJson($result->anomalies);
    }

    // =========================================================================
    // JSON parsing — invalid input
    // =========================================================================

    public function testInvalidJsonThrowsRuntimeException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/invalid JSON/i');

        $this->mapper->map('this is not json at all', $this->defaultContext);
    }

    public function testTruncatedJsonThrowsRuntimeException(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->mapper->map('{"status": "ok", "summary":', $this->defaultContext);
    }

    public function testEmptyStringThrowsRuntimeException(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->mapper->map('', $this->defaultContext);
    }

    // =========================================================================
    // Markdown cleanup
    // =========================================================================

    public function testJsonWrappedInMarkdownCodeBlockIsCleaned(): void
    {
        $raw = "```json\n" . $this->encodeJson($this->validPayload()) . "\n```";

        $result = $this->mapper->map($raw, $this->defaultContext);

        $this->assertSame('All sensors nominal.', $result->summary);
    }

    public function testJsonWrappedInPlainBackticksIsCleaned(): void
    {
        $raw = "```\n" . $this->encodeJson($this->validPayload()) . "\n```";

        $result = $this->mapper->map($raw, $this->defaultContext);

        $this->assertSame('All sensors nominal.', $result->summary);
    }

    public function testMarkdownTagIsCaseInsensitive(): void
    {
        $raw = "```JSON\n" . $this->encodeJson($this->validPayload()) . "\n```";

        $result = $this->mapper->map($raw, $this->defaultContext);

        $this->assertSame('All sensors nominal.', $result->summary);
    }

    public function testLeadingAndTrailingWhitespaceAreTrimmed(): void
    {
        $raw = "   \n" . $this->encodeJson($this->validPayload()) . "\n   ";

        $result = $this->mapper->map($raw, $this->defaultContext);

        $this->assertSame('All sensors nominal.', $result->summary);
    }

    public function testAlreadyCleanJsonPassesThroughUnchanged(): void
    {
        $raw = $this->encodeJson($this->validPayload());

        $result = $this->mapper->map($raw, $this->defaultContext);

        $this->assertSame('All sensors nominal.', $result->summary);
    }

    // =========================================================================
    // Missing / optional fields
    // =========================================================================

    public function testMissingStatusFieldThrowsRuntimeException(): void
    {
        $payload = $this->validPayload();
        unset($payload['status']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches("/missing required field.*'status'/");

        $this->mapper->map($this->encodeJson($payload), $this->defaultContext);
    }

    public function testMissingSummaryFieldThrowsRuntimeException(): void
    {
        $payload = $this->validPayload();
        unset($payload['summary']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches("/missing required field.*'summary'/");

        $this->mapper->map($this->encodeJson($payload), $this->defaultContext);
    }

    public function testMissingFindingsFieldThrowsRuntimeException(): void
    {
        $payload = $this->validPayload();
        unset($payload['findings']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches("/missing required field.*'findings'/");

        $this->mapper->map($this->encodeJson($payload), $this->defaultContext);
    }

    public function testMissingAnomaliesFieldThrowsRuntimeException(): void
    {
        $payload = $this->validPayload();
        unset($payload['anomalies']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches("/missing required field.*'anomalies'/");

        $this->mapper->map($this->encodeJson($payload), $this->defaultContext);
    }

    public function testMissingConfidenceFieldThrowsRuntimeException(): void
    {
        $payload = $this->validPayload();
        unset($payload['confidence']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches("/missing required field.*'confidence'/");

        $this->mapper->map($this->encodeJson($payload), $this->defaultContext);
    }

    public function testConfidenceIsZeroWhenValueIsZero(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['confidence' => 0])), $this->defaultContext);

        $this->assertSame(0.0, $result->confidence);
    }

    public function testConfidenceIsCastToFloat(): void
    {
        // JSON integer is decoded as int by json_decode; mapper casts it
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['confidence' => 1])), $this->defaultContext);

        $this->assertSame(1.0, $result->confidence);
        $this->assertIsFloat($result->confidence);
    }

    public function testMissingRecommendationIsNullInDto(): void
    {
        $payload = $this->validPayload();
        unset($payload['recommendation']);

        $result = $this->mapper->map($this->encodeJson($payload), $this->defaultContext);

        $this->assertNull($result->recommendation);
    }

    public function testEmptyFindingsDefaultsToEmptyJsonArray(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['findings' => []])), $this->defaultContext);

        $this->assertSame('[]', $result->findings);
    }

    public function testEmptyAnomaliesDefaultsToEmptyJsonArray(): void
    {
        $result = $this->mapper->map($this->encodeJson($this->validPayload(['anomalies' => []])), $this->defaultContext);

        $this->assertSame('[]', $result->anomalies);
    }
}
