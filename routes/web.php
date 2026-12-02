<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web\CandidateController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VoterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('app.dashboard');
});

Route::group(['prefix' => 'app', 'as' => 'app.', 'middleware' => 'auth'], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/presence', [DashboardController::class, 'presence'])->name('dashboard.presence');
    Route::get('/dashboard/system-logs', [DashboardController::class, 'systemLogs'])->name('dashboard.system-logs');
    Route::get('/dashboard/admin-logs/{user}', [DashboardController::class, 'adminLogs'])
        ->whereNumber('user')
        ->name('dashboard.admin-logs');

    Route::delete('candidate/bulk-destroy', [CandidateController::class, 'bulkDestroy'])->name('candidate.bulk-destroy');
    Route::resource('candidate', CandidateController::class)->whereNumber('candidate');

    Route::delete('voter/bulk-destroy', [VoterController::class, 'bulkDestroy'])->name('voter.bulk-destroy');
    Route::resource('voter', VoterController::class)->whereNumber('voter');

    Route::resource('role', RoleController::class)->whereNumber('role');

    Route::delete('user/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('user.bulk-destroy');
    Route::resource('user', UserController::class)->whereNumber('user');
});

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'id'], true)) {
        session(['locale' => $locale]);
        cookie()->queue(cookie(
            'app_locale',
            $locale,
            60 * 24 * 365,
            '/',
            null,
            config('session.secure'),
            true,
            false,
            config('session.same_site', 'strict')
        ));
    }

    return back();
})->whereIn('locale', ['en', 'id'])->name('locale.switch');

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
