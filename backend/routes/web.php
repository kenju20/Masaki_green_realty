<?php

use App\Http\Controllers\Admin\AgentApplicationController;
use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Auth\StaffAuthController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

// Public pages are the React site, served by the fallback route at the end (F15).
// Health check: GET /up (bootstrap/app.php).

// Staff sign-in (DEC-065, DEC-083): Super admins and Admins at /admin, agents at /agent.
// Dashboards are placeholders until B15.
foreach (['admin' => 'role:super_admin,admin', 'agent' => 'role:agent'] as $area => $roleMiddleware) {
    Route::prefix($area)->name($area.'.')->group(function () use ($area, $roleMiddleware) {
        Route::middleware('guest')->group(function () use ($area) {
            Route::get('login', [StaffAuthController::class, 'showLogin'])->defaults('area', $area)->name('login');
            Route::post('login', [StaffAuthController::class, 'login'])->defaults('area', $area)->name('login.attempt');
            Route::get('forgot-password', [StaffAuthController::class, 'showForgot'])->defaults('area', $area)->name('password.request');
            Route::post('forgot-password', [StaffAuthController::class, 'sendResetLink'])->defaults('area', $area)
                ->middleware('throttle:6,1')->name('password.email');
        });
        Route::middleware(['auth', $roleMiddleware])->group(function () use ($area) {
            Route::get('/', [StaffAuthController::class, 'dashboard'])->defaults('area', $area)->name('dashboard');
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
        Route::post('{agent}/suspend', [AgentController::class, 'suspend'])->whereNumber('agent')->name('suspend');
        Route::post('{agent}/reactivate', [AgentController::class, 'reactivate'])->whereNumber('agent')->name('reactivate');
    });

// Staff password reset page (the link in the reset email). Clients reset on the React site (F20).
Route::middleware('guest')->group(function () {
    Route::get('reset-password/{token}', [StaffAuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [StaffAuthController::class, 'reset'])->name('password.update');
});

// Every other address: the React public site (F15, DEC-047). Must stay last.
Route::fallback(SpaController::class);
