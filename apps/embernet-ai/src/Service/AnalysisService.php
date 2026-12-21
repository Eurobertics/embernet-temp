<?php

namespace EmberNet\Ai\Service;

use EmberNet\Ai\Dto\AnalysisStateDto;
use EmberNet\Ai\Enum\SensorType;

final class AnalysisService
{
    private array $runningAnalysis = [];

    public function __construct(
        private readonly CoreApiClient $coreApiClient,
        private readonly AnalysisContextBuilder $contextBuilder,
        private readonly AiPromptBuilder $promptBuilder,
        private readonly AiBackendClient $aiBackendClient,
        private readonly AiAnalysisResultMapper $resultMapper
    )
    {
    }
    public function runAnalysis(\Closure $callback): void
    {
        $callback("[embernet-core-api]: Getting new analysis state of sensors...");
        $analysisStateData = $this->coreApiClient->getAnalysisState();

        /** @var AnalysisStateDto $analysisStateDto */
        foreach ($analysisStateData as $analysisStateDto) {
            $identifier = $analysisStateDto->sensor_identifier;
            $callback("[embernet-core-api]: Getting history data of sensor identifier ".$identifier);

            if (isset($this->runningAnalysis[$identifier])) {
                $callback("[embernet-ai]: Skipping ".$identifier." - analysis already running...");
                continue;
            }
            $this->runningAnalysis[$identifier] = true;

            try {
                $callback("[embernet-ai]: Getting data for analysis...");

                $sensorDataHistory = $this->coreApiClient->getSensorDataPoints($analysisStateDto->sensor_identifier);
                $sensorType = !empty($sensorDataHistory) ? $sensorDataHistory[0]->sensor_type : SensorType::Unknown;
                $analysisHistory = $this->coreApiClient->getAnalysisHistory($analysisStateDto->sensor_identifier, $sensorType);
                $sensorNotes = $this->coreApiClient->getSensorNotes($analysisStateDto->sensor_identifier);

                $dataToBeAnalysed = $this->contextBuilder->build($analysisStateDto, $sensorDataHistory, $analysisHistory, $sensorNotes);

                $callback("[embernet-ai]: Creating prompt and context...");
                $aiAnalysePrompt = $this->promptBuilder->build($dataToBeAnalysed, $sensorType);

                $callback("[embernet-ai]: AI is analysing...");
                $aiRawAnalysisResponse = $this->aiBackendClient->chat($aiAnalysePrompt['messages']);

                $callback("[embernet-ai]: Mapping AI response...");
                $mappedResult = $this->resultMapper->map($aiRawAnalysisResponse, $dataToBeAnalysed);

                $callback("[embernet-core-api]: Saving analysis result...");
                $this->coreApiClient->postAnalysisResult($mappedResult);
            } finally {
                unset($this->runningAnalysis[$identifier]);
            }
        }
    }
}
