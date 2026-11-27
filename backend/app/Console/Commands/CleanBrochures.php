<?php

namespace App\Console\Commands;

use App\Support\Brochure;
use Illuminate\Console\Command;

/** Deletes saved brochure PDFs not downloaded for 30 days (B16, DEC-118). */
class CleanBrochures extends Command
{
    protected $signature = 'brochures:clean {--days=30}';

    protected $description = 'Delete saved property brochures that have not been used for a while';

    public function handle(): int
    {
        $n = Brochure::clean((int) $this->option('days'));
        $this->info("Deleted {$n} old brochure file(s).");

        return self::SUCCESS;
    }
}
