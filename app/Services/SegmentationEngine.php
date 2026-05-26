<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Segment;
use App\Models\UserSegment;
use Illuminate\Support\Collection;

class SegmentationEngine
{
  
    public function evaluateUserSegments(User $user): Collection
    {
        $segments = Segment::where('is_active', true)->get();
        $qualifiedSegments = collect();

        foreach ($segments as $segment) {
            if ($this->isUserQualifiedForSegment($user, $segment)) {
                $qualifiedSegments->push($segment);
            }
        }

        return $qualifiedSegments;
    }

    
    public function isUserQualifiedForSegment(User $user, Segment $segment): bool
    {
        $rules = $segment->rules;

        return match ($segment->slug) {
            'high-value-user' => $this->checkHighValueUser($user, $rules),
            'cross-brand-user' => $this->checkCrossBrandUser($user, $rules),
            'dormant-user' => $this->checkDormantUser($user, $rules),
            'lifecycle-transition-candidate' => $this->checkLifecycleTransitionCandidate($user, $rules),
            'recent-active-user' => $this->checkRecentActiveUser($user, $rules),
            'high-engagement-user' => $this->checkHighEngagementUser($user, $rules),
            'frequent-purchaser' => $this->checkFrequentPurchaser($user, $rules),
            default => false,
        };
    }

    
    public function assignSegmentsToUser(User $user, Collection $segments): void
    {
  
        $user->segments()
            ->wherePivot('expired_at', '<=', now())
            ->detach();

        foreach ($segments as $segment) {
     
            $existing = $user->segments()
                ->where('segment_id', $segment->id)
                ->wherePivot('expired_at', null)
                ->first();

            if (!$existing) {
                $user->segments()->attach($segment->id, [
                    'score' => $this->calculateSegmentScore($user, $segment),
                    'reason' => $this->generateSegmentReason($user, $segment),
                    'qualified_at' => now(),
                    'last_verified_at' => now(),
                ]);
            }
        }
    }

    private function checkHighValueUser(User $user, array $rules): bool
    {
        $minValue = $rules['min_lifetime_value'] ?? 5000;
        return $user->lifetime_value >= $minValue;
    }

    private function checkCrossBrandUser(User $user, array $rules): bool
    {
        $minBrands = $rules['min_brands'] ?? 2;
        $interactionThreshold = $rules['interaction_threshold'] ?? 5;

        $activeCount = $user->brands()
            ->where('total_interactions', '>=', $interactionThreshold)
            ->count();

        return $activeCount >= $minBrands;
    }

    private function checkDormantUser(User $user, array $rules): bool
    {
        $inactiveDays = $rules['inactive_days'] ?? 90;
        $threshold = now()->subDays($inactiveDays);

        return $user->last_active_at?->lessThan($threshold) ?? false;
    }

    private function checkLifecycleTransitionCandidate(User $user, array $rules): bool
    {
        $timeSincePurchase = $rules['time_since_purchase_days'] ?? 60;
        $threshold = now()->subDays($timeSincePurchase);

        // Check if user has low purchase frequency but high engagement
        $totalPurchases = $user->events()->where('event_type', 'purchase')->count();
        $totalEngagements = $user->events()->where('event_category', 'engagement')->count();

        $lastPurchaseOld = $user->last_purchase_at?->lessThan($threshold) ?? false;

        return $lastPurchaseOld && $totalEngagements > 0 && $totalPurchases < 5;
    }

    private function checkRecentActiveUser(User $user, array $rules): bool
    {
        $activeDays = $rules['active_days'] ?? 7;
        $threshold = now()->subDays($activeDays);

        return $user->last_active_at?->greaterThanOrEqualTo($threshold) ?? false;
    }

    private function checkHighEngagementUser(User $user, array $rules): bool
    {
        $minInteractions = $rules['min_interactions'] ?? 50;
        $totalInteractions = $user->events()->where('event_category', 'engagement')->count();

        return $totalInteractions >= $minInteractions;
    }

    private function checkFrequentPurchaser(User $user, array $rules): bool
    {
        $minPurchases = $rules['min_purchases'] ?? 10;
        $totalPurchases = $user->events()->where('event_type', 'purchase')->count();

        return $totalPurchases >= $minPurchases;
    }

    private function calculateSegmentScore(User $user, Segment $segment): float
    {
        return match ($segment->slug) {
            'high-value-user' => min(100, ($user->lifetime_value / 5000) * 100),
            'cross-brand-user' => min(100, ($user->brands()->count() / 6) * 100),
            'recent-active-user' => 85,
            'high-engagement-user' => min(100, ($user->events()->where('event_category', 'engagement')->count() / 100) * 100),
            'frequent-purchaser' => min(100, ($user->events()->where('event_type', 'purchase')->count() / 20) * 100),
            default => 75,
        };
    }

    private function generateSegmentReason(User $user, Segment $segment): string
    {
        return match ($segment->slug) {
            'high-value-user' => "Total lifetime value: \${$user->lifetime_value}",
            'cross-brand-user' => "Active with {$user->brands()->count()} brands",
            'dormant-user' => "Last activity: {$user->last_active_at?->diffForHumans()}",
            'lifecycle-transition-candidate' => "High engagement but low purchase frequency",
            'recent-active-user' => "Last active: {$user->last_active_at?->diffForHumans()}",
            'high-engagement-user' => "High interaction count on platform",
            'frequent-purchaser' => "Made {$user->events()->where('event_type', 'purchase')->count()} purchases",
            default => "Qualified for segment",
        };
    }

    public function getUserSegmentsPaginated(User $user, int $perPage = 15)
    {
        return $user->segments()
            ->wherePivot('expired_at', null)
            ->paginate($perPage);
    }

    public function getSegmentMembersPaginated(Segment $segment, int $perPage = 15)
    {
        return $segment->users()
            ->wherePivot('expired_at', null)
            ->paginate($perPage);
    }
}
