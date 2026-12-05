<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Assigned = 'assigned';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::InReview => 'In review',
            default => ucfirst(str_replace('_', ' ', $this->value)),
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::PendingPayment, self::Paid, self::Assigned, self::InReview], true);
    }
}
