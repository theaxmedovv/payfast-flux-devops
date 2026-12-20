<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
| Tokensiz ochiq marshrutlar. Sessiya va cookie ishlatilmaydi (stateless).
*/

Route::get('/health', [HealthController::class, 'index']);
Route::get('/health/live', [HealthController::class, 'live']);
