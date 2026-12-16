<?php

namespace App\Enums;

enum ParticipantStatus: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Declined = 'declined';
    case Hidden = 'hidden';

    /** The word people see on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::Approved => 'Live',
            self::Declined => 'Declined',
            self::Hidden => 'Hidden',
        };
    }

    /** Color group used by the status-label component. */
    public function tone(): string
    {
        return match ($this) {
            self::Waiting => 'wait',
            self::Approved => 'good',
            self::Declined => 'bad',
            self::Hidden => 'neutral',
        };
    }
}
