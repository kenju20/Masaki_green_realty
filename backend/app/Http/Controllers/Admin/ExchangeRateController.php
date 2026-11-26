<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use App\Support\ActivityLog;
use App\Support\ExchangeRates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Exchange rate for the Super admin (B8): current rate, history, "Update now", manual entry. */
class ExchangeRateController extends Controller
{
    public function index(): View
    {
        return view('admin.exchange-rate', [
            'current' => ExchangeRates::current(),
            'history' => ExchangeRate::with('enteredBy')->orderByDesc('rate_date')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function fetch(Request $request): RedirectResponse
    {
        try {
            $r = ExchangeRates::fetchFromBot();
        } catch (RuntimeException $e) {
            ActivityLog::record($request->user(), 'exchange_rate.fetch_failed', null, ['error' => $e->getMessage()]);

            return back()->withErrors(['fetch' => $e->getMessage().' The previous rate is still in use; you can enter a rate by hand below.']);
        }
        ActivityLog::record($request->user(), 'exchange_rate.fetched', $r, ['rate' => (float) $r->rate, 'date' => $r->rate_date->toDateString()]);

        return back()->with('status', 'Bank of Tanzania rate for '.$r->rate_date->format('j M Y').': '.number_format((float) $r->rate, 2).' TZS per USD.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rate' => ['required', 'numeric', 'min:'.ExchangeRates::MIN_RATE, 'max:'.ExchangeRates::MAX_RATE],
            'rate_date' => ['required', 'date', 'before_or_equal:today'],
        ], ['rate.min' => 'Enter TZS per 1 USD, between '.number_format(ExchangeRates::MIN_RATE).' and '.number_format(ExchangeRates::MAX_RATE).'.',
            'rate.max' => 'Enter TZS per 1 USD, between '.number_format(ExchangeRates::MIN_RATE).' and '.number_format(ExchangeRates::MAX_RATE).'.']);
        $r = ExchangeRates::saveManual((float) $data['rate'], $data['rate_date'], $request->user());
        ActivityLog::record($request->user(), 'exchange_rate.entered', $r, ['rate' => (float) $r->rate, 'date' => $r->rate_date->toDateString()]);

        return back()->with('status', 'Rate saved: '.number_format((float) $r->rate, 2).' TZS per USD for '.$r->rate_date->format('j M Y').'.');
    }
}
