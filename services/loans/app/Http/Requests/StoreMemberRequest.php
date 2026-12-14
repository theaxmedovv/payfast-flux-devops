<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * BR-4: a'zo ma'lumotlarini tekshirish.
 */
class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            // Unikalik katta-kichik harfga befarq bo'lishi uchun kichik harfga keltiriladi.
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('members', 'email')],
            'phone' => ['nullable', 'string', 'regex:/^\+998\d{9}$/'],
            'status' => ['sometimes', 'string', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_BLOCKED])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Telefon +998XXXXXXXXX formatida bo\'lishi kerak',
            'status.in' => 'Holat faqat active yoki blocked bo\'lishi mumkin',
        ];
    }
}
