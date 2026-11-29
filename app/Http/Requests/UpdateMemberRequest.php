<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH: tahrirlash va bloklash (status = blocked) yoki blokdan chiqarish (status = active).
 */
class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'email' => [
                'sometimes', 'required', 'string', 'email', 'max:255',
                Rule::unique('members', 'email')->ignore($this->route('member')),
            ],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+998\d{9}$/'],
            'status' => ['sometimes', 'required', 'string', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_BLOCKED])],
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
