<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AgentApplicationController;
use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\EmailTestController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InsightController;
use App\Http\Controllers\Admin\LegalPageController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ExchangeRateController;
use App\Http\Controllers\Admin\PersonalDataController;
use App\Http\Controllers\Admin\ListingController as AdminListingController;
use App\Http\Controllers\Admin\ListsController;
use App\Http\Controllers\Agent\ListingController as AgentListingController;
use App\Http\Controllers\Auth\StaffAuthController;
use App\Http\Controllers\ListingMediaController;
use App\Http\Controllers\BrochureController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SpaController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\EnquiryController;
use App\Http\Controllers\Staff\LocationSearchController;
use App\Http\Controllers\Staff\ProfileController;
use Illuminate\Support\Facades\Route;

// Public pages are the React site, served by the fallback route at the end (F15).
// Health check: GET /up (bootstrap/app.php).

// Staff sign-in (DEC-065, DEC-083): Super admins and Admins at /admin, agents at /agent.
// Home pages, My profile and password for both areas (B15, DEC-117).
foreach (['admin' => 'role:super_admin,admin', 'agent' => 'role:agent'] as $area => $roleMiddleware) {
    Route::prefix($area)->name($area.'.')->group(function () use ($area, $roleMiddleware) {
        Route::middleware('guest')->group(function () use ($area) {
            Route::get('login', [StaffAuthController::class, 'showLogin'])->defaults('area', $area)->name('login');
            Route::post('login', [StaffAuthController::class, 'login'])->defaults('area', $area)->name('login.attempt');
            Route::get('forgot-password', [StaffAuthController::class, 'showForgot'])->defaults('area', $area)->name('password.request');
            Route::post('forgot-password', [StaffAuthController::class, 'sendResetLink'])->defaults('area', $area)
                ->middleware('throttle:6,1,staff-forgot')->name('password.email');
        });
        Route::middleware(['auth', $roleMiddleware])->group(function () use ($area) {
            Route::get('/', [DashboardController::class, $area])->name('dashboard');
            Route::get('profile', [ProfileController::class, 'edit'])->defaults('area', $area)->name('profile');
            Route::put('profile/password', [ProfileController::class, 'password'])->defaults('area', $area)
                ->middleware('throttle:6,1,staff-password')->name('profile.password');
            if ($area === 'agent') {
                Route::put('profile/details', [ProfileController::class, 'details'])->defaults('area', $area)->name('profile.details');
            }
            Route::post('logout', [StaffAuthController::class, 'logout'])->defaults('area', $area)->name('logout');
        });
    });
}

// Agents (B4): applications review and agent management, Super admins and Admins
Route::prefix('admin/agents')->name('admin.agents.')
    ->middleware(['auth', 'role:super_admin,admin', 'can:manage-agents'])->group(function () {
        Route::get('applications', [AgentApplicationController::class, 'index'])->name('applications');
        Route::get('applications/{application}', [AgentApplicationController::class, 'show'])->whereNumber('application')->name('application');
        Route::post('applications/{application}/review', [AgentApplicationController::class, 'review'])->whereNumber('application')->name('review');
        Route::post('applications/{application}/request-info', [AgentApplicationController::class, 'requestInfo'])->whereNumber('application')->name('request-info');
        Route::post('applications/{application}/reject', [AgentApplicationController::class, 'reject'])->whereNumber('application')->name('reject');
        Route::post('applications/{application}/approve', [AgentApplicationController::class, 'approve'])->whereNumber('application')->name('approve');

        Route::get('/', [AgentController::class, 'index'])->name('index');
        Route::get('{agent}', [AgentController::class, 'show'])->whereNumber('agent')->name('show');
        Route::post('{agent}/display', [AgentController::class, 'updateDisplay'])->whereNumber('agent')->name('display');
        Route::put('{agent}/details', [AgentController::class, 'updateDetails'])->whereNumber('agent')->name('details');
        Route::post('{agent}/suspend', [AgentController::class, 'suspend'])->whereNumber('agent')->name('suspend');
        Route::post('{agent}/reactivate', [AgentController::class, 'reactivate'])->whereNumber('agent')->name('reactivate');
    });

