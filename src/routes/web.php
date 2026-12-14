<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SwitchTargetController;
use App\Http\Controllers\WorkContextController;

Route::get('/locale/{locale}', LocaleController::class)
    ->name('locale.switch')
    ->whereIn('locale', array_keys(config('app.supported_locales')));

Route::get('/targets/{target}/activate', SwitchTargetController::class)
    ->middleware('auth')
    ->name('targets.activate');

Route::middleware('auth')->group(function (): void {
    Route::get('/work-context/profile/{profile?}', [WorkContextController::class, 'profile'])
        ->name('work-context.profile');
    Route::get('/work-context/target/{target?}', [WorkContextController::class, 'target'])
        ->name('work-context.target');
});
