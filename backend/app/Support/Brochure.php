<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\Seo\Seo;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Property PDF brochures made from the listing record (B16, DEC-010, DEC-118).
 * Each brochure is made once and the saved copy is reused until anything printed on it
 * changes (listing, photos, agent details, company details, exchange rate): the file name
 * carries a fingerprint of that content. Old copies are removed by `brochures:clean`.
 */
class Brochure
{
    /** Change when the photo sizes or this code change; edits to the layout file are picked up on their own. */
    private const LAYOUT_VERSION = 1;

    public const WITH = [...PropertyPresenter::CARD_WITH, 'amenities', 'agent.agentProfile.user.agentDisplay'];

    public static function dir(): string
    {
        return storage_path('app/brochures');
    }

    /** Path of the PDF, made now if there is no saved copy for the current content. */
    public static function file(Property $p, string $locale): string
    {
        $data = self::data($p, $locale);
        $hash = substr(sha1(json_encode([self::LAYOUT_VERSION, sha1_file(resource_path('views/brochure/property.blade.php')), $data, $p->images->map(fn ($i) => [$i->path, $i->updated_at?->timestamp])->all()])), 0, 16);
        $path = self::dir()."/{$p->id}-{$locale}-{$hash}.pdf";
        if (is_file($path)) {
            touch($path); // still in use: kept by the clean-up

            return $path;
        }
        File::ensureDirectoryExists(self::dir());
        $tmp = $path.'.'.bin2hex(random_bytes(4)).'.tmp';
        file_put_contents($tmp, self::render($p, $data));
        rename($tmp, $path);
        // earlier versions of this listing's brochure in this language are no longer needed
        foreach (glob(self::dir()."/{$p->id}-{$locale}-*.pdf") ?: [] as $old) {
            if ($old !== $path) {
                @unlink($old);
            }
        }

        return $path;
    }

    public static function filename(Property $p): string
    {
        return $p->reference.'-brochure.pdf';
    }

    /** Everything printed on the brochure, as plain values (no photos). */
    public static function data(Property $p, string $locale): array
    {
        $t = $p->text($locale);
        $price = PropertyPresenter::price($p);
        $approx = $price['approx'];
        $suffix = $p->transaction === 'rent' && ! $price['on_request'] ? ($p->rent_term === 'year' ? ' / year' : ' / month') : '';
        $from = ($price['display']['code'] ?? null) === 'from';
        $agent = $p->agent?->agentProfile?->publicData(); // only the details the admin allows (DEC-086, DEC-103)
        $location = collect([$p->location?->area, $p->location?->city, $p->location?->region])->filter()->unique()->implode(', ');

        $specs = array_filter([
            'Type' => $p->category?->name,
            'Price terms' => $price['on_request'] ? 'Price on request' : ($price['display']['label'] ?? 'Fixed'),
            'Bedrooms' => $p->bedrooms,
            'Bathrooms' => $p->bathrooms,
            'Floor area' => $p->size_m2 !== null ? number_format((float) $p->size_m2).' m²' : null,
            'Land size' => $p->land_m2 !== null ? number_format((float) $p->land_m2).' m²' : null,
            'Floors' => $p->floors,
            'Status' => Property::AVAILABILITY[$p->availability] ?? $p->availability,
        ], fn ($v) => $v !== null && $v !== '');

        return [
            'reference' => $p->reference,
            'transaction' => $p->transaction === 'sale' ? 'For Sale' : 'For Rent',
            'status' => $p->availability === 'available' ? null : (Property::AVAILABILITY[$p->availability] ?? null),
            'title' => $t?->title ?? $p->reference,
            'location' => $location,
            'price' => $price['on_request'] ? 'Price on request' : ($from ? 'From ' : '').Seo::money((float) $price['amount'], $price['currency']).$suffix,
            'approx' => $price['on_request'] ? null : ($approx
                ? '≈ '.($from ? 'from ' : '').Seo::money($approx['amount'], $approx['currency']).$suffix.' (approx.)'
                : 'Converted price on request'),
            'rate_note' => $approx ? sprintf('Approximate, at %s rate of TZS %s per USD on %s. The listed price is the official one.',
                $approx['source'] === 'bot' ? 'the Bank of Tanzania' : 'the Masaki Green Realty',
                number_format($approx['rate'], 2), Carbon::parse($approx['rate_date'])->format('j M Y')) : null,
            'specs' => $specs,
            'description' => collect(preg_split('/\n\s*\n/', trim((string) ($t?->description ?? $t?->short_description))))->map(fn ($s) => trim($s))->filter()->values()->all(),
            'highlights' => array_values(array_filter($t?->highlights ?? [])),
            'amenities' => $p->amenities->sortBy('sort_order')->pluck('name')->values()->all(),
            'agent' => $agent ? array_filter(['name' => $agent['name'], 'specialty' => $agent['specialty'], 'phone' => $agent['phone'], 'email' => $agent['email']]) : null,
            'company' => [
                'name' => config('company.name'), 'phone' => config('company.phone'), 'email' => config('company.email'),
                'whatsapp' => self::spaced((string) config('company.whatsapp')),
                'address' => config('company.address'), 'site' => parse_url(Seo::url('/'), PHP_URL_HOST),
            ],
            'url' => Seo::url(Locales::prefix($locale).'/property/'.$p->slug),
            'made_on' => today()->format('j M Y'),
            'image_note' => self::imageNote($p),
        ];
    }

