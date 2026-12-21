<?php

namespace EmberNet\Hub\Contract;

interface AgentLoopInterface
{
    /**
     * @param callable $onToken fn(string $token): void
     * @param callable $onDone fn(string $conversationId, array $usage): void
     */
    public function run(
        array $context,
        string $conversationId,
        callable $onToken,
        callable $onDone
    ): void;
}
