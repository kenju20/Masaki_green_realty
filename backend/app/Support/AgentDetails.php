<?php

namespace App\Support;

use App\Models\AgentApplication;
use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * An agent's public details, edited by the agent (My profile) or by an admin (B15, DEC-117).
 * Changes show on the website straight away; which details are shown stays the admin's choice (DEC-086).
 * The web address (slug) never changes, so shared links keep working.
 */
class AgentDetails
{
    public const RULES = [
        'display_name' => ['required', 'string', 'max:120'],
        'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,30}$/'],
        'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        'remove_photo' => ['nullable', 'boolean'],
        'bio' => ['nullable', 'string', 'max:2000'],
        'areas' => ['nullable', 'string', 'max:500'],
        'specialty' => ['nullable', 'string', 'max:160'],
    ];

    public static function update(Request $request, User $agent, User $by): AgentProfile
    {
        $data = $request->validate(self::RULES, ['phone.regex' => 'Enter a phone number with digits only, e.g. +255 700 000 000.']);
        $profile = $agent->agentProfile ?? new AgentProfile(['display_name' => $agent->name]);
        if (! $profile->exists) {
            $profile->slug = AgentProfile::uniqueSlug($data['display_name']);
        }
        $profile->fill(collect($data)->only(['display_name', 'phone', 'bio', 'areas', 'specialty'])->all());

        $old = $profile->photo_path;
        if ($request->hasFile('photo')) {
            $profile->photo_path = ImageProcessor::store($request->file('photo')->getRealPath(), 'agents', ImageProcessor::AGENT_SIZES)['path'];
        } elseif ($request->boolean('remove_photo')) {
            $profile->photo_path = null;
        }
        $changed = array_keys($profile->getDirty());
        $agent->agentProfile()->save($profile);
        if ($old && $old !== $profile->photo_path && ! AgentApplication::where('photo_path', $old)->exists()) {
            ImageProcessor::delete($old, ImageProcessor::AGENT_SIZES); // the application keeps its own copy
        }
        ActivityLog::record($by, $by->is($agent) ? 'profile.updated' : 'agent.details_updated', $agent, ['fields' => $changed]);

        return $profile;
    }
}
