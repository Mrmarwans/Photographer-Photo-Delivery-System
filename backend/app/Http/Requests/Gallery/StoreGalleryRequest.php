<?php

namespace App\Http\Requests\Gallery;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Store Gallery Request
 * 
 * Tamil: Gallery create பண்ண validation rules
 * 
 * Validates:
 * - Project belongs to authenticated photographer
 * - Project doesn't already have a gallery (1:1 relationship)
 * - Title and status are valid
 * - Expiry date is in the future
 */
class StoreGalleryRequest extends FormRequest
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
        $photographerId = auth()->id();
        
        return [
            // Project validation
            'project_id' => [
                'required',
                'integer',
                'exists:projects,id',
                // Verify project belongs to photographer
                Rule::exists('projects', 'id')->where(function ($query) use ($photographerId) {
                    $query->where('photographer_id', $photographerId);
                }),
                // Verify project doesn't already have a gallery
                Rule::unique('galleries', 'project_id'),
            ],
            
            // Gallery details
            'title' => [
                'required',
                'string',
                'max:200',
            ],
            
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            
            // Status (draft by default, but can create as published)
            'status' => [
                'sometimes',
                'string',
                Rule::in(['draft', 'published']),
            ],
            
            // Download permission
            'allow_downloads' => [
                'sometimes',
                'boolean',
            ],
            
            // Optional expiry date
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
            'project_id.required' => 'Project is required',
            'project_id.exists' => 'The selected project does not exist or does not belong to you',
            'project_id.unique' => 'This project already has a gallery. Each project can have only one gallery.',
            'title.required' => 'Gallery title is required',
            'title.max' => 'Gallery title cannot exceed 200 characters',
            'description.max' => 'Description cannot exceed 5000 characters',
            'status.in' => 'Status must be either draft or published',
            'expires_at.after' => 'Expiry date must be in the future',
        ];
    }

    /**
     * Prepare data for validation.
     * Tamil: Validation-க்கு முன் default values set பண்ணுறோம்
     */
    protected function prepareForValidation(): void
    {
        // Set default status to draft if not provided
        if (!$this->has('status')) {
            $this->merge([
                'status' => 'draft',
            ]);
        }
        
        // Set default allow_downloads to false if not provided
        if (!$this->has('allow_downloads')) {
            $this->merge([
                'allow_downloads' => false,
            ]);
        }
    }
}
