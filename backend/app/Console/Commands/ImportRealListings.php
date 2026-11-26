<?php

namespace App\Console\Commands;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\ImageProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the 8 real listings MGR-0001 to MGR-0008 with their photos (B6, DEC-091).
 * Runs on the developer's machine (there is no SSH on the hosting). With --export it also
 * writes database/sql/real-listings.sql and copies the photo files, ready to upload
 * (DEPLOYMENT.md). Text comes from database/data/real-listings.json (the site's current text);
 * photos from plan/assets/photos-original/. Published as company listings (no agent).
 */
class ImportRealListings extends Command
{
    protected $signature = 'listings:import-real
        {--photos= : Folder with the original photos (default: ../plan/assets/photos-original)}
        {--export= : Also write the SQL file and copy the photo files into this folder}';

    protected $description = 'Import the 8 real listings (MGR-0001 to MGR-0008) with their photos';

    public function handle(): int
    {
        $rows = json_decode(File::get(database_path('data/real-listings.json')), true);
        $photoDir = $this->option('photos') ?: base_path('../plan/assets/photos-original');
        $sql = ["-- Masaki Green Realty: the 8 real listings (B6, DEC-091). Import ONCE in phpMyAdmin, after schema.sql and seed.sql.",
            "-- Also upload the 'properties' folder into public_html/uploads (DEPLOYMENT.md). Stops with an error if MGR-0001 already exists.",
            'SET NAMES utf8mb4;', 'START TRANSACTION;'];

        foreach ($rows as $r) {
            if (Property::withTrashed()->where('reference', $r['ref'])->exists()) {
                $this->warn("{$r['ref']} already exists: skipped.");
                continue;
            }
            [$p, $text, $amenities] = $this->build($r);
            DB::transaction(function () use ($p, $text, $amenities, $r, $photoDir) {
                $p->save();
                $p->translations()->create(['locale' => Property::LOCALE] + $text);
                $p->amenities()->sync($amenities->pluck('id'));
                foreach ($r['photos'] as $i => $name) {
                    $file = collect(['jpg', 'jpeg', 'png'])->map(fn ($e) => "{$photoDir}/{$name}.{$e}")->first(fn ($f) => is_file($f));
                    if (! $file) {
                        throw new \RuntimeException("Photo {$name} not found in {$photoDir}");
                    }
                    $saved = ImageProcessor::store($file, $p->mediaDir(), ImageProcessor::LISTING_SIZES, $name);
                    $img = new PropertyImage(['caption' => $r['imageNote'], 'alt' => $text['title']]);
                    $img->forceFill(['path' => $saved['path'], 'width' => $saved['width'], 'height' => $saved['height'], 'sort_order' => $i + 1, 'is_cover' => $i === 0]);
                    $p->images()->save($img);
                }
            });
            $sql = array_merge($sql, $this->sqlFor($p->fresh(['images']), $text, $amenities));
            $this->info("{$p->reference} imported with ".count($r['photos']).' photos: /property/'.$p->slug);
        }

        if ($export = $this->option('export')) {
            $sql[] = 'COMMIT;';
            File::ensureDirectoryExists($export);
            File::put(rtrim($export, '/').'/real-listings.sql', implode("\n", $sql)."\n");
            $disk = Storage::disk('uploads');
            foreach ($disk->allFiles('properties') as $f) {
                if (preg_match('#^properties/mgr-000[1-8]/#', $f)) {
                    File::ensureDirectoryExists(dirname("{$export}/uploads/{$f}"));
                    File::put("{$export}/uploads/{$f}", $disk->get($f));
                }
            }
            $this->info("Exported SQL and photos to {$export}");
        }

        return self::SUCCESS;
    }

    /** @return array{0: Property, 1: array, 2: \Illuminate\Support\Collection} */
    private function build(array $r): array
    {
        $category = Category::where('name', $r['category'])->firstOrFail();
        $area = preg_replace('/\s*\((?!Africana).*\)$/', '', $r['area']); // "Tabata (Mandera Road)" → "Tabata"
        $location = Location::where('area', $area)->where('city', $r['city'])->firstOrFail();
        $code = match ($r['priceDisplay']) {
            'from' => 'from',
            'request' => 'on_request',
            default => $r['negotiable'] ? 'negotiable' : 'fixed',
        };
        $amenities = Amenity::whereIn('name', $r['amenities'])->get();
        if ($amenities->count() !== count($r['amenities'])) {
            throw new \RuntimeException("{$r['ref']}: unknown amenity in ".implode(', ', $r['amenities']));
        }

        $p = new Property;
        $p->forceFill([
            'reference' => $r['ref'],
            'category_id' => $category->id,
            'location_id' => $location->id,
            'transaction' => $r['tx'],
            'rent_term' => $r['tx'] === 'rent' ? ($r['rentTerm'] ?? 'month') : null,
            'price' => $r['price'],
            'currency' => $r['currency'],
            'price_display_option_id' => PriceDisplayOption::where('code', $code)->value('id'),
            'bedrooms' => in_array('bedrooms', $category->notAllowed(), true) ? null : $r['beds'],
            'bathrooms' => in_array('bathrooms', $category->notAllowed(), true) ? null : $r['baths'],
            'size_m2' => $r['sizeText'] ? null : $r['size'], // a size range (developments) goes into the highlights
            'land_m2' => $r['land'],
            'floors' => in_array('floors', $category->notAllowed(), true) ? null : $r['floors'],
            'availability' => strtolower($r['status']),
            'publication' => 'published',
            'featured' => $r['featured'],
            'approved_at' => now(),
            'published_at' => $r['added'].' 09:00:00',
            'created_at' => $r['added'].' 09:00:00',
        ]);
        $p->slug = Property::makeSlug($r['title'], $location->area, $r['ref']);

        $highlights = $r['highlights'];
        foreach (array_filter(['Units: '.$r['bedsLabel'] => $r['bedsLabel'], 'Unit sizes: '.$r['sizeText'] => $r['sizeText'], $r['unitRate'] => $r['unitRate']]) as $line => $_) {
            if (! in_array($line, $highlights, true) && ! collect($highlights)->contains(fn ($h) => str_contains($h, (string) $_))) {
                $highlights[] = $line;
            }
        }
        $text = [
            'title' => $r['title'],
            'short_description' => $r['short'],
            'description' => implode("\n\n", $r['description']),
            'highlights' => $highlights,
        ];

        return [$p, $text, $amenities];
    }

    /** SQL for one listing, looking up lists by slug so ids can differ between databases. */
    private function sqlFor(Property $p, array $text, $amenities): array
    {
        $q = fn ($v) => $v === null ? 'NULL' : (is_bool($v) ? (int) $v : (is_int($v) || is_float($v) ? $v : DB::getPdo()->quote((string) $v)));
        $cat = Category::find($p->category_id)->slug;
        $loc = Location::find($p->location_id)->slug;
        $opt = PriceDisplayOption::find($p->price_display_option_id)?->code;
        $now = $q(now()->toDateTimeString());
        $out = ["\n-- {$p->reference}",
            'INSERT INTO properties (reference, slug, agent_id, created_by, category_id, location_id, `transaction`, rent_term, price, currency, price_display_option_id, bedrooms, bathrooms, size_m2, land_m2, floors, availability, publication, approved_at, published_at, featured, created_at, updated_at) VALUES ('
            .implode(', ', [$q($p->reference), $q($p->slug), 'NULL', 'NULL',
                "(SELECT id FROM categories WHERE slug = {$q($cat)})", "(SELECT id FROM locations WHERE slug = {$q($loc)})",
                $q($p->transaction), $q($p->rent_term), $q($p->price), $q($p->currency),
                $opt ? "(SELECT id FROM price_display_options WHERE code = {$q($opt)})" : 'NULL',
                $q($p->bedrooms), $q($p->bathrooms), $q($p->size_m2), $q($p->land_m2), $q($p->floors),
                $q($p->availability), $q('published'), $now, $q($p->published_at->toDateTimeString()), (int) $p->featured, $q($p->created_at->toDateTimeString()), $now]).');',
            'SET @p = LAST_INSERT_ID();',
            'INSERT INTO property_translations (property_id, locale, title, short_description, description, highlights, is_machine_translated, created_at, updated_at) VALUES (@p, '
            .implode(', ', [$q('en'), $q($text['title']), $q($text['short_description']), $q($text['description']), $q(json_encode($text['highlights'], JSON_UNESCAPED_UNICODE)), 0, $now, $now]).');',
        ];
        if ($amenities->isNotEmpty()) {
            $out[] = 'INSERT INTO property_amenity (property_id, amenity_id) SELECT @p, id FROM amenities WHERE slug IN ('.$amenities->pluck('slug')->map($q)->implode(', ').');';
        }
        foreach ($p->images as $img) {
            $out[] = 'INSERT INTO property_images (property_id, path, width, height, caption, alt, sort_order, is_cover, created_at, updated_at) VALUES (@p, '
                .implode(', ', [$q($img->path), $q($img->width), $q($img->height), $q($img->caption), $q($img->alt), $q($img->sort_order), (int) $img->is_cover, $now, $now]).');';
        }

        return $out;
    }
}
