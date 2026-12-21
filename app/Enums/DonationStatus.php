<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Created = 'created';
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Reversed = 'reversed';

    /**
     * The only statuses that count toward a total.
     *
     * @return list<self>
     */
    public static function counted(): array
    {
        return [self::Completed, self::PartiallyRefunded, self::Reversed];
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Not finished',
            self::Pending => 'Waiting',
            self::Completed => 'Paid',
            self::Failed => 'Not paid',
            self::Expired => 'Not finished',
            self::PartiallyRefunded => 'Part returned',
            self::Refunded => 'Returned',
            self::Reversed => 'Returned',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Completed => 'good',
            self::Pending => 'wait',
            self::Failed => 'bad',
            default => 'neutral',
        };
    }
}
