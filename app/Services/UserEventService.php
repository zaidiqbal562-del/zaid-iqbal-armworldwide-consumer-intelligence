<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Brand;
use App\Models\UserEvent;

class UserEventService
{
    public function recordEvent(
        User $user,
        Brand $brand,
        string $eventType,
        array $data = []
    ): UserEvent
    {
        $eventCategory = $this->getEventCategory($eventType);

        $event = UserEvent::create([
            'user_id' => $user->id,
            'brand_id' => $brand->id,
            'event_type' => $eventType,
            'event_category' => $eventCategory,
            'value' => $data['value'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'product_name' => $data['product_name'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'event_timestamp' => $data['event_timestamp'] ?? now(),
        ]);

        // Update user and brand_user stats
        $this->updateUserStats($user, $brand, $eventType, $data['value'] ?? 0);

        return $event;
    }

   
    private function updateUserStats(User $user, Brand $brand, string $eventType, float $value = 0): void
    {
        // Update user's last_active_at
        $user->update(['last_active_at' => now()]);

        // Update brand_user pivot
        $pivot = $user->brands()->find($brand->id);

        if ($pivot) {
            $updates = [
                'last_interaction_at' => now(),
                'total_interactions' => $pivot->pivot->total_interactions + 1,
            ];

            if ($eventType === 'purchase') {
                $updates['total_purchases'] = $pivot->pivot->total_purchases + 1;
                $updates['total_spend'] = $pivot->pivot->total_spend + $value;
                $user->update([
                    'last_purchase_at' => now(),
                    'lifetime_value' => $user->lifetime_value + $value,
                ]);
            }

            $user->brands()->updateExistingPivot($brand->id, $updates);
        }
    }

    
    private function getEventCategory(string $eventType): string
    {
        return match ($eventType) {
            'purchase', 'cart_abandoned' => 'transactions',
            'app_opened', 'content_viewed', 'wish_list_added', 'review_submitted', 'product_clicked', 'share_product' => 'engagement',
            default => 'other',
        };
    }

 
    public function getUserBrandEvents(User $user, Brand $brand, int $limit = 50)
    {
        return UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->latest('event_timestamp')
            ->limit($limit)
            ->get();
    }

   
    public function getUserBrandPurchases(User $user, Brand $brand)
    {
        return UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_type', 'purchase')
            ->latest('event_timestamp')
            ->get();
    }

   
    public function getUserBrandTotalSpend(User $user, Brand $brand): float
    {
        return UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_type', 'purchase')
            ->sum('value') ?? 0;
    }
}
