<?php

namespace EmberNet\Hub\Service;

use Symfony\Component\Yaml\Yaml;

class ToolDefinitionService
{
    /** @var array<string, array> */
    private array $definitions = [];

    public function __construct(
        private string $mcpConfigPath
    ) {
        $this->loadDefinitions();
    }

    /**
     * Returns OpenAI Responses API compatible tools array
     */
    public function getToolDefinitions(): array
    {
        return array_values(array_map(
            fn(array $def) => $this->buildToolSchema($def),
            $this->definitions
        ));
    }

    /**
     * Returns the handler class for a given tool name
     */
    public function getHandler(string $toolName): string
    {
        if (!isset($this->definitions[$toolName])) {
            throw new \RuntimeException('Unknown tool: ' . $toolName);
        }

        return $this->definitions[$toolName]['handler'];
    }

    public function getDefinition(string $toolName): array
    {
        if (!isset($this->definitions[$toolName])) {
            throw new \RuntimeException('Unknown tool: ' . $toolName);
        }

        return $this->definitions[$toolName];
    }

    private function loadDefinitions(): void
    {
        $files = glob($this->mcpConfigPath . '/*.yaml');
        foreach ($files as $file) {
            $data = Yaml::parseFile($file);
            $data = $this->resolveEnvPlaceholders($data);
            $this->definitions[$data['name']] = $data;
        }
    }

    private function buildToolSchema(array $def): array
    {
        $parameters = $def['parameters'];

        // Leeres properties-Array als Objekt erzwingen
        if (isset($parameters['properties']) && empty($parameters['properties'])) {
            $parameters['properties'] = new \stdClass();
        }

        return [
            'type'        => 'function',
            'name'        => $def['name'],
            'description' => $def['description'],
            'strict'      => $def['strict'] ?? false,
            'parameters'  => $parameters,
        ];
    }

    private function resolveEnvPlaceholders(array $data): array
    {
        if (isset($data['auth']['token_env'])) {
            $envKey = $data['auth']['token_env'];
            $data['auth']['token'] = $_ENV[$envKey]
                ?? throw new \RuntimeException('Missing env variable: ' . $envKey);
        }
        return $data;
    }
}
