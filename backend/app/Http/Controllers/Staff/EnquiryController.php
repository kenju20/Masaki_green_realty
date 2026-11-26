<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\EnquiryNote;
use App\Models\User;
use App\Notifications\LeadForAgent;
use App\Support\ActivityLog;
use App\Support\Mailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Leads in the admin ("Enquiries") and agent ("My leads") pages (B10; DEC-017, DEC-104).
 * Admins: all leads, visitor contact details, reassign, CSV export.
 * Agents: leads on their own listings and leads assigned to them; status and notes only,
 * without the visitor's phone or email.
 */
class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $area = $request->route('area');
        $user = $request->user();
        $filters = $this->filters($request);
        $base = Enquiry::query()->visibleTo($user);

        return view('enquiries.index', [
            'area' => $area,
            'filters' => $filters,
            'counts' => (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'total' => (clone $base)->count(),
            'enquiries' => $this->apply($base, $filters, $user)->with(['property', 'agent', 'assignee'])
                ->latest('id')->paginate(25)->withQueryString(),
            'agents' => $user->isAdmin() ? User::where('role', 'agent')->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Request $request, Enquiry $enquiry): View
    {
        Gate::authorize('view', $enquiry);

        return view('enquiries.show', [
            'area' => $request->route('area'),
            'enquiry' => $enquiry->load(['property', 'agent', 'assignee', 'notes.author']),
            'showContact' => Gate::allows('viewContact', $enquiry),
            'staff' => Gate::allows('reassign', $enquiry)
                ? User::whereIn('role', ['super_admin', 'admin', 'agent'])->where('status', 'active')->orderBy('role')->orderBy('name')->get(['id', 'name', 'role'])
                : collect(),
        ]);
    }

    public function status(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('update', $enquiry);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))]]);
        $from = $enquiry->status;
        if ($from !== $data['status']) {
            $enquiry->status = $data['status'];
            $enquiry->save();
            ActivityLog::record($request->user(), 'enquiry.status_changed', $enquiry, ['from' => $from, 'to' => $data['status']]);
        }

        return back()->with('status', 'Status updated to '.$enquiry->statusLabel().'.');
    }

    public function note(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('update', $enquiry);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $note = new EnquiryNote(['note' => trim($data['note'])]);
        $note->user_id = $request->user()->getKey();
        $enquiry->notes()->save($note);
        ActivityLog::record($request->user(), 'enquiry.note_added', $enquiry);

        return back()->with('status', 'Note added.');
    }

    public function reassign(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('reassign', $enquiry);
        $data = $request->validate(['assigned_to' => ['nullable', 'integer',
            Rule::exists('users', 'id')->whereIn('role', ['super_admin', 'admin', 'agent'])->where('status', 'active')]]);
        $from = $enquiry->assigned_to;
        $enquiry->assigned_to = $data['assigned_to'] ?? null;
        $enquiry->save();
        ActivityLog::record($request->user(), 'enquiry.reassigned', $enquiry, ['from' => $from, 'to' => $enquiry->assigned_to]);
        if ($enquiry->assigned_to && $enquiry->assigned_to !== $from && $enquiry->assignee->isAgent()) {
            Mailer::send($enquiry->assignee, new LeadForAgent($enquiry->load('property'), assigned: true));
        }

        return back()->with('status', $enquiry->assigned_to ? 'Lead assigned to '.$enquiry->assignee->name.'.' : 'Lead unassigned.');
    }

    /** CSV of the filtered leads, admins only. Cells that could run as spreadsheet formulas are escaped. */
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $query = $this->apply(Enquiry::query()->visibleTo($user), $this->filters($request), $user)
            ->with(['property', 'agent', 'assignee'])->oldest('id');
        ActivityLog::record($user, 'enquiry.exported', null, $this->filters($request));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 for Excel
            fputcsv($out, ['Received', 'Status', 'Mailbox', 'Enquiry type', 'Source', 'Listing', 'Listing agent', 'Assigned to', 'Name', 'Email', 'Phone', 'Message'], escape: '');
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $e) {
                    fputcsv($out, array_map([self::class, 'cell'], [
                        $e->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i'), $e->statusLabel(), $e->mailbox(),
                        $e->type_label ?? '', $e->sourceLabel(), $e->property?->reference ?? '', $e->agent?->name ?? '',
                        $e->assignee?->name ?? '', $e->name, $e->email ?? '', $e->phone ?? '', $e->message,
                    ]), escape: '');
                }
            });
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function cell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function filters(Request $request): array
    {
        return [
            'status' => in_array($request->query('status'), array_keys(Enquiry::STATUSES), true) ? $request->query('status') : null,
            'route' => in_array($request->query('route'), array_keys(Enquiry::MAILBOXES), true) ? $request->query('route') : null,
            'agent' => ctype_digit((string) $request->query('agent')) ? (int) $request->query('agent') : null,
            'q' => mb_substr(trim((string) $request->query('q')), 0, 100),
        ];
    }

    private function apply(Builder $q, array $f, User $user): Builder
    {
        return $q
            ->when($f['status'], fn ($w, $v) => $w->where('status', $v))
            ->when($f['route'], fn ($w, $v) => $w->where('route', $v))
            ->when($f['agent'] && $user->isAdmin(), fn ($w) => $w->where(fn ($x) => $x->where('agent_id', $f['agent'])->orWhere('assigned_to', $f['agent'])))
            ->when($f['q'] !== '', function ($w) use ($f, $user) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']).'%';
                $w->where(function ($x) use ($like, $user) {
                    $x->where('name', 'like', $like)->orWhere('message', 'like', $like)
                        ->orWhereHas('property', fn ($p) => $p->where('reference', 'like', $like));
                    if ($user->isAdmin()) { // agents can't search by contact details they can't see (DEC-104)
                        $x->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like);
                    }
                });
            });
    }
}
