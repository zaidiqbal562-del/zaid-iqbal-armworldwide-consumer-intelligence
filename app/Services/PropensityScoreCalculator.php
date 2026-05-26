<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Brand;
use App\Models\UserEvent;
use App\Models\PropensityScore;

class PropensityScoreCalculator
{
    private const RECENCY_WEIGHT = 0.4;
    private const FREQUENCY_WEIGHT = 0.35;
    private const ENGAGEMENT_WEIGHT = 0.25;


    public function calculateScore(User $user, Brand $brand): PropensityScore
    {
        $recencyScore = $this->calculateRecencyScore($user, $brand);
        $frequencyScore = $this->calculateFrequencyScore($user, $brand);
        $engagementScore = $this->calculateEngagementScore($user, $brand);

        // Calculate weighted overall score
        $overallScore = (
            ($recencyScore * self::RECENCY_WEIGHT) +
            ($frequencyScore * self::FREQUENCY_WEIGHT) +
            ($engagementScore * self::ENGAGEMENT_WEIGHT)
        );

        $explanation = $this->generateExplanation(
            $recencyScore,
            $frequencyScore,
            $engagementScore,
            $user,
            $brand
        );

        // Save or update score
        $propensityScore = PropensityScore::updateOrCreate(
            [
                'user_id' => $user->id,
                'brand_id' => $brand->id,
            ],
            [
                'overall_score' => round($overallScore),
                'recency_score' => round($recencyScore),
                'frequency_score' => round($frequencyScore),
                'engagement_score' => round($engagementScore),
                'explanation' => $explanation,
                'signal_breakdown' => [
                    'recency' => round($recencyScore),
                    'frequency' => round($frequencyScore),
                    'engagement' => round($engagementScore),
                ],
                'calculated_at' => now(),
                'expires_at' => now()->addDays(30),
            ]
        );

        return $propensityScore;
    }

    /**
     * Calculate recency score based on last purchase
     */
    private function calculateRecencyScore(User $user, Brand $brand): float
    {
        $lastPurchase = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_type', 'purchase')
            ->latest('event_timestamp')
            ->first();

        if (!$lastPurchase) {
            return 20; // Low score if no purchases
        }

        $daysSincePurchase = $lastPurchase->event_timestamp->diffInDays(now());

        // Score decreases as days increase
        if ($daysSincePurchase === 0) {
            return 100;
        } elseif ($daysSincePurchase <= 7) {
            return 90;
        } elseif ($daysSincePurchase <= 30) {
            return 70;
        } elseif ($daysSincePurchase <= 90) {
            return 40;
        } elseif ($daysSincePurchase <= 180) {
            return 20;
        } else {
            return 10;
        }
    }

    /**
     * Calculate frequency score - purchase frequency and count
     */
    private function calculateFrequencyScore(User $user, Brand $brand): float
    {
        $purchaseCount = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_type', 'purchase')
            ->count();

        $totalInteractions = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->count();

        // Score based on purchase frequency
        if ($purchaseCount === 0) {
            return 10;
        } elseif ($purchaseCount === 1) {
            return 30;
        } elseif ($purchaseCount <= 5) {
            return 50;
        } elseif ($purchaseCount <= 10) {
            return 70;
        } else {
            return min(100, 75 + ($purchaseCount / 20));
        }
    }

    /**
     * Calculate engagement score - activity and interaction
     */
    private function calculateEngagementScore(User $user, Brand $brand): float
    {
        $engagementEvents = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_category', 'engagement')
            ->count();

        $recentEngagement = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->where('event_category', 'engagement')
            ->where('event_timestamp', '>=', now()->subDays(30))
            ->count();

        $totalEvents = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->count();

        // Score based on engagement patterns
        $engagementRate = $totalEvents > 0 ? ($engagementEvents / $totalEvents) : 0;

        $score = ($engagementRate * 60);

        // Boost for recent engagement
        if ($recentEngagement > 0) {
            $score += min(40, $recentEngagement * 5);
        }

        return min(100, $score);
    }

    /**
     * Generate human-readable explanation
     */
    private function generateExplanation(
        float $recencyScore,
        float $frequencyScore,
        float $engagementScore,
        User $user,
        Brand $brand
    ): string
    {
        $strengths = [];
        $weaknesses = [];

        // Identify strengths
        if ($recencyScore >= 80) {
            $strengths[] = "recently active";
        }
        if ($frequencyScore >= 70) {
            $strengths[] = "high purchase frequency";
        }
        if ($engagementScore >= 70) {
            $strengths[] = "strong engagement";
        }

        // Identify weaknesses
        if ($recencyScore < 40) {
            $weaknesses[] = "inactive for extended period";
        }
        if ($frequencyScore < 50) {
            $weaknesses[] = "low purchase frequency";
        }
        if ($engagementScore < 40) {
            $weaknesses[] = "minimal engagement";
        }

        $explanation = "";

        if (!empty($strengths)) {
            $explanation .= "Strengths: " . implode(", ", $strengths) . ". ";
        }

        if (!empty($weaknesses)) {
            $explanation .= "Areas for improvement: " . implode(", ", $weaknesses) . ". ";
        }

        if (empty($strengths) && empty($weaknesses)) {
            $explanation = "User has moderate engagement with typical behavior patterns.";
        }

        return trim($explanation);
    }

    /**
     * Get propensity scores for all user-brand combinations
     */
    public function getUserBrandScores(User $user)
    {
        return PropensityScore::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->orWhereNull('expires_at')
            ->with('brand')
            ->get();
    }

    /**
     * Get high propensity users for a brand
     */
    public function getHighPropensityUsersForBrand(Brand $brand, int $limit = 100)
    {
        return PropensityScore::where('brand_id', $brand->id)
            ->highPropensity()
            ->active()
            ->with('user')
            ->limit($limit)
            ->get();
    }

    /**
     * Get users by propensity tier
     */
    public function getUsersByPropensityTier(Brand $brand, string $tier)
    {
        $query = PropensityScore::where('brand_id', $brand->id)
            ->active()
            ->with('user');

        return match ($tier) {
            'high' => $query->highPropensity()->get(),
            'medium' => $query->mediumPropensity()->get(),
            'low' => $query->lowPropensity()->get(),
            default => $query->get(),
        };
    }

    /**
     * Recalculate scores for all users of a brand
     */
    public function recalculateAllBrandScores(Brand $brand): void
    {
        $users = $brand->users()->get();

        foreach ($users as $user) {
            $this->calculateScore($user, $brand);
        }
    }
}
