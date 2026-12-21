<?php

namespace EmberNet\Hub\Service;

use EmberNet\Hub\Contract\McpClientInterface;
use EmberNet\Hub\Service\Mcp\CoreApiMcpClient;
use EmberNet\Hub\Service\Mcp\FetchUrlMcpClient;
use EmberNet\Hub\Service\Mcp\WebSearchMcpClient;

class ToolDispatchService
{
    /** @var array<string, McpClientInterface> */
    private array $clientMap;

    public function __construct(
        CoreApiMcpClient $coreApiSensorsMcpClient,
        WebSearchMcpClient $webSearchMcpClient,
        FetchUrlMcpClient $fetchUrlMcpClient
    ) {
        $this->clientMap = [
            CoreApiMcpClient::class => $coreApiSensorsMcpClient,
            WebSearchMcpClient::class => $webSearchMcpClient,
            FetchUrlMcpClient::class => $fetchUrlMcpClient
        ];
    }

    public function dispatch(string $toolName, array $arguments, ToolDefinitionService $toolDefinitionService): array
    {
        $definition = $toolDefinitionService->getDefinition($toolName);
        $handlerClass = $definition['handler'];

        if (!isset($this->clientMap[$handlerClass])) {
            throw new \RuntimeException('No MCP client registered for: ' . $handlerClass);
        }

        return $this->clientMap[$handlerClass]->execute($arguments, $definition);
    }
}
