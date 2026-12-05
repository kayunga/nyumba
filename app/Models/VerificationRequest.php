<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Database\Factories\VerificationRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $listing_id
 * @property int $user_id
 * @property int|null $payment_id
 * @property int|null $assigned_verifier_id
 * @property VerificationStatus $status
 * @property array<string, mixed>|null $checklist
 * @property array<int, array<string, string>>|null $documents
 * @property string|null $notes
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $verified_from
 * @property Carbon|null $verified_until
 */
class VerificationRequest extends Model
{
    /** @use HasFactory<VerificationRequestFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => VerificationStatus::class,
            'checklist' => 'array',
            'documents' => 'array',
            'reviewed_at' => 'datetime',
            'verified_from' => 'datetime',
            'verified_until' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_verifier_id');
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
