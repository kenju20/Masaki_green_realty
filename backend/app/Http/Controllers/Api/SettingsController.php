<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Public company details for the website (B13c, DEC-113; used by the React pages from F26). Nothing private. */
class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $c = config('company');

        return response()->json(['company' => [
            'name' => $c['name'],
            'legal_name' => $c['legal_name'],
            'tagline' => $c['tagline'],
            'phone' => $c['phone'],
            'phone_href' => 'tel:'.preg_replace('/[^\d+]/', '', $c['phone']),
            'whatsapp_number' => $c['whatsapp'],
            'email' => $c['email'],
            'legal_email' => $c['legal_email'],
            'address' => $c['address'],
            // only networks with a page address (DEC-113)
            'social' => array_filter((array) $c['social']),
        ]]);
    }
}
