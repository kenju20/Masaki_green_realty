<?php

namespace App\Support;

use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared location rules (B21, DEC-124), used by the listing form, its search box and
 * Admin > Lists > Locations, so the two ways of adding a location can never create duplicates.
 */
class Locations
{
    public const MAX = ['area' => 120, 'city' => 80, 'region' => 80];

    /** Trim and collapse repeated spaces. The person's spelling and capitals are kept. */
    public static function clean(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /** The same area in the same city and region, ignoring capitals and extra spaces. Switched-off rows included. */
    public static function findMatch(string $area, string $city, string $region, ?int $ignoreId = null): ?Location
    {
        $lower = fn ($v) => mb_strtolower(self::clean($v));
        // The table's collation already ignores case on MariaDB; LOWER() keeps the check the same on other databases.
        $q = Location::query()
            ->whereRaw('LOWER(area) = ?', [$lower($area)])
            ->whereRaw('LOWER(city) = ?', [$lower($city)])
            ->whereRaw('LOWER(region) = ?', [$lower($region)]);
        if ($ignoreId) {
            $q->whereKeyNot($ignoreId);
        }

        return $q->first();
    }

    /** Web-address slug, e.g. "kigamboni-dar-es-salaam" (the rule from B5, shared since B21). */
    public static function slug(string $area, string $city, string $region, ?int $ignoreId = null): string
    {
        $base = Str::slug($area.'-'.($city === $region ? $region : $city)) ?: 'item';
        $slug = $base;
        for ($i = 2; Location::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Create a typed-in location. Agents' additions are unreviewed (DEC-124). Call inside the listing's transaction. */
    public static function create(array $values, User $user): Location
    {
        $l = new Location([
            'area' => $values['area'], 'city' => $values['city'], 'region' => $values['region'], 'sort_order' => 0,
        ]);
        $l->slug = self::slug($l->area, $l->city, $l->region);
        $l->is_active = true;
        $l->is_reviewed = $user->isAdmin();
        $l->created_by = $user->id;
        try {
            DB::transaction(fn () => $l->save()); // savepoint, so a clash doesn't spoil the listing's transaction
        } catch (UniqueConstraintViolationException) {
            // Someone added the same area a moment ago: use theirs
            return self::findMatch($l->area, $l->city, $l->region) ?? throw new \RuntimeException('Location clash');
        }
        ActivityLog::record($user, 'list.locations.added', $l, [
            'label' => $l->label(), 'unreviewed' => ! $l->is_reviewed, 'from' => 'listing form',
            'summary' => $l->label().($l->is_reviewed ? '' : ', unreviewed'),
        ]);

        return $l;
    }

    /**
     * Search-box suggestions: up to $limit matches on area, city or region, those where a word
     * starts with the typed text first. @return Collection<int, array>
     */
    public static function suggest(string $q, User $user, int $limit = 10): Collection
    {
        $needle = mb_strtolower(self::clean($q));
        if ($needle === '') {
            return collect();
        }
        $wordStart = '/(^|[\s,(\-\/])'.preg_quote($needle, '/').'/u';

        return Location::choosableBy($user)->orderBy('area')->get()
            ->map(function (Location $l) use ($needle, $wordStart) {
                $label = $l->label();
                $hay = mb_strtolower($label);
                if (! str_contains($hay, $needle)) {
                    return null;
                }

                return ['rank' => match (true) {
                    str_starts_with(mb_strtolower($l->area), $needle) => 0,
                    (bool) preg_match($wordStart, $hay) => 1,
                    default => 2,
                }, 'location' => $l, 'label' => $label, 'area' => mb_strtolower($l->area)];
            })
            ->filter()
            ->sortBy([['rank', 'asc'], ['area', 'asc'], ['label', 'asc']]) // "Mbezi Beach" before "Mbezi Beach (Africana)"
            ->take($limit)
            ->map(fn ($m) => [
                'id' => $m['location']->id,
                'label' => $m['label'],
                'area' => $m['location']->area,
                'city' => $m['location']->city,
                'region' => $m['location']->region,
                'unreviewed' => ! $m['location']->is_reviewed,
            ])
            ->values();
    }

    /** Distinct cities and regions already in use, for the City and Region suggestions. */
    public static function placeNames(): array
    {
        return [
            'cities' => Location::where('is_active', true)->distinct()->orderBy('city')->pluck('city')->all(),
            'regions' => Location::where('is_active', true)->distinct()->orderBy('region')->pluck('region')->all(),
        ];
    }

    /**
     * Move every listing from $from to $into, then delete $from (DEC-124). Soft-deleted listings move
     * too, so nothing still points at the deleted row. @return int listings moved
     */
    public static function merge(Location $from, Location $into, User $user): int
    {
        return DB::transaction(function () use ($from, $into, $user) {
            $moved = Property::withTrashed()->where('location_id', $from->id)->update(['location_id' => $into->id]);
            $label = $from->label();
            ActivityLog::record($user, 'list.locations.merged', $into, [
                'summary' => "merged {$label} into {$into->label()}, {$moved} ".Str::plural('listing', $moved).' moved',
                'from' => $label, 'into' => $into->label(), 'moved' => $moved,
            ]);
            $from->delete();

            return $moved;
        });
    }
}
