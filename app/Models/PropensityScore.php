<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PropensityScore extends Model
{
    use HasFactory;

    protected $table = 'propensity_scores';

    protected $fillable = [
        'user_id',
        'brand_id',
        'overall_score',
        'recency_score',
        'frequency_score',
        'engagement_score',
        'explanation',
        'signal_breakdown',
        'calculated_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'calculated_at' => 'datetime',
            'expires_at' => 'datetime',
            'signal_breakdown' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now())->orWhereNull('expires_at');
    }

    public function scopeHighPropensity($query)
    {
        return $query->where('overall_score', '>=', 70);
    }

    public function scopeMediumPropensity($query)
    {
        return $query->whereBetween('overall_score', [40, 69]);
    }

   
    public function scopeLowPropensity($query)
    {
        return $query->where('overall_score', '<', 40);
    }
}
