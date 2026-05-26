<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'brand_type',
        'target_demographic',
        'logo_url',
        'website',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'brand_user')
            ->withPivot('total_spend', 'total_purchases', 'total_interactions', 'first_interaction_at', 'last_interaction_at', 'registered_at')
            ->withTimestamps();
    }

   
    public function events(): HasMany
    {
        return $this->hasMany(UserEvent::class);
    }

  
    public function propensityScores(): HasMany
    {
        return $this->hasMany(PropensityScore::class);
    }

   
    public function getTotalRevenueAttribute(): float
    {
        return $this->users()->sum('total_spend');
    }

   
    public function getActiveUserCountAttribute(): int
    {
        return $this->users()->count();
    }
}
