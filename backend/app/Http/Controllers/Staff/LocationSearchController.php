<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\Locations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suggestions for the listing form's Location box (B21, DEC-124). Staff only, read-only, not part
 * of the public API. Agents get reviewed locations plus the unreviewed ones they added themselves.
 */
class LocationSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';

        return response()->json(Locations::suggest((string) $q, $request->user()))
            ->header('Cache-Control', 'no-store, private');
    }
}
