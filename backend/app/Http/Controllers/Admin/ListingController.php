<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use App\Notifications\ListingReviewed;
use App\Support\ActivityLog;
use App\Support\Mailer;
use App\Support\ListingForm;
use App\Support\PropertyInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * All listings for Super admins and Admins (B5): create (company listing or for an agent),
 * edit any, approve, send back with a comment, archive, featured and SEO fields.
 * Only a Super admin can delete (DEC-028). Admin edits keep the listing's status.
 */
class ListingController extends Controller
{
    public const ALLOWED = [
        // Admins may also publish a draft directly: their approval is the review (DEC-023)
        'approve' => ['draft', 'pending_review', 'archived'],
        'send_back' => ['pending_review'],
        'archive' => ['draft', 'pending_review', 'published'],
    ];

    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Property::PUBLICATION) ? $request->query('status') : 'pending_review';
        $q = Property::with('translations', 'location', 'category', 'agent')->where('publication', $status)->latest('updated_at');
        if ($search = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('reference', 'like', "%{$search}%")
                ->orWhereHas('translations', fn ($t) => $t->where('title', 'like', "%{$search}%")));
        }

        return view('admin.listings.index', [
            'listings' => $q->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => Property::selectRaw('publication, count(*) as n')->groupBy('publication')->pluck('n', 'publication'),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.listings.form', ListingForm::data(new Property(['availability' => 'available', 'currency' => 'TZS', 'transaction' => 'sale']), true));
    }

    public function store(Request $request): RedirectResponse
    {
        $in = PropertyInput::from($request, true);
        $agent = $in->admin['agent_id'] ? User::find($in->admin['agent_id']) : null;
        // One transaction: a typed new location is only kept if the listing saves (B21)
        $p = DB::transaction(function () use ($in, $agent, $request) {
            $in->saveLocation($request->user());
            $p = Property::createWith($in->details, $in->text, $in->amenities, $agent, $request->user(), 'draft');
            $in->applyTo($p); // featured and SEO fields

            return $p;
        });
        ActivityLog::record($request->user(), 'property.created', $p, ['reference' => $p->reference]);

        return redirect()->route('admin.listings.edit', $p)->with('status', "Draft {$p->reference} saved. Approve it to publish.");
    }

    public function edit(Property $listing): View
    {
        $data = ListingForm::data($listing->load('translations', 'amenities', 'agent', 'creator', 'approver', 'location.creator'), true);
        if ($listing->location && ! $listing->location->is_reviewed) {
            $data['mergeTargets'] = \App\Models\Location::where('is_reviewed', true)->whereKeyNot($listing->location_id)
                ->orderBy('region')->orderBy('city')->orderBy('area')->get();
        }

        return view('admin.listings.form', $data);
    }

    public function update(Request $request, Property $listing): RedirectResponse
    {
        $in = PropertyInput::from($request, true, $listing);
        DB::transaction(function () use ($in, $listing, $request) {
            $in->saveLocation($request->user());
            $in->applyTo($listing);
        });
        ActivityLog::record($request->user(), 'property.updated', $listing);

        return back()->with('status', 'Listing saved.');
    }

    public function approve(Request $request, Property $listing): RedirectResponse
    {
        $this->allow($listing, 'approve');
        // Public pages never show an unreviewed location (B21, DEC-124)
        if ($listing->location && ! $listing->location->is_reviewed) {
            return back()->withErrors(['location' => "Review the new location {$listing->location->label()} first (approve, rename or merge it), then approve the listing."]);
        }
        $from = $listing->publication;
        $listing->publication = 'published';
        $listing->review_comment = null;
        $listing->approved_by = $request->user()->id;
        $listing->approved_at = now();
        $listing->published_at ??= now(); // the web address is fixed from now on (DEC-047)
        $listing->save();
        ActivityLog::record($request->user(), 'property.approved', $listing, ['from' => $from]);
        $this->tellAgent($request, $listing, true);

        return back()->with('status', "{$listing->reference} is published.");
    }

    public function sendBack(Request $request, Property $listing): RedirectResponse
    {
        $this->allow($listing, 'send_back');
        $data = $request->validate(['comment' => ['required', 'string', 'max:2000']]);
        $listing->publication = 'draft';
        $listing->review_comment = $data['comment'];
        $listing->save();
        ActivityLog::record($request->user(), 'property.sent_back', $listing);
        $this->tellAgent($request, $listing, false);

        return back()->with('status', "{$listing->reference} sent back with your comment.");
    }

    public function archive(Request $request, Property $listing): RedirectResponse
    {
        $this->allow($listing, 'archive');
        $from = $listing->publication;
        $listing->publication = 'archived';
        $listing->save();
        ActivityLog::record($request->user(), 'property.archived', $listing, ['from' => $from]);

        return back()->with('status', "{$listing->reference} archived (hidden from the site).");
    }

    /** Super admin only (DEC-028). Soft delete: hidden everywhere, recoverable from the database. */
    public function destroy(Request $request, Property $listing): RedirectResponse
    {
        $listing->delete();
        ActivityLog::record($request->user(), 'property.deleted', $listing, ['reference' => $listing->reference]);

        return redirect()->route('admin.listings.index')->with('status', "{$listing->reference} deleted.");
    }

    private function allow(Property $listing, string $action): void
    {
        abort_unless(in_array($listing->publication, self::ALLOWED[$action], true), 409,
            'This action is not available for a listing that is '.strtolower($listing->publicationLabel()).'.');
    }

    /** Email the listing's agent about the decision (B11). Not when the admin reviews their own listing. */
    private function tellAgent(Request $request, Property $listing, bool $approved): void
    {
        $agent = $listing->agent;
        if ($agent && $agent->isActive() && ! $agent->is($request->user())) {
            Mailer::send($agent, new ListingReviewed($listing, $approved));
        }
    }
}
