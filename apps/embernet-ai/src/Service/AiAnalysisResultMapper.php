<?php

namespace EmberNet\Ai\Service;

use EmberNet\Ai\Dto\AiAnalysisResultDto;
use EmberNet\Ai\Enum\ResultStatus;
use EmberNet\Ai\Enum\SensorType;

final class AiAnalysisResultMapper
{
    public function __construct(private readonly string $aiModel)
    {
    }
    public function map(string $rawResponse, array $context): AiAnalysisResultDto
    {
        $data = json_decode($this->cleanResponse($rawResponse), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException(
                'AI backend returned invalid JSON: ' . json_last_error_msg()
            );
        }

        $this->validateRequiredFields($data);

        return new AiAnalysisResultDto(
            sensor_identifier: $context['sensor_identifier'],
            sensor_type: SensorType::tryFrom($context['sensor_type']) ?? SensorType::Unknown,
            analysis_period_from: new \DateTimeImmutable($context['analysis_period']['from']),
            analysis_period_to: new \DateTimeImmutable($context['analysis_period']['to']),
            status: ResultStatus::tryFrom($data['status']) ?? ResultStatus::UNKNOWN,
            summary: $data['summary'],
            findings: json_encode($data['findings'] ?? []),
            anomalies: json_encode($data['anomalies'] ?? []),
            recommendation: $data['recommendation'] ?? null,
            model_used: $this->aiModel,
            confidence: (float) ($data['confidence'] ?? 0.0)
        );
    }

    private function cleanResponse(string $raw): string
    {
        // Markdown code blocks entfernen falls Llama sie produziert
        $cleaned = preg_replace('/```json\s*/i', '', $raw);
        $cleaned = preg_replace('/```\s*/', '', $cleaned);
        return trim($cleaned);
    }

    private function validateRequiredFields(array $data): void
    {
        $required = ['status', 'summary', 'findings', 'anomalies', 'confidence'];
        foreach ($required as $field) {
            if (!array_key_exists($field, $data)) {
                throw new \RuntimeException(
                    "AI response missing required field: '{$field}'"
                );
            }
        }
    }
}
