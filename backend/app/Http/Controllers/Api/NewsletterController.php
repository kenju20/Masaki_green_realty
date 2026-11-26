<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Notifications\NewsletterConfirm;
use App\Support\ActivityLog;
use App\Support\Mailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Newsletter sign-up, confirmation and unsubscribe (F24; DEC-052, DEC-109).
 * The answer to a sign-up is always the same, so the form never reveals who is on the list.
 */
class NewsletterController extends Controller
{
    public const OK = 'Thank you. Please check your inbox and click the link to confirm your subscription.';

    public function subscribe(Request $request): JsonResponse
    {
        if (filled($request->input('website'))) { // spam trap
            return response()->json(['message' => self::OK], 201);
        }
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'consent' => ['accepted'],
            'source' => ['nullable', Rule::in(['home', 'footer'])],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'consent.accepted' => 'Please tick the box to agree to receive our emails.',
        ]);
        $email = strtolower(trim($data['email']));
        $s = NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($s->exists && $s->status() === 'active') {
            return response()->json(['message' => self::OK], 201); // already subscribed: nothing to do
        }
        // Waiting: don't send another confirmation within 10 minutes
        if ($s->exists && $s->status() === 'waiting' && $s->updated_at?->gt(now()->subMinutes(10))) {
            return response()->json(['message' => self::OK], 201);
        }
        $s->source = $data['source'] ?? $s->source;
        $s->consent_at = now();
        $s->confirmed_at = null;
        $s->unsubscribed_at = null;
        $s->save();
        Mailer::send($email, new NewsletterConfirm($s));

        return response()->json(['message' => self::OK], 201);
    }

    /** From the email link (signed, 7 days). Sends the visitor to the website's result page. */
    public function confirm(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $page = rtrim(config('app.url'), '/').'/newsletter/confirmed';
        if (! $request->hasValidSignature() || $subscriber->status() === 'unsubscribed') {
            return redirect()->away($page.'?link=invalid');
        }
        if ($subscriber->confirmed_at === null) {
            $subscriber->confirmed_at = now();
            $subscriber->save();
            ActivityLog::record(null, 'newsletter.confirmed', $subscriber);
        }

        return redirect()->away($page);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:48']]);
        $s = NewsletterSubscriber::where('unsubscribe_token', $data['token'])->first();
        if (! $s) {
            return response()->json(['message' => 'This unsubscribe link is not valid. It may have been mistyped.'], 404);
        }
        if ($s->unsubscribed_at === null) {
            $s->unsubscribed_at = now();
            $s->save();
            ActivityLog::record(null, 'newsletter.unsubscribed', $s);
        }

        return response()->json(['message' => 'You have been unsubscribed. You won\'t receive our newsletter any more.']);
    }
}
