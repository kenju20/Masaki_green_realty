<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use App\Support\ActivityLog;
use App\Support\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Admin > Team (B13b, DEC-112): About page team. Hidden by Admins; deleted permanently by the Super admin only. */
class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin.team.index', ['members' => TeamMember::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        $m = new TeamMember;
        $m->is_published = true;

        return view('admin.team.form', ['member' => $m]);
    }

    public function store(Request $request): RedirectResponse
    {
        $m = new TeamMember;
        $this->save($request, $m);
        ActivityLog::record($request->user(), 'team.created', $m);

        return redirect()->route('admin.team.index')->with('status', 'Team member added.');
    }

    public function edit(TeamMember $member): View
    {
        return view('admin.team.form', ['member' => $member]);
    }

    public function update(Request $request, TeamMember $member): RedirectResponse
    {
        $this->save($request, $member);
        ActivityLog::record($request->user(), 'team.updated', $member);

        return redirect()->route('admin.team.index')->with('status', 'Team member saved.');
    }

    public function destroy(Request $request, TeamMember $member): RedirectResponse
    {
        Gate::authorize('delete-permanently');
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Tick the box to confirm the permanent deletion.']);
        ImageProcessor::delete($member->photo_path, TeamMember::PHOTO_SIZES);
        $name = $member->name;
        $member->delete();
        ActivityLog::record($request->user(), 'team.deleted', null, ['name' => $name]);

        return redirect()->route('admin.team.index')->with('status', "{$name} was deleted permanently, with the photo.");
    }

    private function save(Request $request, TeamMember $m): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'photo' => ['nullable', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp'],
            'remove_photo' => ['nullable', 'boolean'],
        ], ['photo.max' => 'The photo must be 15 MB or smaller.', 'photo.mimes' => 'The photo must be a JPG, PNG or WebP file.']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $m->fill($data);
        $m->is_published = $request->boolean('is_published');
        if ($request->hasFile('photo')) {
            $old = $m->photo_path;
            $m->photo_path = ImageProcessor::store($request->file('photo')->getRealPath(), 'team', TeamMember::PHOTO_SIZES)['path'];
            ImageProcessor::delete($old, TeamMember::PHOTO_SIZES);
        } elseif ($request->boolean('remove_photo') && $m->photo_path) {
            ImageProcessor::delete($m->photo_path, TeamMember::PHOTO_SIZES);
            $m->photo_path = null;
        }
        $m->save();
    }
}
