<?php

namespace EmberNet\Ai\Enum;

enum ResultStatus: string
{
    case OK = 'ok';
    case WARNING = 'warning';
    case CRITICAL = 'critical';
    case ERROR = 'error';
    case UNKNOWN = 'unknown';
}
