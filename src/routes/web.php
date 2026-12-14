<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SwitchTargetController;

Route::get('/locale/{locale}', LocaleController::class)
    ->name('locale.switch')
    ->whereIn('locale', array_keys(config('app.supported_locales')));

Route::get('/targets/{target}/activate', SwitchTargetController::class)
    ->middleware('auth')
    ->name('targets.activate');
