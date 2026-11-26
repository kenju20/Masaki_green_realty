<?php

namespace App\Console\Commands;

use App\Models\AgentApplication;
use App\Support\ActivityLog;
use App\Support\ImageProcessor;
use App\Support\Maintenance;
use Illuminate\Console\Command;

/**
 * Deletes agent applications, and their photos, 1 month after they were rejected (DEC-088, T-009).
 * The only automatic deletion on the site, as approved by the owner. Approved, pending and
 * newer rejected applications are never touched. Daily by the schedule, or when staff open their
 * dashboard if cron isn't running (B12, DEC-106).
 */
class CleanRejectedApplications extends Command
{
    protected $signature = 'applications:clean';

    protected $description = 'Delete agent applications rejected more than 1 month ago, with their photos';

    public function handle(): int
    {
        $count = 0;
        AgentApplication::where('status', 'rejected')
            ->whereNotNull('reviewed_at')
            ->where('reviewed_at', '<', now()->subMonth())
            ->orderBy('id')
            ->each(function (AgentApplication $application) use (&$count) {
                ImageProcessor::delete($application->photo_path, ImageProcessor::AGENT_SIZES);
                $application->delete();
                $count++;
            });
        if ($count) {
            ActivityLog::record(null, 'agent_application.cleaned', null, ['deleted' => $count]);
        }
        Maintenance::markCleanupDone();
        $this->info("Deleted {$count} rejected application(s).");

        return self::SUCCESS;
    }
}
