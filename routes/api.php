<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

// Data publik read-only untuk website sekolah (tanpa data pendaftar).
Route::get('/status', StatusController::class)->middleware('throttle:60,1')->name('api.status');
