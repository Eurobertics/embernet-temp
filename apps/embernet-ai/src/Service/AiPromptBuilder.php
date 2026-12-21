<?php

namespace EmberNet\Ai\Service;

use EmberNet\Ai\Enum\SensorType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

final class AiPromptBuilder
{
    private array $promptConfig;

    // TODO: We should use the symfony way later on (extension or parameter in YAML config)
    public function __construct(
        #[Autowire('%kernel.project_dir%')] string $projectDir
    ) {
        $this->promptConfig = Yaml::parseFile(
            $projectDir . '/config/prompts/ai_prompt.yaml'
        )['embernet_ai']['prompts'];
    }

    public function build(array $context, SensorType $sensorType): array
    {
        return [
            'messages' => [
                [
                    'role'    => 'system',
                    'content' => $this->promptConfig['basePrompt'] . "\n" .
                                 $this->promptConfig['inputFormat'] . "\n" .
                                 $this->promptConfig['outputFormat'] . "\n" .
                                 $this->promptConfig['defaultSensorDataset'] . "\n" .
                                 $this->resolveSensorType($sensorType)
                ],
                [
                    'role'    => 'user',
                    'content' => $this->promptConfig['userPrompt'] . ":\n" .
                                 json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                ]
            ]
        ];
    }

    private function resolveSensorType(SensorType $sensorType): string
    {
        return match($sensorType) {
            SensorType::Temperature => $this->promptConfig['temperaturSensor'],
            default                 => $this->promptConfig['unknownSensor']
        };
    }
}
