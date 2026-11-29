<?php

use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\FallbackController;
use App\Http\Controllers\Api\V1\FineController;
use App\Http\Controllers\Api\V1\LoanController;
use App\Http\Controllers\Api\V1\MemberController;
use Illuminate\Support\Facades\Route;

/*
| /api/v1 ostidagi hamma marshrut Bearer token talab qiladi (NFR-9)
| va daqiqasiga cheklangan (throttle: AppServiceProvider'dagi "api" limiti).
*/

// URL'dagi ID faqat butun son (bigint chegarasida); aks holda 404.
Route::pattern('book', '[0-9]{1,18}');
Route::pattern('member', '[0-9]{1,18}');
Route::pattern('loan', '[0-9]{1,18}');
Route::pattern('fine', '[0-9]{1,18}');

Route::middleware(['auth.token', 'throttle:api'])->group(function () {

    Route::get('books', [BookController::class, 'index']);
    Route::post('books', [BookController::class, 'store']);
    Route::get('books/{book}', [BookController::class, 'show']);
    Route::patch('books/{book}', [BookController::class, 'update']);
    Route::delete('books/{book}', [BookController::class, 'destroy']);

    Route::get('members', [MemberController::class, 'index']);
    Route::post('members', [MemberController::class, 'store']);
    Route::get('members/{member}', [MemberController::class, 'show']);
    Route::patch('members/{member}', [MemberController::class, 'update']);
    Route::delete('members/{member}', [MemberController::class, 'destroy']);

    Route::get('members/{member}/loans', [LoanController::class, 'forMember']);
    Route::get('members/{member}/fines', [FineController::class, 'forMember']);

    Route::get('loans', [LoanController::class, 'index']);
    Route::post('loans', [LoanController::class, 'store']);
    Route::post('loans/{loan}/return', [LoanController::class, 'return']);

    Route::post('fines/{fine}/pay', [FineController::class, 'pay']);

    // Tokensiz so'rov mavjud bo'lmagan manzilda ham 401 oladi; tokenli bo'lsa 404.
    Route::any('{any}', FallbackController::class)->where('any', '.*');
});
