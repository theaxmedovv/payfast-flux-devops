<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * BR-4: kitob ma'lumotlarini tekshirish (spec/02-talablar.md).
 */
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('isbn'))) {
            // Chiziqchalar va bo'shliqlar olib tashlanadi: 978-0-13-235088-4 -> 9780132350884
            $this->merge(['isbn' => preg_replace('/[\s-]+/', '', $this->input('isbn'))]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'isbn' => ['required', 'string', 'regex:/^(\d{10}|\d{13})$/', Rule::unique('books', 'isbn')],
            'title' => ['required', 'string', 'min:1', 'max:255'],
            'author' => ['required', 'string', 'min:1', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1450', 'max:'.now()->year],
            'total_copies' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'isbn.regex' => 'ISBN 10 yoki 13 ta raqamdan iborat bo\'lishi kerak',
        ];
    }
}
