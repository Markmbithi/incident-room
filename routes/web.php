<?php

use App\Http\Controllers\DecisionController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\InvestigationController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/incidents');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/incidents/{incident}/investigations', [InvestigationController::class, 'store'])->middleware('throttle:10,1')->name('investigations.store');
    Route::get('/investigations/{investigation}', [InvestigationController::class, 'show'])->name('investigations.show');

    Route::middleware('can:decide-fixes')->group(function () {
        Route::post('/investigations/{investigation}/approve', [DecisionController::class, 'approve'])->name('investigations.approve');
        Route::post('/investigations/{investigation}/reject', [DecisionController::class, 'reject'])->name('investigations.reject');
    });
});