// Listings (B5, DEC-023). Agents: their own listings. Admins: all listings and approval.
Route::prefix('agent/listings')->name('agent.listings.')
    ->middleware(['auth', 'role:agent', 'can:manage-own-listings'])->group(function () {
        Route::get('/', [AgentListingController::class, 'index'])->name('index');
        Route::get('create', [AgentListingController::class, 'create'])->name('create');
        Route::post('/', [AgentListingController::class, 'store'])->name('store');
        Route::get('{listing}/edit', [AgentListingController::class, 'edit'])->whereNumber('listing')->name('edit');
        Route::put('{listing}', [AgentListingController::class, 'update'])->whereNumber('listing')->name('update');
        Route::post('{listing}/submit', [AgentListingController::class, 'submit'])->whereNumber('listing')->name('submit');
        Route::post('{listing}/availability', [AgentListingController::class, 'availability'])->whereNumber('listing')->name('availability');
    });

Route::prefix('admin')->middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::prefix('listings')->name('admin.listings.')->group(function () {
        Route::middleware('can:manage-own-listings')->group(function () {
            Route::get('/', [AdminListingController::class, 'index'])->name('index');
            Route::get('create', [AdminListingController::class, 'create'])->name('create');
            Route::post('/', [AdminListingController::class, 'store'])->name('store');
            Route::get('{listing}/edit', [AdminListingController::class, 'edit'])->whereNumber('listing')->name('edit');
            Route::put('{listing}', [AdminListingController::class, 'update'])->whereNumber('listing')->name('update');
        });
        Route::middleware('can:approve-listings')->group(function () {
            Route::post('{listing}/approve', [AdminListingController::class, 'approve'])->whereNumber('listing')->name('approve');
            Route::post('{listing}/send-back', [AdminListingController::class, 'sendBack'])->whereNumber('listing')->name('send-back');
            Route::post('{listing}/archive', [AdminListingController::class, 'archive'])->whereNumber('listing')->name('archive');
        });
        Route::delete('{listing}', [AdminListingController::class, 'destroy'])->whereNumber('listing')
            ->middleware('can:delete-permanently')->name('destroy');
    });

    // Exchange rate (B8): Super admin only (site settings, DEC-028)
    Route::prefix('exchange-rate')->name('admin.exchange-rate.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [ExchangeRateController::class, 'index'])->name('index');
        Route::post('fetch', [ExchangeRateController::class, 'fetch'])->middleware('throttle:10,1,rate-fetch')->name('fetch');
        Route::post('/', [ExchangeRateController::class, 'store'])->name('store');
    });

    // Newsletter subscribers (F24, DEC-109): Super admin only
    Route::prefix('newsletter')->name('admin.newsletter.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [NewsletterController::class, 'index'])->name('index');
        Route::get('export', [NewsletterController::class, 'export'])->name('export');
    });

    // Test email (B11, DEC-105): Super admin checks the SMTP settings without SSH
    Route::prefix('email')->name('admin.email.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [EmailTestController::class, 'index'])->name('index');
        Route::post('test', [EmailTestController::class, 'send'])->middleware('throttle:5,10,email-test')->name('test');
        Route::post('failed/retry', [EmailTestController::class, 'retry'])->name('retry-all');
        Route::post('failed/{uuid}/retry', [EmailTestController::class, 'retry'])->whereUuid('uuid')->name('retry');
    });

    // Insights articles (B13a, DEC-110, DEC-111): Admins and Super admin; permanent delete Super admin only
    Route::prefix('insights')->name('admin.insights.')->middleware('can:manage-content')->whereNumber('insight')->group(function () {
        Route::get('/', [InsightController::class, 'index'])->name('index');
        Route::get('new', [InsightController::class, 'create'])->name('create');
        Route::post('/', [InsightController::class, 'store'])->name('store');
        Route::get('{insight}/edit', [InsightController::class, 'edit'])->name('edit');
        Route::put('{insight}', [InsightController::class, 'update'])->name('update');
        Route::get('{insight}/preview', [InsightController::class, 'preview'])->name('preview');
        Route::post('{insight}/publish', [InsightController::class, 'publish'])->name('publish');
        Route::post('{insight}/archive', [InsightController::class, 'archive'])->name('archive');
        Route::post('{insight}/draft', [InsightController::class, 'draft'])->name('draft');
        Route::delete('{insight}', [InsightController::class, 'destroy'])->name('destroy');
    });

    // FAQ and team (B13b, DEC-112): Admins and Super admin; team permanent delete Super admin only
    Route::prefix('faq')->name('admin.faq.')->middleware('can:manage-content')->whereNumber(['faq', 'group'])->group(function () {
        Route::get('/', [FaqController::class, 'index'])->name('index');
        Route::post('groups', [FaqController::class, 'storeGroup'])->name('groups.store');
        Route::put('groups/{group}', [FaqController::class, 'updateGroup'])->name('groups.update');
        Route::get('new', [FaqController::class, 'create'])->name('create');
        Route::post('/', [FaqController::class, 'store'])->name('store');
        Route::get('{faq}/edit', [FaqController::class, 'edit'])->name('edit');
        Route::put('{faq}', [FaqController::class, 'update'])->name('update');
    });
    Route::prefix('team')->name('admin.team.')->middleware('can:manage-content')->whereNumber('member')->group(function () {
        Route::get('/', [TeamController::class, 'index'])->name('index');
        Route::get('new', [TeamController::class, 'create'])->name('create');
        Route::post('/', [TeamController::class, 'store'])->name('store');
        Route::get('{member}/edit', [TeamController::class, 'edit'])->name('edit');
        Route::put('{member}', [TeamController::class, 'update'])->name('update');
        Route::delete('{member}', [TeamController::class, 'destroy'])->name('destroy');
    });
    // Site settings and Clear cache (B13c, DEC-113): Super admin only
    Route::prefix('settings')->name('admin.settings.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [SettingsController::class, 'edit'])->name('edit');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
        Route::post('clear-cache', [SettingsController::class, 'clearCache'])->name('clear-cache');
    });
    // Staff accounts and the activity log (B15, DEC-028, DEC-117): Super admin only
    Route::prefix('users')->name('admin.users.')->middleware('can:manage-admin-users')->whereNumber('user')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->middleware('throttle:20,60,staff-invite')->name('store');
        Route::post('{user}/role', [UserController::class, 'role'])->name('role');
        Route::post('{user}/suspend', [UserController::class, 'suspend'])->name('suspend');
        Route::post('{user}/reactivate', [UserController::class, 'reactivate'])->name('reactivate');
        Route::post('{user}/resend', [UserController::class, 'resend'])->middleware('throttle:10,60,staff-invite-resend')->name('resend');
    });
    Route::get('activity', [ActivityController::class, 'index'])->middleware('can:manage-admin-users')->name('admin.activity.index');

    // Personal data requests (B18, DEC-120): Super admin only; searches by POST so no email or phone in addresses
    Route::prefix('personal-data')->name('admin.personal-data.')->middleware('can:handle-personal-data')->group(function () {
        Route::get('/', [PersonalDataController::class, 'index'])->name('index');
        Route::post('find', [PersonalDataController::class, 'search'])->middleware('throttle:60,1,personal-data')->name('search');
        Route::post('download', [PersonalDataController::class, 'export'])->name('export');
        Route::post('delete', [PersonalDataController::class, 'erase'])->name('erase');
    });

    // Legal pages (B13b, DEC-112): Super admin only
    Route::prefix('legal')->name('admin.legal.')->middleware('can:manage-settings')->where(['key' => 'privacy|terms|cookies'])->group(function () {
        Route::get('/', [LegalPageController::class, 'index'])->name('index');
        Route::get('{key}', [LegalPageController::class, 'edit'])->name('edit');
        Route::put('{key}', [LegalPageController::class, 'update'])->name('update');
    });

    // Reviewing locations typed in on the listing form (B21, DEC-124); rename uses the normal Save
    Route::prefix('lists/locations/{id}')->name('admin.lists.locations.')->middleware('can:manage-content')->whereNumber('id')->group(function () {
        Route::post('approve', [ListsController::class, 'approveLocation'])->name('approve');
        Route::post('merge', [ListsController::class, 'mergeLocation'])->name('merge');
    });

    Route::prefix('lists/{list}')->name('admin.lists.')->middleware('can:manage-content')
        ->where(['list' => 'categories|amenities|locations|price-display|insight-categories'])->group(function () {
            Route::get('/', [ListsController::class, 'index'])->name('index');
            Route::post('/', [ListsController::class, 'store'])->name('store');
            Route::put('{id}', [ListsController::class, 'update'])->whereNumber('id')->name('update');
        });
});

