<?php

namespace EmberNet\Hub\Enum;

Enum AiRole: string
{
    case System = 'system';
    case Assistant = 'assistant';
    case User = 'user';
    case ToolCall = 'tool_call';
    case ToolResult = 'tool_result';
}
