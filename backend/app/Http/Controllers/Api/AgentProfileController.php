<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use Illuminate\Http\JsonResponse;

/** Public agent details, only those the admin allows (B4, DEC-019, DEC-086). Used by React in F22. */
class AgentProfileController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $profile = AgentProfile::with(['user.agentDisplay'])->where('slug', $slug)->first();
        abort_unless($profile && $profile->user?->isAgent() && $profile->user->isActive(), 404);

        return response()->json(['agent' => $profile->publicData()]);
    }
}
