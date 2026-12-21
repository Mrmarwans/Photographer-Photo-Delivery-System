<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhotoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gallery_id' => $this->gallery_id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'size_formatted' => $this->formatFileSize($this->size_bytes),
            'width' => $this->width,
            'height' => $this->height,
            'dimensions' => $this->width && $this->height 
                ? "{$this->width}x{$this->height}" 
                : null,
            'provider' => $this->provider,
            'provider_file_id' => $this->provider_file_id,
            'preview_link' => $this->preview_path,
            'thumbnail_link' => $this->thumbnail_path,
            'processing_status' => $this->processing_status,
            'is_ready' => $this->isReady(),
            'is_processing' => $this->isProcessing(),
            'has_failed' => $this->hasFailed(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Format file size in human-readable format.
     * Tamil: File size-ஐ readable format-ல் convert பண்ணு
     */
    private function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
