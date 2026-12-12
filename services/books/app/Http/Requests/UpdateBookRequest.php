<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH: faqat yuborilgan maydonlar tekshiriladi. BR-9 (total_copies >= qo'ldagi nusxalar)
 * tranzaksiya ichida BookService::update da tekshiriladi.
 */
class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('isbn'))) {
            $this->merge(['isbn' => preg_replace('/[\s-]+/', '', $this->input('isbn'))]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'isbn' => [
                'sometimes', 'required', 'string', 'regex:/^(\d{10}|\d{13})$/',
                Rule::unique('books', 'isbn')->ignore($this->route('book')),
            ],
            'title' => ['sometimes', 'required', 'string', 'min:1', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'min:1', 'max:255'],
            'published_year' => ['sometimes', 'nullable', 'integer', 'min:1450', 'max:'.now()->year],
            'total_copies' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000'],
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
