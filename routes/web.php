<?php

use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StatusController::class, 'index'])->name('status');
Route::get('/history', [StatusController::class, 'history'])->name('history');
Route::get('/incidents/{incident}', [StatusController::class, 'show'])->name('incidents.show');

Route::post('/subscribe', [SubscriptionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('subscribe.store');
Route::get('/subscribe/confirm/{subscriber}', [SubscriptionController::class, 'confirm'])
    ->middleware('signed')
    ->name('subscribe.confirm');
Route::get('/unsubscribe/{subscriber}', [SubscriptionController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('unsubscribe');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [SessionController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [SessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('admin.login.store');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('admin.logout');
    Route::get('/', [IncidentController::class, 'index'])->name('admin.incidents.index');
    Route::get('/incidents/create', [IncidentController::class, 'create'])->name('admin.incidents.create');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('admin.incidents.store');
    Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->name('admin.incidents.show');
    Route::post('/incidents/{incident}/updates', [IncidentController::class, 'update'])->name('admin.incidents.update');
    Route::post('/incidents/{incident}/resolve', [IncidentController::class, 'resolve'])->name('admin.incidents.resolve');
    Route::get('/subscribers', [SubscriberController::class, 'index'])->name('admin.subscribers.index');
});
