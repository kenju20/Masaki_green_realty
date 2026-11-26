<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Property;
use App\Notifications\EnquiryReceived;
use App\Notifications\LeadForAgent;
use App\Notifications\NewLead;
use App\Support\ActivityLog;
use App\Support\Mailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Website enquiries (B10; DEC-011, DEC-049, DEC-080, DEC-104). The React forms post here in F23.
 * Spam: a hidden "website" field that people never fill, plus 5 enquiries per 10 minutes
 * per connection (route throttle).
 */
class EnquiryController extends Controller
{
    public const OK = 'Thank you. Your enquiry has been received and our team will contact you soon.';

    public function store(Request $request): JsonResponse
    {
        // Spam trap: pretend it worked so bots don't learn, but keep nothing.
        if (filled($request->input('website'))) {
            return response()->json(['message' => self::OK], 201);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{9,30}$/'],
            'property' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', 'required_without:property', Rule::in(array_keys(Enquiry::TYPES))],
            'source' => ['nullable', Rule::in(['contact_form', 'service_form'])],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ], [
            'email.required_without' => 'Please give a phone number or email address.',
            'phone.required_without' => 'Please give a phone number or email address.',
            'phone.regex' => 'Please enter a valid phone number, e.g. +255 7XX XXX XXX.',
            'type.required_without' => 'Please choose what your enquiry is about.',
            'consent.accepted' => 'Please confirm you agree to be contacted about your enquiry.',
        ]);

        $enquiry = new Enquiry([
            'name' => trim($data['name']),
            'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'message' => trim($data['message']),
            'type_label' => $data['type'] ?? null,
            'source' => $data['source'] ?? 'contact_form',
        ]);
        $enquiry->consent_at = now();
        $enquiry->status = 'new';

        if (! empty($data['property'])) {
            // Only listings visitors can see; the listing decides the mailbox and the agent (§5.1)
            $property = Property::public()->where('reference', $data['property'])->first();
            if (! $property) {
                return response()->json(['message' => 'This property is no longer available.', 'errors' => ['property' => ['This property is no longer available.']]], 422);
            }
            $enquiry->property_id = $property->id;
            $enquiry->agent_id = $property->agent_id;
            $enquiry->source = 'property_form';
            $enquiry->route = $property->transaction === 'rent' ? 'rentals' : 'sales';
        } else {
            $enquiry->route = Enquiry::TYPES[$data['type']];
        }
        $enquiry->save();
        ActivityLog::record(null, 'enquiry.received', $enquiry, ['route' => $enquiry->route]);

        // Emails (B11): the mailbox, the listing's agent (no visitor contact details, DEC-104), the visitor
        $enquiry->load('property', 'agent');
        Mailer::send($enquiry->mailbox(), new NewLead($enquiry));
        if ($enquiry->agent?->isActive()) {
            Mailer::send($enquiry->agent, new LeadForAgent($enquiry));
        }
        if ($enquiry->email) {
            Mailer::send($enquiry->email, new EnquiryReceived($enquiry));
        }

        return response()->json(['message' => self::OK], 201);
    }
}
