<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Models\NewsletterSubscriber;
use App\Support\ActivityLog;
use Illuminate\Console\Command;

/**
 * Daily privacy clean-up (B18, DEC-120), as the Privacy Policy promises:
 * - enquiries Closed or Converted with no activity for 24 months are anonymised;
 * - newsletter sign-ups not confirmed within 30 days are deleted (K-025).
 */
class PrivacyClean extends Command
{
    public const ENQUIRY_MONTHS = 24;

    public const UNCONFIRMED_DAYS = 30;

    protected $signature = 'privacy:clean';

    protected $description = 'Anonymise old closed enquiries and delete unconfirmed newsletter sign-ups';

    public function handle(): int
    {
        $cutoff = now()->subMonths(self::ENQUIRY_MONTHS);
        $enquiries = 0;
        Enquiry::whereIn('status', ['closed', 'converted'])
            ->where('name', '!=', Enquiry::ANONYMISED_NAME)
            ->where('updated_at', '<', $cutoff)
            ->whereDoesntHave('notes', fn ($n) => $n->where('created_at', '>=', $cutoff)) // a recent note counts as activity
            ->chunkById(200, function ($batch) use (&$enquiries) {
                foreach ($batch as $e) {
                    $e->anonymise();
                    $enquiries++;
                }
            });

        $newsletter = NewsletterSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')
            ->where('created_at', '<', now()->subDays(self::UNCONFIRMED_DAYS))->delete();

        if ($enquiries || $newsletter) {
            ActivityLog::record(null, 'privacy.cleaned', null, ['enquiries_anonymised' => $enquiries, 'unconfirmed_signups_deleted' => $newsletter]);
        }
        $this->info("Anonymised {$enquiries} enquiry(ies); deleted {$newsletter} unconfirmed newsletter sign-up(s).");

        return self::SUCCESS;
    }
}
