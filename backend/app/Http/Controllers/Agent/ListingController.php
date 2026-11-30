<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Notifications\StaffAlert;
use App\Support\ActivityLog;
use App\Support\Mailer;
use App\Support\ListingForm;
use App\Support\PropertyInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * An agent's own listings (B5). Agents save drafts and submit them for approval (DEC-023).
 * On a published listing, an availability change applies at once; any other change sends
 * it back for approval and hides it until approved (DEC-090). Archived listings are read-only.
 */
class ListingController extends Controller
{
    public function index(Request $request): View
    {
        return view('agent.listings.index', [
            'listings' => Property::where('agent_id', $request->user()->id)
                ->with('translations', 'location', 'category')->latest('updated_at')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('agent.listings.form', ListingForm::data(new Property(['availability' => 'available', 'currency' => 'TZS', 'transaction' => 'sale']), false));
    }

    public function store(Request $request): RedirectResponse
    {
        $in = PropertyInput::from($request, false);
        $submit = $request->input('action') === 'submit';
        // One transaction: a typed new location is only kept if the listing saves (B21)
        $p = DB::transaction(function () use ($in, $request, $submit) {
            $in->saveLocation($request->user());

            return Property::createWith($in->details, $in->text, $in->amenities, $request->user(), $request->user(), $submit ? 'pending_review' : 'draft');
        });
        ActivityLog::record($request->user(), 'property.created', $p, ['reference' => $p->reference]);
        if ($submit) {
            ActivityLog::record($request->user(), 'property.submitted', $p);
            Mailer::send(config('company.admin_email'), new StaffAlert($p, 'listing_submitted'));
        }

        return redirect()->route('agent.listings.edit', $p)
            ->with('status', $submit ? "Listing {$p->reference} sent for approval." : "Draft {$p->reference} saved.");
    }

    public function edit(Request $request, Property $listing): View
    {
        $this->own($request, $listing);

        return view('agent.listings.form', ListingForm::data($listing->load('translations', 'amenities'), false));
    }

    public function update(Request $request, Property $listing): RedirectResponse
    {
        $this->own($request, $listing);
        abort_if($listing->publication === 'archived', 403, 'Archived listings cannot be edited. Contact an admin.');
        $in = PropertyInput::from($request, false, $listing);
        $user = $request->user();

        $wasPublished = $listing->publication === 'published';
        $oldAvailability = $listing->availability;
        $resubmit = DB::transaction(function () use ($in, $listing, $user, $wasPublished) {
            $in->saveLocation($user); // a new location is a change, so a live listing goes back for approval
            $resubmit = $wasPublished && $in->changesMoreThanAvailability($listing->load('translations', 'amenities'));
            $in->applyTo($listing);

            return $resubmit;
        });

        if ($resubmit) {
            $listing->publication = 'pending_review';
            $listing->save();
            ActivityLog::record($user, 'property.updated', $listing, ['resubmitted' => true]);
            Mailer::send(config('company.admin_email'), new StaffAlert($listing, 'listing_changed'));

            return back()->with('status', 'Changes saved. The listing is hidden until an admin approves them.');
        }
        if ($request->input('action') === 'submit' && $listing->publication === 'draft') {
            $listing->publication = 'pending_review';
            $listing->save();
            ActivityLog::record($user, 'property.submitted', $listing);
            Mailer::send(config('company.admin_email'), new StaffAlert($listing, 'listing_submitted'));

            return back()->with('status', 'Listing sent for approval.');
        }
        ActivityLog::record($user, $wasPublished ? 'property.availability_changed' : 'property.updated', $listing,
            $wasPublished ? ['from' => $oldAvailability, 'to' => $listing->availability] : []);

        return back()->with('status', $wasPublished ? 'Availability updated on the live listing.' : 'Listing saved.');
    }

    /** Quick availability change (e.g. Sold) from the list: applies at once, even when live. */
    public function availability(Request $request, Property $listing): RedirectResponse
    {
        $this->own($request, $listing);
        abort_if($listing->publication === 'archived', 403);
        $data = $request->validate(['availability' => ['required', 'in:'.implode(',', array_keys(Property::AVAILABILITY))]]);
        $from = $listing->availability;
        $listing->availability = $data['availability'];
        $listing->save();
        ActivityLog::record($request->user(), 'property.availability_changed', $listing, ['from' => $from, 'to' => $listing->availability]);

        return back()->with('status', "{$listing->reference} is now ".strtolower($listing->availabilityLabel()).'.');
    }

    public function submit(Request $request, Property $listing): RedirectResponse
    {
        $this->own($request, $listing);
        abort_unless($listing->publication === 'draft', 409, 'Only drafts can be sent for approval.');
        $listing->publication = 'pending_review';
        $listing->save();
        ActivityLog::record($request->user(), 'property.submitted', $listing);
        Mailer::send(config('company.admin_email'), new StaffAlert($listing, 'listing_submitted'));

        return back()->with('status', 'Listing sent for approval.');
    }

    /** Agents only ever see their own listings (others look like they don't exist). */
    private function own(Request $request, Property $listing): void
    {
        abort_unless($listing->agent_id === $request->user()->id, 404);
    }
}
