<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Staff\EnquiryController;
use App\Models\NewsletterSubscriber;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Super admin > Newsletter (F24; DEC-052, DEC-109): counts, list and CSV of active subscribers. */
class NewsletterController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['active', 'waiting', 'unsubscribed'], true) ? $request->query('status') : null;
        $q = NewsletterSubscriber::query()
            ->when($status === 'active', fn ($w) => $w->active())
            ->when($status === 'waiting', fn ($w) => $w->whereNull('confirmed_at')->whereNull('unsubscribed_at'))
            ->when($status === 'unsubscribed', fn ($w) => $w->whereNotNull('unsubscribed_at'));

        return view('admin.newsletter', [
            'status' => $status,
            'counts' => [
                'active' => NewsletterSubscriber::active()->count(),
                'waiting' => NewsletterSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
                'unsubscribed' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->count(),
            ],
            'subscribers' => $q->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    /** Active subscribers only, each with their own unsubscribe link for the mail program. */
    public function export(Request $request): StreamedResponse
    {
        ActivityLog::record($request->user(), 'newsletter.exported');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Email', 'Confirmed', 'Signed up from', 'Unsubscribe link'], escape: '');
            NewsletterSubscriber::active()->oldest('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    fputcsv($out, array_map([EnquiryController::class, 'cell'], [
                        $s->email, $s->confirmed_at->timezone(config('app.timezone'))->format('Y-m-d H:i'), (string) $s->source, $s->unsubscribeUrl(),
                    ]), escape: '');
                }
            });
            fclose($out);
        }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
