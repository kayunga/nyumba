<?php

namespace App\Enums;

enum ListingStatus: string
{
    case Draft = 'draft';
    case Unverified = 'unverified';
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Rented = 'rented';

    /**
     * Whether a listing in this status is visible to tenants.
     */
    public function isLive(): bool
    {
        return in_array($this, [self::Unverified, self::PendingVerification, self::Verified], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Pending verification',
            default => ucfirst($this->value),
        };
    }
}
