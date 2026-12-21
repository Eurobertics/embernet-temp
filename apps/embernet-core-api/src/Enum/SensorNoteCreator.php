<?php

namespace EmberNet\Core\Enum;

enum SensorNoteCreator: string
{
    case Bernd = 'Bernd';
    case Ember = 'Ember';
    case Claude = 'Claude';
    case System = 'System';
    case Unknown = 'Unknown';
}
