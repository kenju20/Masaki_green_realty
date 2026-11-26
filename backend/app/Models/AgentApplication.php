<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An application to become an agent (B4, DEC-014, DEC-041). Basic details only.
 * Status flow: submitted → under_review → approved | rejected | more_info_needed;
 * more_info_needed → submitted when the applicant updates it through their private link.
 */
class AgentApplication extends Model
{
    public const STATUSES = ['submitted', 'under_review', 'more_info_needed', 'approved', 'rejected'];

    /** Applications still being handled: the same email can't apply again meanwhile. */
    public const OPEN = ['submitted', 'under_review', 'more_info_needed'];

    public const LABELS = [
        'submitted' => 'Submitted',
        'under_review' => 'Under review',
        'more_info_needed' => 'More info needed',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    /** Which admin actions are allowed from which status. */
    public const ALLOWED = [
        'review' => ['submitted'],
        'approve' => ['submitted', 'under_review'],
        'reject' => ['submitted', 'under_review', 'more_info_needed'],
        'request_info' => ['submitted', 'under_review'],
    ];

    /** Days the applicant's private update link stays valid. */
    public const UPDATE_LINK_DAYS = 14;

    protected $fillable = ['name', 'email', 'phone', 'photo_path', 'bio', 'areas', 'specialty', 'agreed_terms_at'];

    protected function casts(): array
    {
        return ['agreed_terms_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function can(string $action): bool
    {
        return in_array($this->status, self::ALLOWED[$action] ?? [], true);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('uploads')->url($this->photo_path) : null;
    }

    /**
     * Private update link for "More info needed". Signed with the app key and the
     * application's last change time, so it stops working once the application is
     * updated (one use) or after UPDATE_LINK_DAYS.
     */
    public function updateLink(): string
    {
        $expires = now()->addDays(self::UPDATE_LINK_DAYS)->getTimestamp();

        return rtrim(config('app.url'), '/').'/become-an-agent/update/'.$this->id
            .'?'.http_build_query(['expires' => $expires, 'signature' => $this->updateSignature($expires)]);
    }

    public function updateSignature(int $expires): string
    {
        return hash_hmac('sha256', implode('|', ['agent-application', $this->id, $expires, $this->updated_at?->getTimestamp()]), config('app.key'));
    }

    public function validUpdateSignature(mixed $expires, mixed $signature): bool
    {
        return is_numeric($expires) && is_string($signature)
            && (int) $expires >= now()->getTimestamp()
            && hash_equals($this->updateSignature((int) $expires), $signature);
    }
}
