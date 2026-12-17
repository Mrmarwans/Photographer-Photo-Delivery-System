<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\BaseRequest;
use App\Models\Customer;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $customer = $this->route('customer');
        $userId = $customer instanceof Customer ? $customer->user_id : null;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Customer name is required',
            'name.max' => 'Customer name must not exceed 150 characters',
            'email.required' => 'Email address is required',
            'email.email' => 'Please provide a valid email address',
            'email.unique' => 'This email address is already registered',
            'phone.max' => 'Phone number must not exceed 30 characters',
        ];
    }
}
