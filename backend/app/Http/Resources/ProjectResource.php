<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'photographer_id' => $this->photographer_id,
            'customer_id' => $this->customer_id,
            'customer' => [
                'id' => $this->customer->id,
                'user' => [
                    'id' => $this->customer->user->id,
                    'name' => $this->customer->user->name,
                    'email' => $this->customer->user->email,
                ],
                'phone' => $this->customer->phone,
            ],
            'name' => $this->name,
            'description' => $this->description,
            'shoot_date' => $this->shoot_date?->toDateString(),
            'status' => $this->status,
            'gallery' => $this->whenLoaded('gallery', function () {
                return [
                    'id' => $this->gallery->id,
                    'title' => $this->gallery->title,
                    'status' => $this->gallery->status,
                    'photos_count' => $this->gallery->photos_count ?? 0,
                ];
            }),
            'has_gallery' => $this->gallery !== null,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
