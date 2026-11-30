<?php

use App\Http\Controllers\CampaignLandingController;
use Illuminate\Support\Facades\Route;

// Se incluye desde routes/web.php (lo agrega setup.sh).
Route::prefix('c/{campaign}')->name('campaign.')->controller(CampaignLandingController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('/bases', 'terms')->name('terms');
    Route::post('/registro', 'register')->name('register');
    Route::post('/participar', 'participate')->name('participate');
    Route::get('/resultado/{entry}', 'result')->name('result');
});
