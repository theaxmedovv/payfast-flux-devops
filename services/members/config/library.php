<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sozlamalar
    |--------------------------------------------------------------------------
    | Qiymatlar env'dan keladi; kodda faqat shu fayl orqali o'qiladi.
    */

    'timezone' => env('LIBRARY_TIMEZONE', 'Asia/Tashkent'),

    /*
    |--------------------------------------------------------------------------
    | API sozlamalari
    |--------------------------------------------------------------------------
    */

    'api_token' => env('API_TOKEN'),

    'rate_limit' => (int) env('API_RATE_LIMIT', 60),

    'version' => env('APP_VERSION', '1.0.0'),

];
