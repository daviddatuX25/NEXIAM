<?php

use App\Http\Controllers\Walkthrough\WalkthroughProgressController;
use App\Http\Controllers\Walkthrough\WalkthroughVoiceController;
use Illuminate\Support\Facades\Route;

Route::post('/walkthrough/progress', [WalkthroughProgressController::class, 'store'])
    ->middleware('auth')
    ->name('walkthrough.progress.store');

Route::get('/walkthrough/voice', [WalkthroughVoiceController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('walkthrough.voice.show');
