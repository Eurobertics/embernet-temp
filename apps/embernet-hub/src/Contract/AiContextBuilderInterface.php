<?php

namespace EmberNet\Hub\Contract;

interface AiContextBuilderInterface
{
    public function buildContext(string $conversationId, string $message): array;

    /**
     * Builds a context for an autonomous proactive task — no message history,
     * proactive_preprompt + base_prompt as system, executePrompt as user turn.
     */
    public function buildProactiveContext(string $conversationId, string $executePrompt): array;
}
