<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Segment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'segment_type',
        'rules',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_segments')
            ->withPivot('score', 'reason', 'qualified_at', 'last_verified_at', 'expired_at')
            ->withTimestamps();
    }

 
    public function getActiveUsersAttribute()
    {
        return $this->users()
            ->wherePivot('expired_at', null)
            ->get();
    }

    public function getActiveUserCountAttribute(): int
    {
        return $this->users()
            ->wherePivot('expired_at', null)
            ->count();
    }
}
