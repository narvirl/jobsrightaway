<?php

namespace App\Enums;

/**
 * Moderation state of a job posted directly by an employer (scraped jobs have none).
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'In review',
            self::Approved => 'Live',
            self::Rejected => 'Not approved',
            self::Closed => 'Closed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Approved => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-800',
            self::Closed => 'bg-ink-100 text-ink-600',
        };
    }
}
