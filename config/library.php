<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Biznes sozlamalari (BR-2, BR-3)
    |--------------------------------------------------------------------------
    | Qiymatlar env'dan keladi; kodda faqat shu fayl orqali o'qiladi,
    | shuning uchun `config:cache` bilan ham to'g'ri ishlaydi.
    */

    'loan_days' => (int) env('LOAN_DAYS', 14),

    'max_active_loans' => (int) env('MAX_ACTIVE_LOANS', 3),

    'fine_per_day' => (int) env('FINE_PER_DAY', 1000),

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
