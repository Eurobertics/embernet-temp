<?php

namespace EmberNet\Ai\Service;

use EmberNet\Ai\Dto\AiAnalysisResultDto;
use EmberNet\Ai\Dto\AnalysisStateDto;
use EmberNet\Ai\Dto\SensorDataPointDto;
use EmberNet\Ai\Dto\SensorNotesDto;
use EmberNet\Ai\Enum\SensorType;
use EmberNet\Ai\Enum\ResultStatus;
use EmberNet\Ai\Enum\SensorUnit;
use EmberNet\Core\Enum\SensorNoteCreator;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class CoreApiClient
{
    public function __construct(
        private readonly string $authToken,
        private readonly string $coreApiUrl,
        private readonly HttpClientInterface $httpClient
    )
    {
    }

    public function getAnalysisState(): array
    {
        $dataArray = $this->buildApiRequest('GET', '/api/v1/analysis-states');
        $dtoArray = [];
        foreach ($dataArray as $data) {
            $dtoArray[] = new AnalysisStateDto(
                $data['sensor_identifier'],
                isset($data['last_analysis_at']) ? new \DateTimeImmutable($data['last_analysis_at']) : null,
                $data['unanalysed_points_count'],
                isset($data['next_analysis_due_at']) ? new \DateTimeImmutable($data['next_analysis_due_at']) : null
            );
        }
        return $dtoArray;
    }

    public function getSensorDataPoints(string $sensor_identifier, ?int $limit = null): array
    {
        $params = ['sensor_identifier' => $sensor_identifier];
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        $dataArray = $this->buildApiRequest('GET', '/api/v1/sensor-datapoints', $params);
        $dtoArray = [];
        foreach ($dataArray as $data) {
            $dtoArray[] = new SensorDataPointDto(
                new \DateTimeImmutable($data['created_at']),
                new \DateTimeImmutable($data['measured_at']),
                $data['sensor_identifier'],
                SensorType::tryFrom($data['sensor_type']) ?? SensorType::Unknown,
                $data['value'],
                SensorUnit::tryFrom($data['unit']) ?? SensorUnit::Unknown,
                isset($data['ai_analysed_at']) ? new \DateTimeImmutable($data['ai_analysed_at']) : null
            );
        }
        return $dtoArray;
    }

    public function getAnalysisHistory(string $sensor_identifier, SensorType $sensor_type, ?int $limit = null): array
    {
        $params = ['sensor_identifier' => $sensor_identifier];
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        $dataArray = $this->buildApiRequest('GET', '/api/v1/analysis-history', $params);
        $dtoArray = [];
        foreach ($dataArray as $data) {
            $dtoArray[] = new AiAnalysisResultDto(
                $data['sensor_identifier'],
                $sensor_type,
                new \DateTimeImmutable($data['analysis_period_from']),
                new \DateTimeImmutable($data['analysis_period_to']),
                ResultStatus::tryFrom($data['status']) ?? ResultStatus::UNKNOWN,
                $data['summary'],
                $data['findings'],
                $data['anomalies'],
                $data['recommendation'],
                $data['model_used'],
                (float) $data['confidence']
            );
        }
        return $dtoArray;
    }

    public function getSensorNotes(string $sensor_identifier, ?int $limit = null): array
    {
        $params = ['sensor_identifier' => $sensor_identifier];
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        $dataArray = $this->buildApiRequest('GET', '/api/v1/sensor-notes', $params);
        $dtoArray = [];
        foreach ($dataArray as $data) {
            $dtoArray[] = new SensorNotesDto(
                $data['created_at'],
                $sensor_identifier,
                SensorNoteCreator::tryFrom($data['created_by']) ?? SensorNoteCreator::Unknown,
                $data['note']
            );
        }
        return $dtoArray;
    }

    // TODO: Implment aggreated stats if needed later.
    public function getAggregatedStats(): void
    {
        throw new \RuntimeException("Not implemented!");
    }

    public function postAnalysisResult(AiAnalysisResultDto $result): void
    {
        $this->buildApiRequest('POST', '/api/v1/analysis-results', [], json_encode([
            'sensor_identifier'    => $result->sensor_identifier,
            'sensor_type'          => $result->sensor_type->value,
            'analysis_period_from' => $result->analysis_period_from->format(\DateTimeInterface::ATOM),
            'analysis_period_to'   => $result->analysis_period_to->format(\DateTimeInterface::ATOM),
            'status'               => $result->status->value,
            'summary'              => $result->summary,
            'findings'             => $result->findings,
            'anomalies'            => $result->anomalies,
            'recommendation'       => $result->recommendation,
            'model_used'           => $result->model_used,
            'confidence'           => $result->confidence
        ]));
    }

    private function buildApiRequest(string $method, string $uri, array $params = [], ?string $body = null): array
    {
        $urlParams = '';
        if(count($params) > 0) {
            $urlParams = "?".http_build_query($params);
        }

        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . trim($this->authToken),
                'Content-Type' => "application/json"
            ]
        ];
        if($body !== null) {
            $options['json'] = json_decode($body, true);
        }

        $response = $this->httpClient->request(
            $method,
            rtrim($this->coreApiUrl, '/').'/'.ltrim($uri, '/').$urlParams,
            $options
        );

        $content = json_decode($response->getContent(false), true);
        if ($response->getStatusCode() !== 200 || $content['status'] !== 'ok') {
            throw new \RuntimeException("Error got bad response from EmberNet-Core-API: ".$content['message'] ?? 'no message');
        }

        return !empty($content['data']) ? $content['data'] : [];
    }
}
