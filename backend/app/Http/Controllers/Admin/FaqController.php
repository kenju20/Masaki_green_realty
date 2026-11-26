<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqGroup;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin > FAQ (B13b, DEC-112): groups and questions, Admins and Super admin. Hidden, not deleted. */
class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faq.index', ['groups' => FaqGroup::with('faqs')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $g = new FaqGroup($this->groupData($request));
        $g->is_active = true;
        $g->save();
        ActivityLog::record($request->user(), 'faq.group_created', $g);

        return back()->with('status', 'Group added.');
    }

    public function updateGroup(Request $request, FaqGroup $group): RedirectResponse
    {
        $group->fill($this->groupData($request, $group->id));
        $group->is_active = $request->boolean('is_active');
        $group->save();
        ActivityLog::record($request->user(), 'faq.group_updated', $group);

        return back()->with('status', 'Group saved.');
    }

    public function create(Request $request): View
    {
        $faq = new Faq(['faq_group_id' => (int) $request->query('group')]);
        $faq->is_published = true;

        return view('admin.faq.form', ['faq' => $faq, 'groups' => $this->groups()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faq = new Faq($this->faqData($request));
        $faq->is_published = $request->boolean('is_published');
        $faq->save();
        ActivityLog::record($request->user(), 'faq.created', $faq);

        return redirect()->route('admin.faq.index')->with('status', 'Question added.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faq.form', ['faq' => $faq, 'groups' => $this->groups()]);
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->fill($this->faqData($request));
        $faq->is_published = $request->boolean('is_published');
        $faq->save();
        ActivityLog::record($request->user(), 'faq.updated', $faq);

        return redirect()->route('admin.faq.index')->with('status', 'Question saved.');
    }

    private function groupData(Request $request, ?int $ignore = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('faq_groups')->ignore($ignore)],
            'note' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], ['name.unique' => 'There is already a group with this name.']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function faqData(Request $request): array
    {
        $data = $request->validate([
            'faq_group_id' => ['required', 'integer', 'exists:faq_groups,id'],
            'question' => ['required', 'string', 'min:5', 'max:300'],
            'answer' => ['required', 'string', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function groups()
    {
        return FaqGroup::orderBy('sort_order')->orderBy('id')->get();
    }
}
