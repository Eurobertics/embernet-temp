<?php

declare(strict_types=1);

namespace EmberNet\Ai\Tests\Service;

use EmberNet\Ai\Dto\AiAnalysisResultDto;
use EmberNet\Ai\Dto\AnalysisStateDto;
use EmberNet\Ai\Dto\SensorDataPointDto;
use EmberNet\Ai\Dto\SensorNotesDto;
use EmberNet\Ai\Enum\ResultStatus;
use EmberNet\Ai\Enum\SensorType;
use EmberNet\Ai\Enum\SensorUnit;
use EmberNet\Ai\Service\AnalysisContextBuilder;
use EmberNet\Ai\Enum\SensorNoteCreator;
use PHPUnit\Framework\TestCase;

final class AnalysisContextBuilderTest extends TestCase
{
    private AnalysisContextBuilder $builder;
    private \DateTimeImmutable $baseTime;

    protected function setUp(): void
    {
        $this->builder  = new AnalysisContextBuilder();
        $this->baseTime = new \DateTimeImmutable('2025-01-01T00:00:00+00:00');
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function makeState(?string $lastAnalysisAt = null, string $sensorId = 'sensor-1'): AnalysisStateDto
    {
        return new AnalysisStateDto(
            sensor_identifier: $sensorId,
            last_analysis_at: $lastAnalysisAt !== null ? new \DateTimeImmutable($lastAnalysisAt) : null,
            unanalysed_points_count: 0,
            next_analysis_due_at: null,
        );
    }

    private function makeDataPoint(float $value, \DateTimeImmutable $measuredAt, SensorType $type = SensorType::Temperature): SensorDataPointDto
    {
        return new SensorDataPointDto(
            created_at: $measuredAt,
            measured_at: $measuredAt,
            sensor_identifier: 'sensor-1',
            sensor_type: $type,
            value: $value,
            unit: SensorUnit::Celsius,
            ai_analysed_at: null,
        );
    }

    /** @return SensorDataPointDto[] */
    private function makeDataPoints(int $count, float $startValue = 0.0): array
    {
        $points = [];
        for ($i = 0; $i < $count; $i++) {
            $points[] = $this->makeDataPoint(
                $startValue + $i,
                $this->baseTime->modify("+{$i} minutes"),
            );
        }

        return $points;
    }

    private function makeAnalysisResult(): AiAnalysisResultDto
    {
        return new AiAnalysisResultDto(
            sensor_identifier: 'sensor-1',
            sensor_type: SensorType::Temperature,
            analysis_period_from: new \DateTimeImmutable('2025-01-01T00:00:00+00:00'),
            analysis_period_to: new \DateTimeImmutable('2025-01-02T00:00:00+00:00'),
            status: ResultStatus::OK,
            summary: 'All nominal.',
            findings: '[]',
            anomalies: '[]',
            recommendation: 'No action needed.',
            model_used: 'test-model',
            confidence: 0.95,
        );
    }

    private function makeNote(string $note = 'Sensor behaves normally.', SensorNoteCreator $creator = SensorNoteCreator::Bernd): SensorNotesDto
    {
        return new SensorNotesDto(
            created_at: $this->baseTime,
            sensor_identifier: 'sensor-1',
            created_by: $creator,
            note: $note,
        );
    }

    // =========================================================================
    // Empty data behaviour
    // =========================================================================

    public function testEmptyDataPointsReturnsZeroCount(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame(0, $result['data_points']['count']);
    }

    public function testEmptyDataPointsContainsNoDataNote(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame('No data points available for this period.', $result['data_points']['note']);
    }

    public function testEmptyDataPointsHasEmptySamplesArray(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame([], $result['data_points']['samples']);
    }

    public function testEmptyDataPointsResolvesToUnknownSensorType(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame('Unknown', $result['sensor_type']);
    }

    // =========================================================================
    // Period resolution
    // =========================================================================

    public function testPeriodFromUsesFirstDataPointWhenAvailable(): void
    {
        $first = $this->baseTime;
        $last  = $this->baseTime->modify('+2 hours');

        $points = [
            $this->makeDataPoint(20.0, $first),
            $this->makeDataPoint(21.0, $last),
        ];

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertSame($first->format(\DateTimeInterface::ATOM), $result['analysis_period']['from']);
    }

    public function testPeriodToUsesLastDataPointWhenAvailable(): void
    {
        $first = $this->baseTime;
        $last  = $this->baseTime->modify('+6 hours');

        $points = [
            $this->makeDataPoint(20.0, $first),
            $this->makeDataPoint(22.0, $last),
        ];

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertSame($last->format(\DateTimeInterface::ATOM), $result['analysis_period']['to']);
    }

    public function testPeriodFromFallsBackToStateLastAnalysisAtWhenNoDataPoints(): void
    {
        $lastAnalysisAt = '2025-01-01T00:00:00+00:00';
        $state          = $this->makeState($lastAnalysisAt);

        $result = $this->builder->build($state, [], [], []);

        $this->assertSame(
            (new \DateTimeImmutable($lastAnalysisAt))->format(\DateTimeInterface::ATOM),
            $result['analysis_period']['from'],
        );
    }

    public function testPeriodFromIsNullWhenNoDataPointsAndNoLastAnalysisAt(): void
    {
        $result = $this->builder->build($this->makeState(null), [], [], []);

        $this->assertNull($result['analysis_period']['from']);
    }

    public function testPeriodToIsApproximatelyNowWhenNoDataPoints(): void
    {
        $before = new \DateTimeImmutable();
        $result = $this->builder->build($this->makeState(), [], [], []);
        $after  = new \DateTimeImmutable();

        $periodTo = new \DateTimeImmutable($result['analysis_period']['to']);

        $this->assertGreaterThanOrEqual($before->getTimestamp(), $periodTo->getTimestamp());
        $this->assertLessThanOrEqual($after->getTimestamp() + 1, $periodTo->getTimestamp());
    }

    // =========================================================================
    // Sampling logic
    // =========================================================================

    public function testUpTo30DataPointsAreAllIncluded(): void
    {
        $points = $this->makeDataPoints(30);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertCount(30, $result['data_points']['samples']);
        $this->assertSame('All measurements included.', $result['data_points']['note']);
    }

    public function testExactly30DataPointsProducesAllIncludedNote(): void
    {
        $points = $this->makeDataPoints(30);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertSame('All measurements included.', $result['data_points']['note']);
    }

    /**
     * With step = floor(count / MAX_SAMPLES), sampling only reduces the set
     * when count >= 60 (step becomes 2). For 31–59 points step = 1,
     * so every point is still returned.
     */
    public function testBetween31And59PointsStepIsOneAndAllAreReturned(): void
    {
        $points = $this->makeDataPoints(59);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertCount(59, $result['data_points']['samples']);
        $this->assertSame('All measurements included.', $result['data_points']['note']);
    }

    public function test60DataPointsAreReducedTo30Samples(): void
    {
        $points = $this->makeDataPoints(60);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertCount(30, $result['data_points']['samples']);
    }

    public function test60DataPointsSamplingNoteContainsTotalCount(): void
    {
        $points = $this->makeDataPoints(60);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertStringContainsString('30', $result['data_points']['note']);
        $this->assertStringContainsString('60', $result['data_points']['note']);
        $this->assertStringContainsString('evenly distributed', $result['data_points']['note']);
    }

    public function testSampledPointsAreEvenlyDistributedAcrossFullRange(): void
    {
        // 60 points, step = 2 → indices 0, 2, 4, … 58
        $points = $this->makeDataPoints(60, 0.0);

        $result  = $this->builder->build($this->makeState(), $points, [], []);
        $samples = $result['data_points']['samples'];

        $this->assertSame(0.0, $samples[0]['value']);  // index 0
        $this->assertSame(2.0, $samples[1]['value']);  // index 2
        $this->assertSame(4.0, $samples[2]['value']);  // index 4
        $this->assertSame(58.0, $samples[29]['value']); // index 58 (last)
    }

    public function test90DataPointsAreReducedTo30SamplesWithStep3(): void
    {
        // step = floor(90 / 30) = 3 → indices 0, 3, 6, … 87 → 30 samples
        $points = $this->makeDataPoints(90);

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertCount(30, $result['data_points']['samples']);
    }

    // =========================================================================
    // Data-point statistics
    // =========================================================================

    public function testStatisticsAreCorrectlyCalculated(): void
    {
        $points = [
            $this->makeDataPoint(10.0, $this->baseTime),
            $this->makeDataPoint(20.0, $this->baseTime->modify('+1 hour')),
            $this->makeDataPoint(30.0, $this->baseTime->modify('+2 hours')),
        ];

        $dp = $this->builder->build($this->makeState(), $points, [], [])['data_points'];

        $this->assertSame(3, $dp['count']);
        $this->assertSame(10.0, $dp['min']);
        $this->assertSame(30.0, $dp['max']);
        $this->assertSame(20.0, $dp['avg']);
    }

    public function testUnitIsTakenFromFirstDataPoint(): void
    {
        $points = [$this->makeDataPoint(20.0, $this->baseTime)];

        $dp = $this->builder->build($this->makeState(), $points, [], [])['data_points'];

        $this->assertSame('°C', $dp['unit']);
    }

    public function testOldestAndNewestAreFirstAndLastMeasuredAt(): void
    {
        $first = $this->baseTime;
        $last  = $this->baseTime->modify('+5 hours');

        $points = [
            $this->makeDataPoint(10.0, $first),
            $this->makeDataPoint(15.0, $this->baseTime->modify('+2 hours')),
            $this->makeDataPoint(20.0, $last),
        ];

        $dp = $this->builder->build($this->makeState(), $points, [], [])['data_points'];

        $this->assertSame($first->format(\DateTimeInterface::ATOM), $dp['oldest']);
        $this->assertSame($last->format(\DateTimeInterface::ATOM), $dp['newest']);
    }

    // =========================================================================
    // History
    // =========================================================================

    public function testHistoryIsEmptyWhenNoneProvided(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame([], $result['previous_analyses']);
    }

    public function testHistoryIsLimitedToThreeEntries(): void
    {
        $history = array_fill(0, 5, $this->makeAnalysisResult());

        $result = $this->builder->build($this->makeState(), [], $history, []);

        $this->assertCount(3, $result['previous_analyses']);
    }

    public function testHistoryWithFewerThanThreeEntriesIsNotTruncated(): void
    {
        $history = array_fill(0, 2, $this->makeAnalysisResult());

        $result = $this->builder->build($this->makeState(), [], $history, []);

        $this->assertCount(2, $result['previous_analyses']);
    }

    public function testHistoryEntryContainsRequiredFields(): void
    {
        $result = $this->builder->build($this->makeState(), [], [$this->makeAnalysisResult()], []);
        $entry  = $result['previous_analyses'][0];

        $this->assertArrayHasKey('period_from', $entry);
        $this->assertArrayHasKey('period_to', $entry);
        $this->assertArrayHasKey('status', $entry);
        $this->assertArrayHasKey('summary', $entry);
        $this->assertArrayHasKey('recommendation', $entry);
    }

    // =========================================================================
    // General context structure
    // =========================================================================

    public function testSensorIdentifierIsPassedThroughFromState(): void
    {
        $state  = $this->makeState(sensorId: 'my-boiler-sensor-99');
        $result = $this->builder->build($state, [], [], []);

        $this->assertSame('my-boiler-sensor-99', $result['sensor_identifier']);
    }

    public function testSensorTypeIsResolvedFromFirstDataPoint(): void
    {
        $points = [$this->makeDataPoint(20.0, $this->baseTime, SensorType::Temperature)];

        $result = $this->builder->build($this->makeState(), $points, [], []);

        $this->assertSame('Temperature', $result['sensor_type']);
    }

    // =========================================================================
    // Sensor notes
    // =========================================================================

    public function testEmptyNotesReturnsNoNotesAvailableStructure(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], []);

