<?php

namespace App\Models;

use App\Support\ArticleText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Legal pages: Privacy, Terms, Cookies (B13b, DEC-112). Text per language in page_translations;
 * content = {intro, updated, sections: [{title, body}]}, body in the simple editor format.
 * Edited by the Super admin only; the draft notice is switched off once the lawyer approves.
 */
class Page extends Model
{
    protected $fillable = ['key'];

    public const LEGAL = ['privacy' => 'Privacy Policy', 'terms' => 'Terms and Conditions', 'cookies' => 'Cookies and Browser Storage'];

    protected function casts(): array
    {
        return ['show_draft_notice' => 'boolean'];
    }

    public function translations(): HasMany { return $this->hasMany(PageTranslation::class); }
    public function editor(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }

    public function text(?string $locale = null): ?PageTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale) ?? $this->translations->firstWhere('locale', 'en');
    }

    public function publicData(): array
    {
        $t = $this->text();
        $c = $t?->content ?? [];

        return [
            'key' => $this->key,
            'title' => $t?->title,
            'intro' => $c['intro'] ?? null,
            'updated' => $c['updated'] ?? null,
            'draft_notice' => $this->show_draft_notice,
            'sections' => array_map(fn ($s) => ['title' => $s['title'], 'body' => ArticleText::toBlocks($s['body'] ?? '')], $c['sections'] ?? []),
            'seo' => ['title' => $t?->meta_title, 'description' => $t?->meta_description],
        ];
    }
}
