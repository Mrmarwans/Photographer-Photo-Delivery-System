<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Gallery Resource
 * 
 * Tamil: Gallery data-ஐ API response format-ல் transform செய்யுறோம்
 * 
 * Transforms gallery data for API responses with:
 * - Project details
 * - Drive folder information
 * - Photo count
 * - Accessibility status
 */
class GalleryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            
            // Project details (if loaded)
            'project' => $this->whenLoaded('project', function () {
                return [
                    'id' => $this->project->id,
                    'name' => $this->project->name,
                    'status' => $this->project->status,
                    'customer' => [
                        'id' => $this->project->customer->id,
                        'name' => $this->project->customer->user->name,
                    ],
                ];
            }),
            
            // Gallery details
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'allow_downloads' => $this->allow_downloads,
            
            // Publication info
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            
            // Drive folder info (if loaded)
            'drive_folder' => $this->whenLoaded('driveFolder', function () {
                return $this->driveFolder ? [
                    'drive_folder_id' => $this->driveFolder->drive_folder_id,
                    'folder_name' => $this->driveFolder->folder_name,
                    'created_at' => $this->driveFolder->created_at->toIso8601String(),
                ] : null;
            }),
            
            // Photo count (if loaded)
            'photos_count' => $this->whenLoaded('photos', function () {
                return $this->photos->count();
            }),
            
            // Accessibility status
            'is_accessible' => $this->isAccessible(),
            'is_expired' => $this->expires_at && $this->expires_at->isPast(),
            
            // Timestamps
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