    /** The HTML given to the PDF maker (also used by the tests). */
    public static function html(Property $p, string $locale, bool $withImages = true): string
    {
        return self::view($p, self::data($p, $locale), $withImages);
    }

    private static function view(Property $p, array $data, bool $withImages): string
    {
        $cover = $p->images->firstWhere('is_cover', true) ?? $p->images->first();
        $others = $p->images->reject(fn ($i) => $cover && $i->is($cover))->take(3)->values();

        return view('brochure.property', $data + [
            'logo' => 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('brochure/masaki-logo.png'))),
            'hero' => $withImages && $cover ? self::jpeg($cover, 1600, 1200, 500) : null,
            'thumbs' => $withImages ? $others->map(fn ($i) => self::jpeg($i, 800, 400, 240))->filter()->values()->all() : [],
        ])->render();
    }

    private static function render(Property $p, array $data): string
    {
        $fonts = storage_path('app/dompdf');
        File::ensureDirectoryExists($fonts);
        $options = new Options([
            'isRemoteEnabled' => false, // only what we embed: no outside addresses
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans', // has ≈, ² and accented letters
            'defaultPaperSize' => 'a4',
            'fontDir' => $fonts,
            'fontCache' => $fonts,
            'tempDir' => $fonts,
            'chroot' => [resource_path('brochure')],
        ]);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(self::view($p, $data, true), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->addInfo('Title', $data['title'].' ('.$data['reference'].')');
        $pdf->addInfo('Author', (string) config('company.name'));
        $pdf->render();

        return $pdf->output();
    }

    /** A photo cropped to the brochure frame, as an embedded JPEG (the PDF maker can't read WebP). */
    private static function jpeg(PropertyImage $img, int $size, int $w, int $h): ?string
    {
        try {
            $disk = Storage::disk('uploads');
            $path = ImageProcessor::sizePath($img->path, $size);
            $path = $disk->exists($path) ? $path : ($disk->exists($img->path) ? $img->path : null);
            $src = $path ? @imagecreatefromstring($disk->get($path)) : false;
            if (! $src) {
                return null;
            }
            [$sw, $sh] = [imagesx($src), imagesy($src)];
            $scale = max($w / $sw, $h / $sh);
            [$cw, $ch] = [(int) round($w / $scale), (int) round($h / $scale)];
            $out = imagecreatetruecolor($w, $h);
            imagecopyresampled($out, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $w, $h, $cw, $ch);
            ob_start();
            imagejpeg($out, null, 82);

            return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
        } catch (Throwable) {
            return null; // a missing photo never stops the brochure
        }
    }

    /** One caption shared by every photo (e.g. developer renders) is printed under the photos, as on the page. */
    private static function imageNote(Property $p): ?string
    {
        $captions = $p->images->pluck('caption')->filter()->unique();

        return $p->images->count() > 1 && $captions->count() === 1 && $p->images->every(fn ($i) => $i->caption === $captions->first()) ? $captions->first() : null;
    }

    /** "255657633698" → "+255 657 633 698", as on the website. */
    private static function spaced(string $digits): ?string
    {
        $d = preg_replace('/\D/', '', $digits);

        return $d === '' ? null : '+'.trim(substr($d, 0, 3).' '.implode(' ', str_split(substr($d, 3), 3)));
    }

    /** Remove saved copies not used for 30 days (and leftovers from interrupted runs). */
    public static function clean(int $days = 30): int
    {
        $n = 0;
        foreach (glob(self::dir().'/*') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < now()->subDays($days)->getTimestamp() || str_ends_with($f, '.tmp') && filemtime($f) < now()->subHour()->getTimestamp()) {
                @unlink($f) && $n++;
            }
        }

        return $n;
    }
}
