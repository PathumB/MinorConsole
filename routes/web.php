<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\MinerPoolController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactorSettingsController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Logged in, but the 2FA challenge may still be pending.
Route::middleware('auth')->group(function () {
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('two-factor.verify');
});

// Fully authenticated (password + 2FA when enabled).
Route::middleware(['auth', 'two-factor'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('miners.index'))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/avatar', [AvatarController::class, 'show'])->name('avatar.show');
    Route::post('/profile/avatar', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('avatar.update');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    Route::post('/profile/two-factor', [TwoFactorSettingsController::class, 'enable'])->name('two-factor.enable');
    Route::post('/profile/two-factor/confirm', [TwoFactorSettingsController::class, 'confirm'])->middleware('throttle:5,1')->name('two-factor.confirm');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorSettingsController::class, 'regenerateCodes'])->name('two-factor.codes');
    Route::delete('/profile/two-factor', [TwoFactorSettingsController::class, 'disable'])->name('two-factor.disable');

    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::post('/miners', [MinerController::class, 'store'])->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'show'])->name('miners.show');

    // Order matters: 403 for non-owners first, then rate limit, then password re-confirmation.
    Route::patch('/miners/{miner}/pool', [MinerPoolController::class, 'update'])
        ->middleware(['can:update,miner', 'throttle:pool-update', 'password.confirm'])
        ->name('miners.pool.update');
});

require __DIR__.'/auth.php';
