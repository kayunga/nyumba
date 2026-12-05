<?php

namespace App\Console\Commands;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Notifications\VerificationExpiring;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendRenewalReminders extends Command
{
    protected $signature = 'verifications:remind-renewals';

    protected $description = 'Email landlords whose Verified badge expires soon';

    public function handle(): int
    {
        $days = config('verification.renewal_reminder_days');
        $sent = 0;

        Listing::query()
            ->where('status', ListingStatus::Verified)
            ->whereNotNull('verified_until')
            ->whereBetween('verified_until', [now()->addDays($days - 1), now()->addDays($days)])
            ->each(function (Listing $listing) use (&$sent) {
                $key = "renewal-reminder:{$listing->id}:{$listing->verified_until?->toDateString()}";

                if (Cache::add($key, true, now()->addDays(2))) {
                    $daysLeft = max(0, (int) now()->diffInDays($listing->verified_until, false));
                    $listing->user->notify(new VerificationExpiring($listing, $daysLeft));
                    $sent++;
                }
            });

        $this->info("Sent {$sent} renewal reminder(s).");

        return self::SUCCESS;
    }
}
