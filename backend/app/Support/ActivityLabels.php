<?php

namespace App\Support;

use App\Models\AgentApplication;
use App\Models\BlogPost;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Str;

/** Plain-English names for activity log entries (B15, DEC-117). */
class ActivityLabels
{
    /** Shown in the filter and the list. Anything not listed gets a readable name from its code. */
    public const ACTIONS = [
        'staff.login' => 'Signed in',
        'staff.logout' => 'Signed out',
        'password.reset' => 'Password reset by email',
        'password.changed' => 'Password changed',
        'profile.updated' => 'Own profile updated',
        'user.invited' => 'Staff member invited',
        'user.invite_resent' => 'Invitation sent again',
        'user.role_changed' => 'Role changed',
        'user.suspended' => 'Staff member suspended',
        'user.reactivated' => 'Staff member reactivated',
        'property.created' => 'Listing created',
        'property.updated' => 'Listing edited',
        'property.submitted' => 'Listing sent for approval',
        'property.approved' => 'Listing approved',
        'property.sent_back' => 'Listing sent back',
        'property.archived' => 'Listing archived',
        'property.deleted' => 'Listing deleted',
        'property.availability_changed' => 'Listing availability changed',
        'property.photos_added' => 'Listing photos added',
        'property.photo_updated' => 'Listing photo edited',
        'property.photo_deleted' => 'Listing photo deleted',
        'property.photos_reordered' => 'Listing photos reordered',
        'property.cover_changed' => 'Listing cover photo changed',
        'property.video_added' => 'Listing video added',
        'property.video_deleted' => 'Listing video deleted',
        'agent.created' => 'Agent account created',
        'agent.suspended' => 'Agent suspended',
        'agent.reactivated' => 'Agent reactivated',
        'agent.display_updated' => 'Agent details shown changed',
        'agent.details_updated' => 'Agent details edited',
        'agent_application.submitted' => 'Agent application received',
        'agent_application.updated' => 'Agent application updated',
        'agent_application.under_review' => 'Agent application under review',
        'agent_application.more_info_needed' => 'More information asked from applicant',
        'agent_application.approved' => 'Agent application approved',
        'agent_application.rejected' => 'Agent application rejected',
        'agent_application.cleaned' => 'Old rejected applications deleted',
        'enquiry.received' => 'Enquiry received',
        'enquiry.status_changed' => 'Enquiry status changed',
        'enquiry.note_added' => 'Enquiry note added',
        'enquiry.reassigned' => 'Enquiry reassigned',
        'enquiry.exported' => 'Enquiries exported',
        'insight.created' => 'Article created',
        'insight.updated' => 'Article edited',
        'insight.published' => 'Article published',
        'insight.scheduled' => 'Article scheduled',
        'insight.archived' => 'Article archived',
        'insight.back_to_draft' => 'Article back to draft',
        'insight.deleted' => 'Article deleted',
        'list.locations.added' => 'Location added on a listing form',
        'list.locations.approved' => 'Location approved',
        'list.locations.merged' => 'Locations merged',
        'faq.created' => 'FAQ question added',
        'faq.updated' => 'FAQ question edited',
        'team.created' => 'Team member added',
        'team.updated' => 'Team member edited',
        'team.deleted' => 'Team member deleted',
        'page.updated' => 'Legal page edited',
        'settings.updated' => 'Settings changed',
        'settings.cache_cleared' => 'Cache cleared',
        'exchange_rate.fetched' => 'Exchange rate updated',
        'exchange_rate.entered' => 'Exchange rate entered by hand',
        'exchange_rate.fetch_failed' => 'Exchange rate update failed',
        'email.test_sent' => 'Test email sent',
        'email.test_failed' => 'Test email failed',
        'email.retried' => 'Failed emails retried',
        'newsletter.exported' => 'Newsletter list exported',
        'personal_data.exported' => 'Personal data request: data downloaded',
        'personal_data.erased' => 'Personal data request: data deleted',
        'privacy.cleaned' => 'Old personal data cleaned up',
    ];

    /** Groups for the filter: the first part of the code. */
    public const GROUPS = [
        'staff' => 'Sign-ins', 'password' => 'Passwords', 'profile' => 'Own profile', 'user' => 'Staff accounts',
        'property' => 'Listings', 'agent' => 'Agents', 'agent_application' => 'Agent applications', 'enquiry' => 'Enquiries',
        'insight' => 'Articles', 'faq' => 'FAQ', 'team' => 'Team', 'page' => 'Legal pages', 'list' => 'Lists',
        'settings' => 'Settings', 'exchange_rate' => 'Exchange rate', 'email' => 'Emails', 'newsletter' => 'Newsletter',
        'personal_data' => 'Personal data requests', 'privacy' => 'Privacy clean-up',
    ];

    /** Listing and content work, shown to every admin on the home page (DEC-117). */
    public const CONTENT_GROUPS = ['property', 'agent', 'agent_application', 'insight', 'faq', 'team', 'list'];

    public static function label(string $action): string
    {
        if (isset(self::ACTIONS[$action])) {
            return self::ACTIONS[$action];
        }
        [$group, $rest] = array_pad(explode('.', $action, 2), 2, '');

        return (self::GROUPS[$group] ?? Str::headline($group)).': '.Str::lower(Str::headline(str_replace('.', ' ', $rest)));
    }

    /** What the entry was about, with a link where there is a page for it. @return array{text:string, url:?string}|null */
    public static function subject(?string $type, ?int $id, array $details = []): ?array
    {
        if (! $type || ! $id) {
            $named = $details['title'] ?? $details['name'] ?? $details['reference'] ?? null;

            return $named ? ['text' => (string) $named, 'url' => null] : null;
        }
        if (! class_exists($type)) {
            return null;
        }
        $m = $type::query()->getModel();
        $item = method_exists($m, 'bootSoftDeletes') ? $type::withTrashed()->find($id) : $type::find($id);
        if (! $item) {
            return ['text' => class_basename($type).' #'.$id.' (removed)', 'url' => null];
        }

        return match (true) {
            $item instanceof Property => ['text' => $item->reference.' · '.$item->title(), 'url' => $item->trashed() ? null : route('admin.listings.edit', $item)],
            $item instanceof BlogPost => ['text' => $item->title, 'url' => route('admin.insights.edit', $item)],
            $item instanceof Enquiry => ['text' => 'Enquiry #'.$item->id.' from '.$item->name, 'url' => route('admin.enquiries.show', $item)],
            $item instanceof AgentApplication => ['text' => 'Application from '.$item->name, 'url' => route('admin.agents.application', $item)],
            $item instanceof Location => ['text' => $item->label().($item->is_reviewed ? '' : ' (unreviewed)'), 'url' => route('admin.lists.index', $item->is_reviewed ? 'locations' : ['locations', 'show' => 'review'])],
            $item instanceof User => ['text' => $item->name, 'url' => $item->isAgent() ? route('admin.agents.show', $item) : ($item->isAdmin() ? route('admin.users.index') : null)],
            default => ['text' => $item->name ?? $item->title ?? class_basename($type).' #'.$id, 'url' => null],
        };
    }
}
