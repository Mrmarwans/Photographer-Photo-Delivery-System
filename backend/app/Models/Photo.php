<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = [
        'gallery_id',
        'provider',
        'original_name',
        'provider_file_id',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'preview_path',
        'thumbnail_path',
        'processing_status',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the gallery that owns this photo.
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * Check if photo is fully processed and ready.
     */
    public function isReady(): bool
    {
        return $this->processing_status === 'completed';
    }

    /**
     * Check if photo processing failed.
     */
    public function hasFailed(): bool
    {
        return $this->processing_status === 'failed';
    }

    /**
     * Check if photo is still being processed.
     */
    public function isProcessing(): bool
    {
        return in_array($this->processing_status, ['pending', 'uploading', 'processing']);
    }
}
