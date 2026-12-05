<?php

namespace App\Console\Commands;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Notifications\VerificationExpired;
use App\Services\Verification\VerificationWorkflow;
use Illuminate\Console\Command;

class ExpireVerifications extends Command
{
    protected $signature = 'verifications:expire';

    protected $description = 'Move verified listings whose badge has lapsed to expired';

    public function handle(VerificationWorkflow $workflow): int
    {
        $due = Listing::query()
            ->where('status', ListingStatus::Verified)
            ->whereNotNull('verified_until')
            ->where('verified_until', '<', now())
            ->get();

        $count = $workflow->expireDue();

        $due->each(fn (Listing $listing) => $listing->user->notify(new VerificationExpired($listing->refresh())));

        $this->info("Expired {$count} verification(s).");

        return self::SUCCESS;
    }
}
