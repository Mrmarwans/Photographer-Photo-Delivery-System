<?php

namespace App\Http\Requests\Photo;

use Illuminate\Foundation\Http\FormRequest;

class UploadPhotoRequest extends FormRequest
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
            'photos' => [
                'required',
                'array',
                'min:1',
                'max:300', // Maximum 300 photos per batch for high-performance upload
            ],
            'photos.*' => [
                'required',
                'file',
                'mimes:jpeg,jpg,png,gif,webp',
                'max:102400', // 100MB max per file
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Please select at least one photo to upload.',
            'photos.array' => 'Invalid photo data format.',
            'photos.min' => 'Please select at least one photo.',
            'photos.max' => 'You can upload a maximum of 300 photos at once.',
            'photos.*.required' => 'Each photo file is required.',
            'photos.*.file' => 'Each item must be a valid file.',
            'photos.*.mimes' => 'Photos must be in JPEG, PNG, GIF, or WebP format.',
            'photos.*.max' => 'Each photo must not exceed 100MB in size.',
        ];
    }
}
