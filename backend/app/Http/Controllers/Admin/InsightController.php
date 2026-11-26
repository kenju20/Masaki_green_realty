<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tag;
use App\Support\ActivityLog;
use App\Support\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin > Insights (B13a; DEC-079, DEC-110, DEC-111): Admins and the Super admin write, preview,
 * publish, schedule and archive articles. Permanent deletion is Super admin only (DEC-028).
 */
class InsightController extends Controller
{
    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('status'), BlogPost::STATUSES) ? $request->query('status') : 'draft';
        $search = mb_substr(trim((string) $request->query('q')), 0, 100);
        $now = now();
        $q = match ($tab) {
            'scheduled' => BlogPost::where('status', 'scheduled')->where('published_at', '>', $now),
            'published' => BlogPost::public(),
            default => BlogPost::where('status', $tab),
        };

        return view('admin.insights.index', [
            'tab' => $tab,
            'search' => $search,
            'counts' => [
                'draft' => BlogPost::where('status', 'draft')->count(),
                'scheduled' => BlogPost::where('status', 'scheduled')->where('published_at', '>', $now)->count(),
                'published' => BlogPost::public()->count(),
                'archived' => BlogPost::where('status', 'archived')->count(),
            ],
            'posts' => $q->with('category')
                ->when($search !== '', fn ($w) => $w->where('title', 'like', '%'.addcslashes($search, '\\%_').'%'))
                ->orderByDesc($tab === 'draft' ? 'updated_at' : 'published_at')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.insights.form', ['post' => new BlogPost, 'categories' => $this->categories(null)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new BlogPost;
        $post->status = 'draft';
        $post->author_id = $request->user()->id;
        $this->save($request, $post);
        ActivityLog::record($request->user(), 'insight.created', $post);

        return redirect()->route('admin.insights.edit', $post)->with('status', 'Draft saved.');
    }

    public function edit(BlogPost $insight): View
    {
        return view('admin.insights.form', ['post' => $insight->load('tags', 'category'), 'categories' => $this->categories($insight->blog_category_id)]);
    }

    public function update(Request $request, BlogPost $insight): RedirectResponse
    {
        $this->save($request, $insight);
        ActivityLog::record($request->user(), 'insight.updated', $insight);

        return back()->with('status', $insight->isPublic() ? 'Saved. The changes are live on the website.' : 'Saved.');
    }

    public function preview(BlogPost $insight): View
    {
        return view('admin.insights.preview', ['post' => $insight->load('tags', 'category')]);
    }

    /** Publish now, or schedule for a later date and time (East Africa Time). */
    public function publish(Request $request, BlogPost $insight): RedirectResponse
    {
        $data = $request->validate(['when' => ['required', Rule::in(['now', 'schedule'])], 'publish_at' => ['required_if:when,schedule', 'nullable', 'date']]);
        $missing = array_keys(array_filter(['category' => ! $insight->blog_category_id, 'summary' => blank($insight->summary), 'text' => blank($insight->body)]));
        if ($missing) {
            throw ValidationException::withMessages(['publish' => 'Before publishing, add: '.implode(', ', $missing).'. Save the article first.']);
        }
        if ($data['when'] === 'schedule') {
            $at = Carbon::parse($data['publish_at'], config('app.timezone'));
            if ($at->lte(now()->addMinute())) {
                throw ValidationException::withMessages(['publish_at' => 'Choose a time in the future, or use Publish now.']);
            }
            $insight->status = 'scheduled';
            $insight->published_at = $at;
            $msg = 'Scheduled. It will appear on the website on '.$at->format('j M Y \a\t H:i').'.';
        } else {
            $insight->status = 'published';
            // re-publishing keeps the original date; a first publication gets today's
            $insight->published_at = $insight->wasPublished() ? $insight->published_at : now();
            $msg = 'Published. It will be on the website once the Insights pages read from the database (F26).';
        }
        $insight->save();
        ActivityLog::record($request->user(), 'insight.'.$insight->status, $insight, ['published_at' => $insight->published_at?->toIso8601String()]);

        return back()->with('status', $msg);
    }

    public function archive(Request $request, BlogPost $insight): RedirectResponse
    {
        $insight->status = 'archived';
        $insight->save();
        ActivityLog::record($request->user(), 'insight.archived', $insight);

        return back()->with('status', 'Archived. It is no longer on the website.');
    }

    public function draft(Request $request, BlogPost $insight): RedirectResponse
    {
        $insight->status = 'draft';
        if (! $insight->wasPublished()) {
            $insight->published_at = null; // a cancelled schedule
        }
        $insight->save();
        ActivityLog::record($request->user(), 'insight.back_to_draft', $insight);

        return back()->with('status', 'Moved back to draft. It is not on the website.');
    }

    public function destroy(Request $request, BlogPost $insight): RedirectResponse
    {
        Gate::authorize('delete-permanently');
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Tick the box to confirm the permanent deletion.']);
        ImageProcessor::delete($insight->cover_path, BlogPost::COVER_SIZES);
        $title = $insight->title;
        $insight->tags()->detach();
        $insight->delete();
        ActivityLog::record($request->user(), 'insight.deleted', null, ['title' => $title]);

        return redirect()->route('admin.insights.index')->with('status', "\"{$title}\" was deleted permanently.");
    }

    private function save(Request $request, BlogPost $post): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'blog_category_id' => ['nullable', 'integer', Rule::exists('blog_categories', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $post->blog_category_id ?? 0))],
            'tags' => ['nullable', 'string', 'max:300'],
            'summary' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'cover' => ['nullable', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp'],
            'remove_cover' => ['nullable', 'boolean'],
        ], ['cover.max' => 'The cover photo must be 15 MB or smaller.', 'cover.mimes' => 'The cover photo must be a JPG, PNG or WebP file.']);

        $post->fill($data);
        if (! $post->wasPublished()) {
            $post->slug = BlogPost::uniqueSlug($data['title'], $post->id); // fixed once it has been on the site
        }
        if ($request->hasFile('cover')) {
            $old = $post->cover_path;
            $post->cover_path = ImageProcessor::store($request->file('cover')->getRealPath(), 'insights', BlogPost::COVER_SIZES, null, 'cover')['path'];
            ImageProcessor::delete($old, BlogPost::COVER_SIZES);
        } elseif ($request->boolean('remove_cover') && $post->cover_path) {
            ImageProcessor::delete($post->cover_path, BlogPost::COVER_SIZES);
            $post->cover_path = null;
        }
        $post->save();
        $post->tags()->sync(Tag::idsFor(explode(',', (string) ($data['tags'] ?? ''))));
    }

    private function categories(?int $current)
    {
        return BlogCategory::where('is_active', true)->orWhere('id', $current ?? 0)->orderBy('sort_order')->orderBy('name')->get();
    }
}
