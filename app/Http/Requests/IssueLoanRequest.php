<?php

namespace App\Http\Requests;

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
            'book_id' => ['required', 'integer', 'min:1', 'max:9223372036854775807', 'exists:books,id'],
            'member_id' => ['required', 'integer', 'min:1', 'max:9223372036854775807', 'exists:members,id'],
        ];
    }
}
