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

    Route::delete('candidate/bulk-destroy', [CandidateController::class, 'bulkDestroy'])->name('candidate.bulk-destroy');
    Route::resource('candidate', CandidateController::class);

    Route::delete('voter/bulk-destroy', [VoterController::class, 'bulkDestroy'])->name('voter.bulk-destroy');
    Route::resource('voter', VoterController::class);

    Route::resource('role', RoleController::class);

    Route::delete('user/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('user.bulk-destroy');
    Route::resource('user', UserController::class);
});

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
