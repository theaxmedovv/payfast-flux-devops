<?php

namespace App\Http\Requests;

use App\Services\BooksClient;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-4: so'rov tanasidagi mavjud bo'lmagan ID validatsiya xatosi, ya'ni 422 (D-10).
 */
class IssueLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'min:1', 'max:9223372036854775807',
                // books servisida mavjudligini tekshiradi; javob bermasa, 503 (D-41).
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_int($value) && $value >= 1 && ! app(BooksClient::class)->exists($value)) {
                        $fail('validation.exists')->translate();
                    }
                },
            ],
            // A'zo mavjudligi members servisidan LoanService ichida tekshiriladi (D-44).
            'member_id' => ['required', 'integer', 'min:1', 'max:9223372036854775807'],
        ];
    }
}
