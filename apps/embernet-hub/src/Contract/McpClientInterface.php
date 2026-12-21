<?php

namespace EmberNet\Hub\Contract;

interface McpClientInterface
{
    public function execute(array $arguments, array $definition): array;
}