// Location suggestions for the listing form's search box (B21, DEC-124): staff only, read-only
foreach (['agent' => ['role:agent', 'can:manage-own-listings'], 'admin' => ['role:super_admin,admin', 'can:manage-own-listings']] as $area => $mw) {
    Route::get("{$area}/locations/search", LocationSearchController::class)
        ->middleware(['auth', ...$mw, 'throttle:60,1,location-search'])->name("{$area}.locations.search");
}

// Listing photos and videos (B6), same actions for agents (own listings) and admins
foreach (['agent' => ['role:agent', 'can:manage-own-listings'], 'admin' => ['role:super_admin,admin', 'can:manage-own-listings']] as $area => $mw) {
    Route::prefix("{$area}/listings/{listing}")->name("{$area}.listings.")->whereNumber(['listing', 'photo', 'video'])
        ->middleware(['auth', ...$mw])->group(function () use ($area) {
            Route::post('photos', [ListingMediaController::class, 'storePhotos'])->defaults('area', $area)->name('photos.store');
            Route::put('photos/{photo}', [ListingMediaController::class, 'updatePhoto'])->defaults('area', $area)->name('photos.update');
            Route::post('photos/{photo}/cover', [ListingMediaController::class, 'coverPhoto'])->defaults('area', $area)->name('photos.cover');
            Route::post('photos/{photo}/move', [ListingMediaController::class, 'movePhoto'])->defaults('area', $area)->name('photos.move');
            Route::delete('photos/{photo}', [ListingMediaController::class, 'destroyPhoto'])->defaults('area', $area)->name('photos.destroy');
            Route::post('videos', [ListingMediaController::class, 'storeVideo'])->defaults('area', $area)->name('videos.store');
            Route::delete('videos/{video}', [ListingMediaController::class, 'destroyVideo'])->defaults('area', $area)->name('videos.destroy');
        });
}

