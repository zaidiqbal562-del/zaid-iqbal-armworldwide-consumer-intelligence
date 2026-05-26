<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserEvent extends Model
{
    use HasFactory;

    protected $table = 'user_events';

    protected $fillable = [
        'user_id',
        'brand_id',
        'event_type',
        'event_category',
        'value',
        'product_id',
        'product_name',
        'metadata',
        'event_timestamp',
    ];

    protected function casts(): array
    {
        return [
            'event_timestamp' => 'datetime',
            'value' => 'float',
            'metadata' => 'array',
        ];
    }

    /**
     * Relationship: User who triggered the event
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: Brand associated with the event
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

 
    public function scopePurchases($query)
    {
        return $query->where('event_type', 'purchase');
    }

   
    public function scopeEngagements($query)
    {
        return $query->where('event_category', 'engagement');
    }

   
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('event_timestamp', '>=', now()->subDays($days));
    }

    
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

   
    public function scopeForBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }
}
