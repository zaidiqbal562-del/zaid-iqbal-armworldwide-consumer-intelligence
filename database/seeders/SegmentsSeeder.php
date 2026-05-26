<?php

namespace Database\Seeders;

use App\Models\Segment;
use Illuminate\Database\Seeder;

class SegmentsSeeder extends Seeder
{
    public function run(): void
    {
        $segments = [
            [
                'name' => 'High Value User',
                'slug' => 'high-value-user',
                'description' => 'Users with total spend above $5000',
                'segment_type' => 'value_based',
                'rules' => [
                    'min_lifetime_value' => 5000,
                ],
                'priority' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Cross-Brand User',
                'slug' => 'cross-brand-user',
                'description' => 'Users active across multiple brands',
                'segment_type' => 'brand_based',
                'rules' => [
                    'min_brands' => 2,
                    'interaction_threshold' => 5,
                ],
                'priority' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Dormant User',
                'slug' => 'dormant-user',
                'description' => 'Users inactive for more than 90 days',
                'segment_type' => 'lifecycle_based',
                'rules' => [
                    'inactive_days' => 90,
                ],
                'priority' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Lifecycle Transition Candidate',
                'slug' => 'lifecycle-transition-candidate',
                'description' => 'Users likely to transition to another brand',
                'segment_type' => 'engagement_based',
                'rules' => [
                    'low_purchase_frequency' => true,
                    'high_engagement' => true,
                    'time_since_purchase_days' => 60,
                ],
                'priority' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Recent Active User',
                'slug' => 'recent-active-user',
                'description' => 'Users active in the last 7 days',
                'segment_type' => 'engagement_based',
                'rules' => [
                    'active_days' => 7,
                ],
                'priority' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'High Engagement User',
                'slug' => 'high-engagement-user',
                'description' => 'Users with high interaction count',
                'segment_type' => 'engagement_based',
                'rules' => [
                    'min_interactions' => 50,
                ],
                'priority' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Frequent Purchaser',
                'slug' => 'frequent-purchaser',
                'description' => 'Users with 10+ purchases',
                'segment_type' => 'value_based',
                'rules' => [
                    'min_purchases' => 10,
                ],
                'priority' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($segments as $segment) {
            Segment::create($segment);
        }
    }
}
