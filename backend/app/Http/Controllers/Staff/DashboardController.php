<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\ActivityLabels;
use App\Support\DashboardStats;
use App\Support\DiskUsage;
use App\Support\Maintenance;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin and agent home pages (B15, DEC-065, DEC-117). */
class DashboardController extends Controller
{
    public function admin(Request $request): View
    {
        Maintenance::catchUp(); // fallbacks when cron isn't running (B12, DEC-106)
        $user = $request->user();
        $super = $user->isSuperAdmin();

        return view('admin.dashboard', [
            'todo' => DashboardStats::adminTodo($user),
            'health' => $super ? DashboardStats::health() : null,
            'usage' => $super ? DiskUsage::summary() : null, // disk limit on the Basic plan (B6)
            'recent' => DashboardStats::recent(10, ActivityLabels::CONTENT_GROUPS),
        ]);
    }

    public function agent(Request $request): View
    {
        Maintenance::catchUp();

        return view('agent.dashboard', DashboardStats::agent($request->user()));
    }
}
