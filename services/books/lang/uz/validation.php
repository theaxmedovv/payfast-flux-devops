<?php

return [

    'between' => [
        'numeric' => ":attribute :min dan :max gacha bo'lishi kerak",
        'string' => ':attribute :min dan :max tagacha belgidan iborat bo\'lishi kerak',
    ],
    'email' => "Email manzil noto'g'ri formatda",
    'in' => ":attribute qiymati noto'g'ri",
    'integer' => ':attribute butun son bo\'lishi kerak',
    'max' => [
        'numeric' => ':attribute :max dan oshmasligi kerak',
        'string' => ':attribute :max tadan ortiq belgidan iborat bo\'lmasligi kerak',
    ],
    'min' => [
        'numeric' => ':attribute kamida :min bo\'lishi kerak',
        'string' => ':attribute kamida :min ta belgidan iborat bo\'lishi kerak',
    ],
    'exists' => ':attribute bazada topilmadi',
    'regex' => ":attribute formati noto'g'ri",
    'required' => ':attribute majburiy',
    'string' => ':attribute matn bo\'lishi kerak',
    'unique' => ':attribute allaqachon mavjud',

    'attributes' => [
        'isbn' => 'ISBN',
        'title' => 'Nom',
        'author' => 'Muallif',
        'published_year' => 'Nashr yili',
        'total_copies' => 'Nusxalar soni',
        'full_name' => 'To\'liq ism',
        'email' => 'Email',
        'phone' => 'Telefon',
        'status' => 'Holat',
        'book_id' => 'Kitob',
        'member_id' => "A'zo",
        'q' => 'Qidiruv',
        'page' => 'Sahifa',
        'per_page' => 'Sahifadagi yozuvlar soni',
    ],

];
