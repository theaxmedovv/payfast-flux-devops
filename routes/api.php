<?php

use App\Http\Controllers\Api\V1\FallbackController;
use Illuminate\Support\Facades\Route;

/*
| /api/v1 ostidagi hamma marshrut Bearer token talab qiladi (NFR-9)
| va daqiqasiga cheklangan (throttle: AppServiceProvider'dagi "api" limiti).
*/

Route::middleware(['auth.token', 'throttle:api'])->group(function () {

    // Boshqa marshrutlar shu yerga qo'shiladi.

    // Tokensiz so'rov mavjud bo'lmagan manzilda ham 401 oladi; tokenli bo'lsa 404.
    Route::any('{any}', FallbackController::class)->where('any', '.*');
});
