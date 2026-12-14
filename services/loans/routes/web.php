<?php

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\ConsoleController;
use Illuminate\Support\Facades\Route;

/*
| Tokensiz ochiq marshrutlar. Sessiya va cookie ishlatilmaydi (stateless).
*/

Route::get('/', ConsoleController::class);
Route::get('/health', [HealthController::class, 'index']);
Route::get('/health/live', [HealthController::class, 'live']);
