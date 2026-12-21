<?php

namespace EmberNet\Core\Enum;

enum AiRole: string
{
    case System = 'system';
    case Assistant = 'assistant';
    case User = 'user';
    case ToolCall = 'tool_call';
    case ToolResult = 'tool_result';
}
