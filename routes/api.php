<?php

use App\Http\Controllers\Api\CryptoController;
use Illuminate\Support\Facades\Route;

Route::get('/crypto-prices', [CryptoController::class, 'index']);
