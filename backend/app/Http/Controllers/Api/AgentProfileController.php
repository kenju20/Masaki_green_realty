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

        $show = $profile->user->agentDisplay ?? new \App\Models\AgentDisplaySetting;

        return response()->json(['agent' => [
            'slug' => $profile->slug,
            'name' => $show->show_name ? $profile->display_name : 'Masaki Green Realty agent',
            'photo_url' => $show->show_photo ? $profile->photoUrl() : null,
            'bio' => $show->show_bio ? $profile->bio : null,
            'phone' => $show->show_phone ? $profile->phone : null,
            'email' => $show->show_email ? $profile->user->email : null,
            'areas' => $profile->areas,
            'specialty' => $profile->specialty,
        ]]);
    }
}