        $this->assertSame(['note' => 'No additional notes available'], $result['additionalNotes']);
    }

    public function testSingleNoteIsIncluded(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], [$this->makeNote()]);

        $this->assertCount(1, $result['additionalNotes']);
    }

    public function testNotesAreLimitedToThreeEntries(): void
    {
        $notes = array_fill(0, 5, $this->makeNote());

        $result = $this->builder->build($this->makeState(), [], [], $notes);

        $this->assertCount(3, $result['additionalNotes']);
    }

    public function testNotesWithFewerThanThreeEntriesAreNotTruncated(): void
    {
        $notes = array_fill(0, 2, $this->makeNote());

        $result = $this->builder->build($this->makeState(), [], [], $notes);

        $this->assertCount(2, $result['additionalNotes']);
    }

    public function testNoteEntryContainsRequiredFields(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], [$this->makeNote()]);
        $entry  = $result['additionalNotes'][0];

        $this->assertArrayHasKey('created_at', $entry);
        $this->assertArrayHasKey('created_by', $entry);
        $this->assertArrayHasKey('note', $entry);
    }

    public function testNoteCreatedByIsSerializedAsEnumValue(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], [$this->makeNote(creator: SensorNoteCreator::Claude)]);

        $this->assertSame('Claude', $result['additionalNotes'][0]['created_by']);
    }

    public function testNoteContentIsPreserved(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], [$this->makeNote('Temperature rising unusually fast.')]);

        $this->assertSame('Temperature rising unusually fast.', $result['additionalNotes'][0]['note']);
    }

    public function testNoteCreatedAtIsPreservedAsDateTimeImmutable(): void
    {
        $result = $this->builder->build($this->makeState(), [], [], [$this->makeNote()]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $result['additionalNotes'][0]['created_at']);
    }
}
