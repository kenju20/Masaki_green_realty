<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLabels;
use App\Support\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Activity log: who did what and when. Super admin only (B15, DEC-117). */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'user' => ['nullable', 'integer'],
            'group' => ['nullable', 'string', 'in:'.implode(',', array_keys(ActivityLabels::GROUPS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $q = DB::table('activity_log')->leftJoin('users', 'users.id', '=', 'activity_log.user_id')
            ->select('activity_log.*', 'users.name as user_name')->orderByDesc('activity_log.id');
        if (! empty($f['user'])) {
            $q->where('activity_log.user_id', $f['user']);
        }
        if (! empty($f['group'])) {
            $q->where('action', 'like', $f['group'].'.%');
        }
        // stored in the site's time zone (East Africa Time)
        if (! empty($f['from'])) {
            $q->where('activity_log.created_at', '>=', Carbon::parse($f['from'])->startOfDay());
        }
        if (! empty($f['to'])) {
            $q->where('activity_log.created_at', '<=', Carbon::parse($f['to'])->endOfDay());
        }
        $page = $q->paginate(50)->withQueryString();
        $page->setCollection(DashboardStats::present($page->getCollection()));

        return view('admin.activity', [
            'entries' => $page,
            'filters' => $f,
            'people' => User::whereIn('id', DB::table('activity_log')->whereNotNull('user_id')->distinct()->pluck('user_id'))
                ->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }
}
