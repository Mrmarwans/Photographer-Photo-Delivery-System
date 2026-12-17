<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\BaseRequest;

class StoreProjectRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                'exists:customers,id',
            ],
            'name' => [
                'required',
                'string',
                'max:200',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'shoot_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'status' => [
                'required',
                'string',
                'in:planning,in_progress,completed,cancelled',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer is required',
            'customer_id.exists' => 'Selected customer does not exist',
            'name.required' => 'Project name is required',
            'name.max' => 'Project name must not exceed 200 characters',
            'shoot_date.date' => 'Shoot date must be a valid date',
            'shoot_date.after_or_equal' => 'Shoot date must be today or in the future',
            'status.required' => 'Project status is required',
            'status.in' => 'Invalid project status. Must be: planning, in_progress, completed, or cancelled',
        ];
    }
}
