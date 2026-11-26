<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Writes a row to activity_log (who did what, BACKEND_CHECKLIST §5). */
class ActivityLog
{
    public static function record(?User $user, string $action, ?object $subject = null, array $details = []): void
    {
        DB::table('activity_log')->insert([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'details' => $details ? json_encode($details) : null,
            'created_at' => now(),
        ]);
    }
}
