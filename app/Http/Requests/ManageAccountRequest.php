<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageAccountRequest extends FormRequest
{
    public const ROLES = ['BRANCH_USER', 'HR_ADMIN', 'SUPER_ADMIN'];

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('account');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account?->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'branch_id' => [
                'required_if:role,BRANCH_USER', 'prohibited_unless:role,BRANCH_USER', 'nullable', 'integer',
                Rule::exists('branches', 'id'),
                Rule::unique('users')->ignore($account?->id),
            ],
            'active' => ['required', 'boolean'],
        ];
    }
}
