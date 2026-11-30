<?php

namespace App\Support;

use App\Models\AgentApplication;
use App\Models\BlogPost;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Numbers and lists for the admin and agent home pages (B15, DEC-117). */
class DashboardStats
{
    /** Items waiting for action, each with a link. Only what this admin may open. */
    public static function adminTodo(User $user): array
    {
        $todo = [];
        if ($user->can('manage-agents')) {
            $todo[] = ['label' => 'Agent applications to review', 'count' => AgentApplication::whereIn('status', ['submitted', 'under_review'])->count(), 'url' => route('admin.agents.applications')];
        }
        if ($user->can('approve-listings')) {
            $todo[] = ['label' => 'Listings waiting for approval', 'count' => Property::where('publication', 'pending_review')->count(), 'url' => route('admin.listings.index', ['status' => 'pending_review'])];
        }
        if ($user->can('view-all-leads')) {
            $todo[] = ['label' => 'New enquiries', 'count' => Enquiry::where('status', 'new')->count(), 'url' => route('admin.enquiries.index', ['status' => 'new'])];
            $todo[] = ['label' => 'Enquiries due for follow-up', 'count' => Enquiry::where('status', 'pending_follow_up')->count(), 'url' => route('admin.enquiries.index', ['status' => 'pending_follow_up'])];
        }
        if ($user->can('manage-content')) {
            // Locations agents typed in on the listing form (B21, DEC-124)
            $todo[] = ['label' => 'New locations to review', 'count' => Location::where('is_reviewed', false)->count(), 'url' => route('admin.lists.index', ['locations', 'show' => 'review'])];
            $todo[] = ['label' => 'Articles scheduled', 'count' => BlogPost::where('status', 'scheduled')->where('published_at', '>', now())->count(), 'url' => route('admin.insights.index', ['status' => 'scheduled']), 'info' => true];
        }

        return $todo;
    }

    /** Site health checks for the Super admin: exchange rate age, scheduled tasks, failed emails. */
    public static function health(): array
    {
        $rate = ExchangeRates::current();
        $rateDays = $rate ? (int) $rate->rate_date->startOfDay()->diffInDays(now()->startOfDay()) : null;
        $lastRun = CronStatus::lastRun();
        $failed = DB::table('failed_jobs')->count();

        return [
            [
                'ok' => $rate !== null && $rateDays <= 7,
                'label' => 'Exchange rate',
                'text' => $rate ? '1 USD = '.number_format((float) $rate->rate, 2).' TZS, dated '.$rate->rate_date->format('j M Y').($rateDays > 7 ? " ({$rateDays} days old)" : '') : 'No rate yet: prices show in one currency only',
                'url' => route('admin.exchange-rate.index'),
            ],
            [
                'ok' => CronStatus::running(),
                'label' => 'Scheduled tasks',
                'text' => CronStatus::running() ? 'Running (last run '.$lastRun->diffForHumans().')' : ($lastRun ? 'Last run '.$lastRun->diffForHumans().': the site uses its fallbacks' : 'Cron job not set up yet: the site uses its fallbacks'),
                'url' => route('admin.email.index'),
            ],
            [
                'ok' => $failed === 0,
                'label' => 'Emails',
                'text' => $failed === 0 ? 'No failed emails' : $failed.' email'.($failed > 1 ? 's' : '').' failed to send',
                'url' => route('admin.email.index'),
            ],
        ];
    }

    /** Recent activity rows with who and what, newest first. */
    public static function recent(int $limit = 10, ?array $groups = null): Collection
    {
        $q = DB::table('activity_log')->leftJoin('users', 'users.id', '=', 'activity_log.user_id')
            ->select('activity_log.*', 'users.name as user_name')->orderByDesc('activity_log.id')->limit($limit);
        if ($groups) {
            $q->where(function ($w) use ($groups) {
                foreach ($groups as $g) {
                    $w->orWhere('action', 'like', $g.'.%');
                }
            });
        }

        return self::present($q->get());
    }

    public static function present(Collection $rows): Collection
    {
        return $rows->map(function ($r) {
            $details = $r->details ? (json_decode($r->details, true) ?: []) : [];

            return (object) [
                'when' => Carbon::parse($r->created_at)->timezone(config('app.timezone')),
                'who' => $r->user_name ?? ($r->user_id ? 'Removed user' : 'Website or system'),
                'action' => $r->action,
                'label' => ActivityLabels::label($r->action).(isset($details['summary']) ? ' ('.$details['summary'].')' : ''),
                'subject' => ActivityLabels::subject($r->subject_type, $r->subject_id ? (int) $r->subject_id : null, $details),
            ];
        });
    }

    /** An agent's listing counts, sent-back listings and latest leads. */
    public static function agent(User $agent): array
    {
        $mine = Property::where('agent_id', $agent->id);
        $leads = Enquiry::query()->visibleTo($agent);

        return [
            'counts' => (clone $mine)->selectRaw('publication, count(*) as n')->groupBy('publication')->pluck('n', 'publication'),
            'sentBack' => (clone $mine)->where('publication', 'draft')->whereNotNull('review_comment')->with('translations')->latest('updated_at')->get(),
            'newLeads' => (clone $leads)->where('status', 'new')->count(),
            'followUps' => (clone $leads)->where('status', 'pending_follow_up')->count(),
            'latestLeads' => (clone $leads)->with('property.translations')->latest('id')->limit(5)->get(),
        ];
    }
}
