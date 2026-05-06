<?php

use App\Http\Controllers\Api\CryptoController;
use App\Http\Controllers\Api\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/crypto-prices', [CryptoController::class, 'index']);

Route::post('/track', TrackController::class)->name('track');
