<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Newsletter subscriber (F24; DEC-052, DEC-109). Double opt-in: added on sign-up as "waiting",
 * counted only after confirming by email. Everyone has a personal unsubscribe link.
 */
class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'source'];

    protected $hidden = ['unsubscribe_token'];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime', 'confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->unsubscribe_token ??= Str::random(48));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    public function status(): string
    {
        return match (true) {
            $this->unsubscribed_at !== null => 'unsubscribed',
            $this->confirmed_at !== null => 'active',
            default => 'waiting',
        };
    }

    public function statusLabel(): string
    {
        return ['active' => 'Subscribed', 'waiting' => 'Waiting for confirmation', 'unsubscribed' => 'Unsubscribed'][$this->status()];
    }

    /** The website page that takes this person off the list. */
    public function unsubscribeUrl(): string
    {
        return rtrim(config('app.url'), '/').'/newsletter/unsubscribe?token='.$this->unsubscribe_token;
    }
}
