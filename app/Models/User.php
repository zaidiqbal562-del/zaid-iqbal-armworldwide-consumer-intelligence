<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'country',
        'city',
        'state',
        'postal_code',
        'acquisition_source',
        'lifecycle_stage',
        'lifetime_value',
        'last_active_at',
        'last_purchase_at',
        'preferences',
        'is_active',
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
            'last_active_at' => 'datetime',
            'last_purchase_at' => 'datetime',
            'preferences' => 'array',
            'is_active' => 'boolean',
            'lifetime_value' => 'float',
        ];
    }

    /**
     * Relationship: Brands that this user is registered with
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_user')
            ->withPivot('total_spend', 'total_purchases', 'total_interactions', 'first_interaction_at', 'last_interaction_at', 'registered_at')
            ->withTimestamps();
    }

    /**
     * Relationship: All events for this user
     */
    public function events(): HasMany
    {
        return $this->hasMany(UserEvent::class);
    }

    /**
     * Relationship: Segments this user belongs to
     */
    public function segments(): BelongsToMany
    {
        return $this->belongsToMany(Segment::class, 'user_segments')
            ->withPivot('score', 'reason', 'qualified_at', 'last_verified_at', 'expired_at')
            ->withTimestamps();
    }

    /**
     * Relationship: Spending propensity scores
     */
    public function propensityScores(): HasMany
    {
        return $this->hasMany(PropensityScore::class);
    }

    /**
     * Get total spend across all brands
     */
    public function getTotalSpendAttribute(): float
    {
        return $this->brands()->sum('total_spend');
    }

    /**
     * Get count of brands user is active with
     */
    public function getActiveBrandCountAttribute(): int
    {
        return $this->brands()->count();
    }

    /**
     * Get the user's active segments (not expired)
     */
    public function getActiveSegmentsAttribute()
    {
        return $this->segments()
            ->wherePivot('expired_at', null)
            ->get();
    }
}
