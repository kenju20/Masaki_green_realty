<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\TestEmail;
use App\Support\ActivityLog;
use App\Support\CronStatus;
use App\Support\FailedEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

/**
 * Super admin > Email (B11, DEC-105; B12, DEC-106). Shows the mail settings from .env (never the
 * password), sends a test email (SMTP check without SSH), shows whether cron runs the schedule,
 * and lists failed emails with "Try again".
 */
class EmailTestController extends Controller
{
    public function index(Request $request): View
    {
        $mailer = config('mail.default');
        $smtp = config('mail.mailers.smtp');

        return view('admin.email', [
            'settings' => [
                'Sending method' => $mailer === 'smtp' ? 'SMTP' : $mailer.($mailer === 'log' ? ' (written to the log file, not sent)' : ''),
                'Server' => $mailer === 'smtp' ? ($smtp['host'] ?? '—').':'.($smtp['port'] ?? '—').' ('.($smtp['scheme'] ?? 'no encryption setting').')' : '—',
                'Sign-in name' => $mailer === 'smtp' ? ($smtp['username'] ?: '—') : '—',
                'Password' => $mailer === 'smtp' ? (filled($smtp['password'] ?? null) ? 'set in .env' : 'missing: add MAIL_PASSWORD to .env') : '—',
                'Sent from' => config('mail.from.name').' <'.config('mail.from.address').'>',
            ],
            'to' => old('to', $request->user()->email),
            'lastRun' => CronStatus::lastRun(),
            'cronRunning' => CronStatus::running(),
            'waiting' => DB::table('jobs')->count(),
            'failed' => FailedEmails::all(),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email', 'max:255']]);
        try {
            Notification::route('mail', $data['to'])->notify(new TestEmail);
        } catch (Throwable $e) {
            ActivityLog::record($request->user(), 'email.test_failed');

            return back()->withInput()->withErrors(['to' => 'The test email could not be sent: '.$this->reason($e).' Check the MAIL_ settings in .env.']);
        }
        ActivityLog::record($request->user(), 'email.test_sent', null, ['to' => $data['to']]);

        return back()->with('status', config('mail.default') === 'log'
            ? 'Test email written to the log file (MAIL_MAILER=log). Nothing was sent.'
            : "Test email sent to {$data['to']}. If it doesn't arrive in a few minutes, check the spam folder.");
    }

    /** "Try again" on one failed email, or on all of them (B12, DEC-106). */
    public function retry(Request $request, ?string $uuid = null): RedirectResponse
    {
        $ids = $uuid ? [$uuid] : FailedEmails::all()->pluck('uuid')->all();
        if ($uuid && ! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            abort(404);
        }
        if ($ids) {
            FailedEmails::retry($ids);
            ActivityLog::record($request->user(), 'email.retried', null, ['count' => count($ids)]);
        }

        return back()->with('status', count($ids) === 1 ? 'The email will be sent again.' : count($ids).' emails will be sent again.');
    }

    /** The server's message, without the password or long stack details. */
    private function reason(Throwable $e): string
    {
        $msg = str_replace((string) config('mail.mailers.smtp.password'), '***', $e->getMessage());

        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $msg)), 0, 240, '…');
    }
}
