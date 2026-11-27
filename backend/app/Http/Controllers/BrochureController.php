<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\Brochure;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** GET /property/{slug}/brochure.pdf — every listing visitors can open (B16, DEC-118). */
class BrochureController extends Controller
{
    public function __invoke(Request $request, string $slug): BinaryFileResponse
    {
        $p = Property::public()->where('slug', $slug)->with(Brochure::WITH)->first();
        if (! $p) {
            // archived or deleted after being listed: gone, like the page (B14, DEC-116)
            $gone = Property::withTrashed()->where('slug', $slug)->whereNotNull('published_at')
                ->where(fn ($q) => $q->where('publication', 'archived')->orWhereNotNull('deleted_at'))->exists();
            abort($gone ? 410 : 404, $gone ? 'This property is no longer listed.' : 'This property is not available.');
        }

        try {
            $file = Brochure::file($p, Locales::fromRequest($request));
        } catch (Throwable $e) {
            Log::error('Brochure could not be made', ['reference' => $p->reference, 'error' => $e->getMessage()]);
            abort(503, 'The brochure could not be made right now. Please try again in a moment.');
        }

        return response()->download($file, Brochure::filename($p), [
            'Content-Type' => 'application/pdf',
            'X-Robots-Tag' => 'noindex',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }
}
