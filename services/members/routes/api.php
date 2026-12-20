<?php

use App\Http\Controllers\Api\V1\FallbackController;
use App\Http\Controllers\Api\V1\InternalMemberController;
use App\Http\Controllers\Api\V1\MemberController;
use Illuminate\Support\Facades\Route;

/*
| members servisi: a'zolar. /api/v1/members ommaviy marshrutlari Bearer token talab qiladi va daqiqasiga cheklangan.
| /api/v1/internal/members faqat loans servisi uchun (ichki gateway porti): token bor, tezlik cheklovi yo'q (D-44).
*/

Route::pattern('member', '[0-9]{1,18}');

Route::middleware('auth.token')->prefix('internal/members')->group(function () {
    Route::get('{member}', [InternalMemberController::class, 'show']);
});

Route::middleware(['auth.token', 'throttle:api'])->group(function () {
    Route::get('members', [MemberController::class, 'index']);
    Route::post('members', [MemberController::class, 'store']);
    Route::get('members/{member}', [MemberController::class, 'show']);
    Route::patch('members/{member}', [MemberController::class, 'update']);
    Route::delete('members/{member}', [MemberController::class, 'destroy']);

    // Tokensiz so'rov mavjud bo'lmagan manzilda ham 401 oladi; tokenli bo'lsa 404.
    Route::any('{any}', FallbackController::class)->where('any', '.*');
});
