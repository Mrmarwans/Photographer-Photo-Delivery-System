<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryAccess extends Model
{
    use HasFactory;

    protected $table = 'gallery_access';

    protected $fillable = [
        'gallery_id',
        'customer_id',
        'status',
        'granted_at',
        'revoked_at',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the gallery for this access record.
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * Get the customer for this access record.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Check if access is currently active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active' 
            && $this->granted_at !== null 
            && $this->revoked_at === null;
    }

    /**
     * Grant access to the customer.
     */
    public function grant(): void
    {
        $this->update([
            'status' => 'active',
            'granted_at' => now(),
            'revoked_at' => null,
        ]);
    }

    /**
     * Revoke access from the customer.
     */
    public function revoke(): void
    {
        $this->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);
    }
}
