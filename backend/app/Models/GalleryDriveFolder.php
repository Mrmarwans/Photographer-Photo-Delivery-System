<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryDriveFolder extends Model
{
    use HasFactory;

    protected $fillable = [
        'gallery_id',
        'drive_folder_id',
        'drive_folder_name',
        'drive_connection_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the gallery that this folder belongs to.
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * Get the Google Drive connection used for this folder.
     */
    public function driveConnection(): BelongsTo
    {
        return $this->belongsTo(GoogleDriveConnection::class, 'drive_connection_id');
    }
}
