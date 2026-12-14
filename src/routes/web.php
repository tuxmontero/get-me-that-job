<?php

use App\Http\Controllers\LocaleController;

Route::get('/locale/{locale}', LocaleController::class)
    ->name('locale.switch')
    ->whereIn('locale', array_keys(config('app.supported_locales')));
