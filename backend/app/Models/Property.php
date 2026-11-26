<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A listing (B5). Every listing is approved by an admin before it goes live (DEC-023):
 * draft → pending_review → published → archived; an admin can send it back to draft
 * with a comment. Reference and web address are created automatically; the address is
 * fixed once the listing has been published (DEC-047, DEC-089).
 */
class Property extends Model
{
    use SoftDeletes;

    public const PUBLICATION = ['draft' => 'Draft', 'pending_review' => 'Pending review', 'published' => 'Published', 'archived' => 'Archived'];

    public const AVAILABILITY = ['available' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold', 'rented' => 'Rented', 'unavailable' => 'Unavailable'];

    /** MGR-0001 to MGR-0008 are kept for the 8 real listings imported in B6 (DEC-091). */
    public const FIRST_NEW_NUMBER = 9;

    public const LOCALE = 'en';

    /** Listing details anyone with the form may set (status, featured, SEO and owner are set in code). */
    public const DETAIL_FIELDS = [
        'category_id', 'location_id', 'transaction', 'rent_term', 'price', 'currency', 'price_display_option_id',
        'bedrooms', 'bathrooms', 'size_m2', 'land_m2', 'floors', 'availability',
    ];

    protected $fillable = self::DETAIL_FIELDS;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'size_m2' => 'decimal:2', 'land_m2' => 'decimal:2',
            'featured' => 'boolean', 'approved_at' => 'datetime', 'published_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo { return $this->belongsTo(User::class, 'agent_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function priceOption(): BelongsTo { return $this->belongsTo(PriceDisplayOption::class, 'price_display_option_id'); }
    public function translations(): HasMany { return $this->hasMany(PropertyTranslation::class); }
    public function amenities(): BelongsToMany { return $this->belongsToMany(Amenity::class, 'property_amenity'); }
    public function images(): HasMany { return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id'); }
    public function videos(): HasMany { return $this->hasMany(PropertyVideo::class)->orderBy('sort_order')->orderBy('id'); }

    /** Folder for this listing's photos and videos on the uploads disk (B6). */
    public function mediaDir(): string
    {
        return 'properties/'.strtolower($this->reference);
    }

    /**
     * Listing text in a language, falling back to English where there's no translation (B9, DEC-107).
     * Without an argument: the language of the current request (English on staff pages).
     */
    public function text(?string $locale = null): ?PropertyTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', self::LOCALE);
    }

    public function title(): string
    {
        return $this->text()?->title ?? $this->reference;
    }

    public function publicationLabel(): string { return self::PUBLICATION[$this->publication] ?? $this->publication; }
    public function availabilityLabel(): string { return self::AVAILABILITY[$this->availability] ?? $this->availability; }

    /**
     * Listings the public may see: published, not deleted, and not from a suspended
     * agent (their listings are hidden, not deleted — B4). Company listings have no agent.
     * The search API (B7) and the property pages (B14) use this.
     */
    public function scopePublic(Builder $q): Builder
    {
        return $q->where('publication', 'published')
            ->where(fn ($q) => $q->whereNull('agent_id')
                ->orWhereHas('agent', fn ($a) => $a->where('role', 'agent')->where('status', 'active')));
    }

    /** Next reference, e.g. MGR-0009 (call inside a transaction). */
    public static function nextReference(): string
    {
        $max = static::withTrashed()->lockForUpdate()
            ->where('reference', 'like', 'MGR-%')
            ->pluck('reference')
            ->map(fn ($r) => (int) substr($r, 4))
            ->max() ?? 0;

        return sprintf('MGR-%04d', max($max + 1, self::FIRST_NEW_NUMBER));
    }

    /** Web address from title + area + reference (DEC-047, DEC-089). */
    public static function makeSlug(string $title, ?string $area, string $reference): string
    {
        $ref = Str::slug($reference);
        $slugify = fn ($t) => Str::slug(preg_replace('/(\d)\.(\d)/', '$1-$2', (string) $t)); // "6.4 acres" → "6-4-acres"
        $titleSlug = $slugify($title);
        $areaSlug = $slugify($area);
        // Add the area unless the title already says it
        $words = $areaSlug !== '' && ! str_contains('-'.$titleSlug.'-', '-'.$areaSlug.'-') ? $titleSlug.'-'.$areaSlug : $titleSlug;
        $base = Str::limit($words, 200 - strlen($ref) - 1, '');

        return trim($base, '-').'-'.$ref;
    }

    /** Refresh the address from the current details, unless the listing has been published before. */
    public function refreshSlug(): void
    {
        if ($this->published_at === null) {
            $this->slug = self::makeSlug($this->title(), $this->location?->area, $this->reference);
        }
    }

    /** Create a listing with its reference and address in one step. */
    public static function createWith(array $details, array $text, array $amenities, ?User $agent, User $creator, string $publication): self
    {
        return DB::transaction(function () use ($details, $text, $amenities, $agent, $creator, $publication) {
            $p = new self($details);
            $p->reference = self::nextReference();
            $p->agent_id = $agent?->id;
            $p->created_by = $creator->id;
            $p->publication = $publication;
            $p->slug = 'pending-'.Str::random(12);
            $p->save();
            $p->translations()->create(['locale' => self::LOCALE] + $text);
            $p->amenities()->sync($amenities);
            $p->load('translations', 'location');
            $p->refreshSlug();
            $p->save();

            return $p;
        });
    }
}
