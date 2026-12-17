<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Gallery extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'status',
        'allow_downloads',
        'published_at',
        'expires_at',
    ];

    protected $casts = [
        'allow_downloads' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the project that owns this gallery.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get all photos in this gallery.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * Get all customers who have access to this gallery.
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'gallery_access')
            ->withPivot('status', 'granted_at', 'revoked_at')
            ->withTimestamps();
    }

    /**
     * Get all gallery access records for this gallery.
     */
    public function galleryAccess(): HasMany
    {
        return $this->hasMany(GalleryAccess::class);
    }

    /**
     * Get the Google Drive folder for this gallery.
     */
    public function driveFolder(): HasOne
    {
        return $this->hasOne(GalleryDriveFolder::class);
    }

    /**
     * Get all invitations sent for this gallery.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(GalleryInvitation::class);
    }

    /**
     * Get all activity logs for this gallery.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(GalleryActivityLog::class);
    }

    /**
     * Check if the gallery is published and not expired.
     */
    public function isAccessible(): bool
    {
        return $this->status === 'published' 
            && $this->published_at !== null 
            && $this->published_at->isPast()
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * Check if downloads are allowed for this gallery.
     */
    public function allowsDownloads(): bool
    {
        return $this->allow_downloads && $this->isAccessible();
    }
}
