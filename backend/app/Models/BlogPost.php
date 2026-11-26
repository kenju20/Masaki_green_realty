<?php

namespace App\Models;

use App\Support\ArticleText;
use App\Support\ImageProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Insights article (B13a; DEC-079, DEC-110, DEC-111). Draft → published (now, or scheduled for a time,
 * which goes live on its own without cron) → archived; back to draft at any point. Admins never delete;
 * the Super admin can delete permanently (DEC-028).
 */
class BlogPost extends Model
{
    public const COVER_SIZES = [800, 1600];

    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'archived' => 'Archived'];

    protected $fillable = ['title', 'summary', 'body', 'meta_title', 'meta_description', 'blog_category_id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function category(): BelongsTo { return $this->belongsTo(BlogCategory::class, 'blog_category_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class, 'post_tag'); }

    /** What visitors can see: published, or scheduled and its time has come. */
    public function scopePublic(Builder $q): Builder
    {
        return $q->whereIn('status', ['published', 'scheduled'])->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Status as it is now: a scheduled article whose time has passed is published. */
    public function currentStatus(): string
    {
        return $this->status === 'scheduled' && $this->published_at?->lte(now()) ? 'published' : $this->status;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->currentStatus()];
    }

    public function isPublic(): bool
    {
        return $this->currentStatus() === 'published' && $this->published_at !== null;
    }

    /** Has it ever been on the site? Then its web address no longer changes. */
    public function wasPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function blocks(): array { return ArticleText::toBlocks($this->body); }
    public function readMinutes(): int { return ArticleText::readMinutes($this->body); }

    public function coverUrl(int $width = 1600): ?string
    {
        return $this->cover_path ? Storage::disk('uploads')->url(ImageProcessor::sizePath($this->cover_path, $width)) : null;
    }

    public static function uniqueSlug(string $title, ?int $ignore = null): string
    {
        $base = Str::limit(Str::slug($title), 180, '') ?: 'article';
        $slug = $base;
        for ($i = 2; self::where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Public data for the website (F26), in the same shape as today's articles. */
    public function publicData(bool $full = false): array
    {
        $data = [
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->category ? ['name' => $this->category->name, 'slug' => $this->category->slug] : null,
            'date' => $this->published_at?->timezone(config('app.timezone'))->toDateString(),
            'readMins' => $this->readMinutes(),
            'tags' => $this->tags->pluck('name')->all(),
            'summary' => $this->summary,
            // null: the website uses the branded navy/green cover with the category icon (DEC-079)
            'cover' => $this->cover_path ? ['url' => $this->coverUrl(1600), 'small' => $this->coverUrl(800)] : null,
        ];

        return $full ? $data + [
            'body' => $this->blocks(),
            'seo' => ['title' => $this->meta_title, 'description' => $this->meta_description],
        ] : $data;
    }
}
