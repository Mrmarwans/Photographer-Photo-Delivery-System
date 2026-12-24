<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get all customers belonging to this photographer.
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'photographer_id');
    }

    /**
     * Get the customer profile if this user is a customer.
     */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id');
    }

    /**
     * Get all projects belonging to this photographer.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'photographer_id');
    }

    /**
     * Get the Google Drive connection for this photographer.
     */
    public function googleDriveConnection(): HasOne
    {
        return $this->hasOne(GoogleDriveConnection::class);
    }

    /**
     * Check if the photographer has an active Google Drive connection.
     */
    public function hasActiveDriveConnection(): bool
    {
        return $this->googleDriveConnection()->where('status', 'active')->exists();
    }

    /**
     * Check if user is a photographer.
     */
    public function isPhotographer(): bool
    {
        return $this->role === 'photographer';
    }

    /**
     * Check if user is a customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }
}
