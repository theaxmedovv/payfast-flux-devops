<?php

use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\FallbackController;
use App\Http\Controllers\Api\V1\InternalStockController;
use Illuminate\Support\Facades\Route;

/*
| books servisi. /api/v1/books ostidagi marshrutlar Bearer token talab qiladi va
| daqiqasiga cheklangan. /api/v1/internal faqat loans servisi uchun (ichki gateway porti):
| token bor, lekin tezlik cheklovi yo'q, aks holda har berish so'rovi limitga tegardi.
*/

Route::pattern('book', '[0-9]{1,18}');

Route::middleware('auth.token')->prefix('internal/books')->group(function () {
    Route::get('{book}', [InternalStockController::class, 'show']);
    Route::post('{book}/reserve', [InternalStockController::class, 'reserve']);
    Route::post('{book}/release', [InternalStockController::class, 'release']);
});

Route::middleware(['auth.token', 'throttle:api'])->group(function () {
    Route::get('books', [BookController::class, 'index']);
    Route::post('books', [BookController::class, 'store']);
    Route::get('books/{book}', [BookController::class, 'show']);
    Route::patch('books/{book}', [BookController::class, 'update']);
    Route::delete('books/{book}', [BookController::class, 'destroy']);

    // Tokensiz so'rov mavjud bo'lmagan manzilda ham 401 oladi; tokenli bo'lsa 404.
    Route::any('{any}', FallbackController::class)->where('any', '.*');
});
