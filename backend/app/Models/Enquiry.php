<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An enquiry from the website, kept as a lead (B10; DEC-011, DEC-017, DEC-049, DEC-080, DEC-104).
 * Leads are never deleted: they are closed.
 */
class Enquiry extends Model
{
    /** The visitor's "What is this about?" choice → mailbox route (DEC-080, docs/BRAND_AND_CONTACTS.md §5.1). */
    public const TYPES = [
        'Buying a property' => 'sales',
        'Selling a property' => 'sales',
        'Renting a property' => 'rentals',
        'Letting my property' => 'rentals',
        'Property management' => 'management',
        'Investment advice' => 'sales',
        'General enquiry' => 'general',
        // support@ choice: accepted here, shown on the website only if the owner approves it (T-005, F23)
        'Help with this website or my account' => 'support',
    ];

    /** Route key → mailbox (DEC-036, DEC-049). Emails are sent in B11. */
    public const MAILBOXES = [
        'sales' => 'sales@masakigreenrealty.co.tz',
        'rentals' => 'rentals@masakigreenrealty.co.tz',
        'management' => 'management@masakigreenrealty.co.tz',
        'general' => 'info@masakigreenrealty.co.tz',
        'support' => 'support@masakigreenrealty.co.tz',
    ];

    public const STATUSES = [
        'new' => 'New',
        'pending_follow_up' => 'Pending follow-up',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'converted' => 'Converted',
        'closed' => 'Closed',
    ];

    public const SOURCES = [
        'contact_form' => 'Contact form',
        'service_form' => 'Service page form',
        'property_form' => 'Property page',
    ];

    protected $fillable = ['source', 'type_label', 'name', 'email', 'phone', 'message'];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime'];
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function agent(): BelongsTo { return $this->belongsTo(User::class, 'agent_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function notes(): HasMany { return $this->hasMany(EnquiryNote::class)->latest('id'); }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function sourceLabel(): string { return self::SOURCES[$this->source] ?? $this->source; }
    public function mailbox(): string { return self::MAILBOXES[$this->route] ?? self::MAILBOXES['general']; }

    /** Admins see every lead (DEC-017); an agent sees leads on their own listings and leads assigned to them. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('agent_id', $user->getKey())->orWhere('assigned_to', $user->getKey()));
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || in_array($user->getKey(), [$this->agent_id, $this->assigned_to], true);
    }

    /** Name left on an enquiry after its personal details are removed (B18, DEC-120). */
    public const ANONYMISED_NAME = 'Removed (personal data deleted)';

    public function isAnonymised(): bool
    {
        return $this->name === self::ANONYMISED_NAME;
    }

    /**
     * Remove the person's details and the staff notes; keep the date, source, listing, agent and
     * status so the counts in reports stay right (Privacy Policy: "we delete it or make it anonymous").
     */
    public function anonymise(): void
    {
        $this->notes()->delete();
        $this->forceFill(['name' => self::ANONYMISED_NAME, 'email' => null, 'phone' => null, 'message' => '(Removed.)'])->save();
    }
}
