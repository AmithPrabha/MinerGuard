<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\MinerPoolController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::view('/miners/create', 'miners.create')->name('miners.create');
    Route::post('/miners', [MinerController::class, 'store'])->middleware('throttle:miner-create')->name('miners.store');
    Route::get('/miners/{minerId}', [MinerController::class, 'show'])->whereNumber('minerId')->name('miners.show');
    Route::patch('/miners/{minerId}/pool', MinerPoolController::class)->whereNumber('minerId')->middleware('throttle:pool-update')->name('miners.pool');
    Route::get('/audit-logs', fn (Request $request) => view('audit', ['entries' => $request->user()->audits()->with('miner')->latest('id')->paginate(20)]))->name('audit');
    Route::view('/profile', 'profile')->name('profile');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])->middleware('throttle:avatar-upload')->name('avatar.store');
    Route::get('/profile/avatar', [AvatarController::class, 'show'])->name('avatar.show');
});
require __DIR__.'/settings.php';
