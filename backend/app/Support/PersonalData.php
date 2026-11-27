<?php

namespace App\Support;

use App\Models\AgentApplication;
use App\Models\AgentProfile;
use App\Models\Enquiry;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Personal data requests under the Personal Data Protection Act 2022 (B18, DEC-120):
 * find everything held about one visitor by email or phone, download it, or delete it.
 * Covers client accounts, enquiries (with staff notes), newsletter and agent applications.
 * Staff accounts and agents are managed on their own pages and are not touched here.
 */
class PersonalData
{
    /** Phone numbers match on their last 9 digits, so +255 712 345 678 and 0712345678 are the same. */
    public static function phoneKey(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);

        return strlen($d) >= 9 ? substr($d, -9) : null;
    }

    /** @return array{query:string, email:?string, phone:?string} */
    public static function parse(string $query): array
    {
        $q = trim($query);
        $email = filter_var($q, FILTER_VALIDATE_EMAIL) ? Str::lower($q) : null;

        return ['query' => $q, 'email' => $email, 'phone' => $email ? null : self::phoneKey($q)];
    }

    /** @return array{clients:Collection, enquiries:Collection, newsletter:Collection, applications:Collection} */
    public static function find(string $query): array
    {
        ['email' => $email, 'phone' => $phone] = self::parse($query);
        if (! $email && ! $phone) {
            return ['clients' => collect(), 'enquiries' => collect(), 'newsletter' => collect(), 'applications' => collect()];
        }
        // email: exact match, any letter case; phone: same last 9 digits, however it was typed
        $match = function ($q) use ($email, $phone) {
            if ($email) {
                return $q->whereRaw('LOWER(email) = ?', [$email]);
            }
            $ids = (clone $q)->whereNotNull('phone')->get(['id', 'phone'])->filter(fn ($r) => self::phoneKey($r->phone) === $phone)->pluck('id');

            return $q->whereKey($ids);
        };

        return [
            'clients' => $match(User::query()->where('role', 'client'))->get(),
            'enquiries' => $match(Enquiry::query())->with(['notes', 'property'])->orderBy('id')->get()->reject(fn ($e) => $e->isAnonymised())->values(),
            'newsletter' => $email ? NewsletterSubscriber::whereRaw('LOWER(email) = ?', [$email])->get() : collect(),
            'applications' => $match(AgentApplication::query())->orderBy('id')->get(),
        ];
    }

    public static function isEmpty(array $found): bool
    {
        return collect($found)->every(fn ($c) => $c->isEmpty());
    }

    /** Everything found, as plain data for the download. */
    public static function export(string $query): array
    {
        $f = self::find($query);
        $date = fn ($d) => $d?->timezone(config('app.timezone'))->toIso8601String();

        return [
            'prepared_by' => config('company.name'),
            'prepared_at' => now()->toIso8601String(),
            'searched_for' => self::parse($query)['query'],
            'client_accounts' => $f['clients']->map(fn ($u) => [
                'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'status' => $u->status,
                'email_verified_at' => $date($u->email_verified_at), 'created_at' => $date($u->created_at), 'last_login_at' => $date($u->last_login_at),
            ])->all(),
            'enquiries' => $f['enquiries']->map(fn ($e) => [
                'date' => $date($e->created_at), 'name' => $e->name, 'email' => $e->email, 'phone' => $e->phone,
                'about' => $e->property?->reference ?? $e->type_label, 'message' => $e->message, 'status' => Enquiry::STATUSES[$e->status] ?? $e->status,
                'consent_at' => $date($e->consent_at),
                'notes_by_our_team' => $e->notes->sortBy('id')->map(fn ($n) => ['date' => $date($n->created_at), 'note' => $n->note])->values()->all(),
            ])->all(),
            'newsletter' => $f['newsletter']->map(fn ($s) => [
                'email' => $s->email, 'signed_up_at' => $date($s->created_at), 'consent_at' => $date($s->consent_at),
                'confirmed_at' => $date($s->confirmed_at), 'unsubscribed_at' => $date($s->unsubscribed_at), 'source' => $s->source,
            ])->all(),
            'agent_applications' => $f['applications']->map(fn ($a) => [
                'date' => $date($a->created_at), 'name' => $a->name, 'email' => $a->email, 'phone' => $a->phone,
                'bio' => $a->bio, 'areas' => $a->areas, 'specialty' => $a->specialty, 'status' => $a->status,
                'photo' => $a->photo_path ? 'yes (kept with the application)' : 'no',
            ])->all(),
        ];
    }

    /**
     * Delete what was found: client accounts are removed, enquiries are anonymised (the counts stay
     * for reports, the staff notes go), newsletter entries and agent applications are deleted.
     *
     * @return array<string,int> how many of each
     */
    public static function erase(string $query): array
    {
        $f = self::find($query);

        return DB::transaction(function () use ($f) {
            foreach ($f['enquiries'] as $e) {
                $e->anonymise();
            }
            foreach ($f['clients'] as $u) {
                DB::table('password_reset_tokens')->where('email', $u->email)->delete();
                $u->delete();
            }
            foreach ($f['newsletter'] as $s) {
                $s->delete();
            }
            foreach ($f['applications'] as $a) {
                if ($a->photo_path && ! AgentProfile::where('photo_path', $a->photo_path)->exists()) {
                    ImageProcessor::delete($a->photo_path, ImageProcessor::AGENT_SIZES); // an agent's own profile photo stays
                }
                $a->delete();
            }

            return ['client_accounts' => $f['clients']->count(), 'enquiries' => $f['enquiries']->count(),
                'newsletter' => $f['newsletter']->count(), 'agent_applications' => $f['applications']->count()];
        });
    }
}
