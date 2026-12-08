<?php

namespace App\Enums;

enum TrackingEventType: string
{
    case StatusChange = 'STATUS_CHANGE';
    case Checkpoint = 'CHECKPOINT';
    case Exception = 'EXCEPTION';

    public function label(): string
    {
        return match ($this) {
            self::StatusChange => 'Status change',
            self::Checkpoint => 'Checkpoint',
            self::Exception => 'Exception',
        };
    }
}