// Enquiries and leads (B10, DEC-017, DEC-104). Admins: all leads, contact details, reassign, export.
// Agents: leads on their own listings and leads assigned to them (record checks in EnquiryPolicy).
Route::get('admin/enquiries/export', [EnquiryController::class, 'export'])
    ->middleware(['auth', 'role:super_admin,admin', 'can:view-all-leads'])->name('admin.enquiries.export');
foreach (['admin' => ['role:super_admin,admin', 'can:view-all-leads'], 'agent' => ['role:agent', 'can:manage-own-listings']] as $area => $mw) {
    Route::prefix("{$area}/enquiries")->name("{$area}.enquiries.")->whereNumber('enquiry')
        ->middleware(['auth', ...$mw])->group(function () use ($area) {
            Route::get('/', [EnquiryController::class, 'index'])->defaults('area', $area)->name('index');
            Route::get('{enquiry}', [EnquiryController::class, 'show'])->defaults('area', $area)->name('show');
            Route::post('{enquiry}/status', [EnquiryController::class, 'status'])->defaults('area', $area)->name('status');
            Route::post('{enquiry}/notes', [EnquiryController::class, 'note'])->defaults('area', $area)->name('note');
            if ($area === 'admin') {
                Route::post('{enquiry}/reassign', [EnquiryController::class, 'reassign'])->defaults('area', $area)->name('reassign');
            }
        });
}

// Staff password reset page (the link in the reset email). Clients reset on the React site (F20).
Route::middleware('guest')->group(function () {
    Route::get('reset-password/{token}', [StaffAuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [StaffAuthController::class, 'reset'])->name('password.update');
});

// Every other address: the React public site (F15, DEC-047). Must stay last.
// robots.txt and sitemap.xml, made on request (B14, DEC-116)
Route::get('robots.txt', [SeoController::class, 'robots']);
// Property PDF brochure (B16, DEC-118): limited per visitor so the shared server isn't overloaded
Route::get('property/{slug}/brochure.pdf', BrochureController::class)->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:20,1,brochure')->name('brochure');
Route::get('sitemap.xml', [SeoController::class, 'sitemap']);

Route::fallback(SpaController::class);
