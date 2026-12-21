<?php

namespace App\Http\Requests\Photo;

use Illuminate\Foundation\Http\FormRequest;

class ReorderPhotosRequest extends FormRequest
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
            ],
            'photos.*.id' => [
                'required',
                'exists:photos,id',
            ],
            'photos.*.order' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Photos array is required.',
            'photos.array' => 'Photos must be an array.',
            'photos.min' => 'At least one photo is required.',
            'photos.*.id.required' => 'Photo ID is required.',
            'photos.*.id.exists' => 'Photo does not exist.',
            'photos.*.order.required' => 'Order is required.',
            'photos.*.order.integer' => 'Order must be an integer.',
            'photos.*.order.min' => 'Order must be at least 0.',
        ];
    }
}
