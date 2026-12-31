<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\CheckEmailController;
use App\Http\Controllers\Auth\LoginLinkController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DayLogController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\PastPeriodController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PeriodEndController;
use App\Http\Controllers\PeriodLogController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SuggestionDismissalController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\UndoController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [WelcomeController::class, 'show'])->name('welcome');
    Route::get('/start', [RegistrationController::class, 'create'])->name('register');
    Route::post('/start', [RegistrationController::class, 'store'])->middleware('throttle:sign-in');
    Route::get('/sign-in', [LoginLinkController::class, 'create'])->name('login');
    Route::post('/sign-in', [LoginLinkController::class, 'store'])->middleware('throttle:sign-in');
    Route::get('/check-email', [CheckEmailController::class, 'show'])->name('check-email');
    Route::get('/sign-in/{token}', [SessionController::class, 'create'])->name('session.create');
    Route::post('/sign-in/{token}', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('session.store');
});

Route::middleware('auth')->group(function () {
    Route::delete('/session', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/today', [TodayController::class, 'show'])->name('today');
    Route::get('/calendar', [CalendarController::class, 'show'])->name('calendar');
    Route::get('/insights', [InsightsController::class, 'show'])->name('insights');
    Route::get('/insights/report', [ReportController::class, 'show'])->name('report');

    Route::put('/days/{date}', [DayLogController::class, 'update'])->where('date', '\d{4}-\d{2}-\d{2}')->name('days.update');
    Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
    Route::post('/periods/end', [PeriodEndController::class, 'store'])->name('periods.end');
    Route::post('/periods/past', [PastPeriodController::class, 'store'])->name('periods.past');
    Route::put('/periods/{period}/log', [PeriodLogController::class, 'update'])->name('periods.log');
    Route::post('/suggestions/dismissals', [SuggestionDismissalController::class, 'store'])->name('suggestions.dismiss');
    Route::patch('/periods/{period}', [PeriodController::class, 'update'])->name('periods.update');
    Route::delete('/periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');
    Route::post('/undo', [UndoController::class, 'store'])->name('undo');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/export', [ExportController::class, 'show'])->name('export');
    Route::post('/settings/import', [ImportController::class, 'store'])->name('import');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
});
