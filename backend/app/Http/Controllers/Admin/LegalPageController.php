<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Super admin > Legal pages (B13b, DEC-112): Privacy, Terms and Cookies as sections (heading + simple
 * editor text). Saving sets "last updated" to today. The draft notice is switched off per page once
 * the lawyer has approved it.
 */
class LegalPageController extends Controller
{
    public function index(): View
    {
        return view('admin.legal.index', ['pages' => Page::with('translations', 'editor')->whereIn('key', array_keys(Page::LEGAL))->get()->sortBy(fn ($p) => array_search($p->key, array_keys(Page::LEGAL)))]);
    }

    public function edit(string $key): View
    {
        return view('admin.legal.form', ['page' => $this->page($key)]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $page = $this->page($key);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'sections' => ['array', 'max:60'],
            'sections.*.title' => ['nullable', 'string', 'max:200'],
            'sections.*.body' => ['nullable', 'string', 'max:20000'],
            'sections.*.order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);
        // empty slots are left out; a section needs a heading
        $sections = collect($data['sections'] ?? [])->values()
            ->map(fn ($s, $i) => ['title' => trim((string) ($s['title'] ?? '')), 'body' => trim((string) ($s['body'] ?? '')), 'order' => (int) ($s['order'] ?? $i + 1), 'i' => $i])
            ->reject(fn ($s) => $s['title'] === '' && $s['body'] === '');
        if ($bad = $sections->first(fn ($s) => $s['title'] === '')) {
            return back()->withInput()->withErrors(['sections.'.$bad['i'].'.title' => 'Each section needs a heading (or empty both boxes to remove it).']);
        }
        $sections = $sections->sortBy([['order', 'asc'], ['i', 'asc']])->map(fn ($s) => ['title' => $s['title'], 'body' => $s['body']])->values()->all();

        $page->translations()->updateOrCreate(['locale' => 'en'], [
            'title' => $data['title'],
            'content' => ['intro' => $data['intro'] ?? null, 'updated' => today()->toDateString(), 'sections' => $sections],
            'meta_description' => $data['meta_description'] ?? null,
        ]);
        $page->show_draft_notice = $request->boolean('show_draft_notice');
        $page->updated_by = $request->user()->id;
        $page->touch();
        $page->save();
        ActivityLog::record($request->user(), 'page.updated', $page, ['key' => $key, 'sections' => count($sections), 'draft_notice' => $page->show_draft_notice]);

        return redirect()->route('admin.legal.edit', $key)->with('status', 'Saved. "Last updated" is now today.');
    }

    private function page(string $key): Page
    {
        abort_unless(isset(Page::LEGAL[$key]), 404);

        return Page::with('translations')->firstOrCreate(['key' => $key]);
    }
}
