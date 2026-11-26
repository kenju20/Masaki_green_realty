<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

/**
 * Super admin > Settings (B13c, DEC-113): company details and social links used by the emails and,
 * from F26, the website; plus "Clear cache" after an update (DEPLOYMENT.md §3, replaces optimize:clear).
 */
class SettingsController extends Controller
{
    public const FIELDS = [
        'site_name' => 'Company name', 'legal_name' => 'Legal name', 'tagline' => 'Tagline', 'phone' => 'Phone (as shown)',
        'whatsapp_number' => 'WhatsApp number', 'public_email' => 'Public email', 'legal_email' => 'Data protection email', 'address' => 'Office address',
    ];

    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'linkedin' => 'LinkedIn'];

    public function edit(): View
    {
        return view('admin.settings', ['values' => Setting::values()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $https = ['nullable', 'url:https', 'max:255', 'starts_with:https://'];
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'legal_name' => ['required', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{9,30}$/'],
            'whatsapp_number' => ['required', 'regex:/^[1-9][0-9]{8,14}$/'],
            'public_email' => ['required', 'email', 'max:255'],
            'legal_email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:300'],
            'social' => ['array'],
            ...collect(self::SOCIAL)->keys()->mapWithKeys(fn ($k) => ["social.{$k}" => $https])->all(),
        ], [
            'phone.regex' => 'Enter the phone as it should be shown, e.g. +255 657 633 698.',
            'whatsapp_number.regex' => 'Digits only, with the country code and no + or spaces, e.g. 255657633698.',
            'social.*.url' => 'Enter the full page address, starting with https://',
            'social.*.starts_with' => 'Enter the full page address, starting with https://',
        ]);
        $before = Setting::values();
        $changed = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $value = trim((string) ($data[$key] ?? ''));
            if (($before[$key] ?? null) !== $value) {
                $changed[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
                Setting::put($key, $value);
            }
        }
        $social = collect(self::SOCIAL)->keys()->mapWithKeys(fn ($k) => [$k => filled($data['social'][$k] ?? null) ? trim($data['social'][$k]) : null])->all();
        if (($before['social_links'] ?? null) !== $social) {
            $changed['social_links'] = ['from' => $before['social_links'] ?? null, 'to' => $social];
            Setting::put('social_links', $social, 'json');
        }
        if ($changed) {
            ActivityLog::record($request->user(), 'settings.updated', null, $changed);
            Setting::applyToConfig(); // so this request (and anything it sends) uses the new values
        }

        return back()->with('status', $changed ? 'Settings saved. Emails use them straight away; the website from F26.' : 'Nothing changed.');
    }

    /** Clears the app's caches (config, routes, views, settings) without SSH. Uploads and data are untouched. */
    public function clearCache(Request $request): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['cache' => 'The cache could not be fully cleared: '.mb_strimwidth($e->getMessage(), 0, 160, '…')]);
        }
        Cache::forget(Setting::CACHE_KEY);
        ActivityLog::record($request->user(), 'settings.cache_cleared');

        return back()->with('status', 'Cache cleared.');
    }
}
