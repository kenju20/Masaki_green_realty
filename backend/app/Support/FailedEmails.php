<?php

namespace App\Support;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Emails that failed 3 times, for Super admin > Email (B12, DEC-106). Kept 30 days. */
class FailedEmails
{
    private const NAMES = [
        'NewLead' => 'New enquiry (office)', 'LeadForAgent' => 'Lead copy for agent', 'EnquiryReceived' => 'Enquiry confirmation (visitor)',
        'StaffAlert' => 'Alert to admin@', 'ListingReviewed' => 'Listing approved / sent back', 'AgentApplicationUpdate' => 'Agent application update',
        'ResetPasswordEmail' => 'Password reset', 'VerifyEmailMessage' => 'Email verification',
    ];

    /** @return Collection<int, object{uuid: string, email: string, to: string, failed_at: Carbon, reason: string}> */
    public static function all(): Collection
    {
        return DB::table('failed_jobs')->orderByDesc('id')->limit(100)->get()
            ->map(function ($row) {
                $payload = json_decode($row->payload, true) ?: [];
                if (($payload['displayName'] ?? '') === '' || ! str_contains($row->payload, 'SendQueuedNotifications')) {
                    return null;
                }
                [$class, $to] = self::describe($payload);

                return (object) [
                    'uuid' => $row->uuid,
                    'email' => self::NAMES[$class] ?? $class,
                    'to' => $to,
                    'failed_at' => Carbon::parse($row->failed_at),
                    // first line of the error, never the stack trace
                    'reason' => self::reason((string) $row->exception),
                ];
            })->filter()->values();
    }

    public static function retry(string|array $uuids): void
    {
        Artisan::call('queue:retry', ['id' => (array) $uuids]);
        Maintenance::sendWaitingEmailsLater();
    }

    /** First line of the error, never the stack trace or the mail password. */
    private static function reason(string $exception): string
    {
        $line = strtok($exception, "\n") ?: '';
        $line = preg_replace('/^[A-Za-z\\\\]+(Exception|Error): /', '', $line); // drop the technical class name
        $line = preg_replace('# in /\S+:\d+$#', '', $line); // and the server file path
        if (filled($pw = config('mail.mailers.smtp.password'))) {
            $line = str_replace((string) $pw, '***', $line);
        }

        return mb_strimwidth($line, 0, 200, '…');
    }

    /** Email type and recipient, read from our own queue record. */
    private static function describe(array $payload): array
    {
        $class = class_basename((string) ($payload['displayName'] ?? ''));
        try {
            $job = unserialize($payload['data']['command'] ?? '', ['allowed_classes' => true]);
            if ($job instanceof SendQueuedNotifications) {
                $class = class_basename($job->notification);
                $to = collect($job->notifiables)->map(fn ($n) => $n instanceof AnonymousNotifiable
                    ? implode(', ', (array) ($n->routes['mail'] ?? [])) : ($n->email ?? ''))->filter()->implode(', ');

                return [$class, $to ?: '—'];
            }
        } catch (Throwable) {
            // the user or record has since been removed
        }

        return [$class, '—'];
    }
}
