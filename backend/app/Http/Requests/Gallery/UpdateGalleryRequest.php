<?php

namespace App\Http\Requests\Gallery;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update Gallery Request
 * 
 * Tamil: Gallery update பண்ண validation rules
 * 
 * Validates:
 * - All fields are optional (partial updates allowed)
 * - Title and status format validation
 * - Expiry date must be future date
 * - Cannot change project_id (gallery linked to project permanently)
 */
class UpdateGalleryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by policy
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Note: project_id cannot be changed after creation
            'project_id' => [
                'prohibited', // Not allowed in update
            ],
            
            // Gallery details (all optional for partial updates)
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:200',
            ],
            
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            
            // Status can be updated
            'status' => [
                'sometimes',
                'string',
                Rule::in(['draft', 'published']),
            ],
            
            // Download permission can be toggled
            'allow_downloads' => [
                'sometimes',
                'boolean',
            ],
            
            // Expiry date can be set or updated
            'expires_at' => [
                'nullable',
                'date',
                'after:now', // Must be in the future
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'project_id.prohibited' => 'Cannot change the project of an existing gallery',
            'title.required' => 'Gallery title is required',
            'title.max' => 'Gallery title cannot exceed 200 characters',
            'description.max' => 'Description cannot exceed 5000 characters',
            'status.in' => 'Status must be either draft or published',
            'expires_at.after' => 'Expiry date must be in the future',
        ];
    }
}
