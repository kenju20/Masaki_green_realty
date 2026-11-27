<?php

use App\Http\Controllers\Api\AgentApplicationController;
use App\Http\Controllers\Api\AgentProfileController;
use App\Http\Controllers\Api\ClientAuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\SettingsController as ApiSettingsController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

// Rate limits: the third throttle parameter gives each its own counter (F20 fix).
// Client accounts for the React site (DEC-033). Cookie sessions via Sanctum (same domain).
// Listing and search endpoints (B7), enquiries (B10). API notes: plan/docs/API.md (B17); update them when adding an address.
Route::prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::post('register', [ClientAuthController::class, 'register'])->middleware('throttle:6,1,register');
        Route::post('login', [ClientAuthController::class, 'login']);
        Route::post('forgot-password', [ClientAuthController::class, 'forgotPassword'])->middleware('throttle:6,1,forgot');
        Route::post('reset-password', [ClientAuthController::class, 'resetPassword'])->middleware('throttle:6,1,reset');
    });
    Route::get('session', [ClientAuthController::class, 'session']);
    Route::post('email/resend', [ClientAuthController::class, 'resendVerification'])->middleware('throttle:6,1,resend');
    Route::get('email/verify/{id}/{hash}', [ClientAuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:20,1,verify'])->whereNumber('id')->name('verification.verify');

    Route::middleware(['auth:sanctum', 'role:client'])->group(function () {
        Route::get('me', [ClientAuthController::class, 'me']);
        Route::put('profile', [ClientAuthController::class, 'updateProfile']);
        Route::put('password', [ClientAuthController::class, 'updatePassword']);
        Route::post('logout', [ClientAuthController::class, 'logout']);
    });
});

// Agents (B4): applications from the React "Become an agent" page (F21) and public profiles (F22)
Route::post('agent-applications', [AgentApplicationController::class, 'store'])->middleware('throttle:5,60,agent-apply');
Route::get('agent-applications/{application}', [AgentApplicationController::class, 'show'])->whereNumber('application')->middleware('throttle:20,1,agent-app-view');
Route::post('agent-applications/{application}', [AgentApplicationController::class, 'update'])->whereNumber('application')->middleware('throttle:5,60,agent-app-update');
Route::get('agents/{slug}', [AgentProfileController::class, 'show'])->where('slug', '[a-z0-9-]+');

// Public listings (B7): read-only, public listings only (Property::public())
Route::middleware('throttle:120,1,listings')->group(function () {
    Route::get('properties', [PropertyController::class, 'index']);
    Route::get('properties/compare', [PropertyController::class, 'compare']);
    Route::get('properties/by-refs', [PropertyController::class, 'byRefs']);
    Route::get('properties/{slug}', [PropertyController::class, 'show'])->where('slug', '[a-z0-9-]+');
    Route::get('property-filters', [PropertyController::class, 'filters']);
    Route::get('exchange-rate', [PropertyController::class, 'exchangeRate']);
});

// Website enquiries (B10, DEC-104): 5 per 10 minutes per connection, plus a spam-trap field
Route::post('enquiries', [EnquiryController::class, 'store'])->middleware('throttle:5,10,enquiries');

// Languages for the website's switcher (B9, DEC-107); hidden while English only
Route::get('languages', fn () => response()->json(Locales::forSwitcher()));

// Newsletter (F24, DEC-109): double opt-in; same answer whether or not someone is on the list
Route::post('newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:5,10,newsletter');
Route::get('newsletter/confirm/{subscriber}', [NewsletterController::class, 'confirm'])->whereNumber('subscriber')->name('newsletter.confirm');
Route::post('newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'])->middleware('throttle:20,10,unsubscribe');

// Insights articles (B13a): published only; the React pages read these in F26
Route::get('insights/categories', [InsightController::class, 'categories']);
Route::get('insights', [InsightController::class, 'index']);
Route::get('insights/{slug}', [InsightController::class, 'show'])->where('slug', '[a-z0-9-]+');

// FAQ, legal pages and team (B13b); the React pages read these in F26
Route::get('faq', [ContentController::class, 'faq']);
Route::get('pages/{key}', [ContentController::class, 'page'])->where('key', 'privacy|terms|cookies');
Route::get('team', [ContentController::class, 'team']);

// Public company details (B13c, DEC-113)
Route::get('settings', [ApiSettingsController::class, 'show']);
