<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TicketController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');

    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('tickets.store');

    Route::patch('tickets/{ticket}/classification', [TicketController::class, 'correct'])
        ->name('tickets.correct');

    Route::post('tickets/{ticket}/retry', [TicketController::class, 'retry'])
        ->middleware('throttle:10,1')
        ->name('tickets.retry');
});

require __DIR__.'/settings.php';
