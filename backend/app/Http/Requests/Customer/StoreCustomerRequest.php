<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\BaseRequest;

/**
 * Customers sign in with an email code (OTP), so no password is collected.
 * Email uniqueness is handled in the controller, because an existing
 * customer account may be linked to more than one photographer.
 */
class StoreCustomerRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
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
            'phone.max' => 'Phone number must not exceed 30 characters',
        ];
    }
}
