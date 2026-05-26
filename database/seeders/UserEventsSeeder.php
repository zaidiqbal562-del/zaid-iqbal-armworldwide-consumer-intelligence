<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Brand;
use App\Models\UserEvent;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class UserEventsSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $brands = Brand::all();

        $eventTypes = [
            'purchase' => 'transactions',
            'app_opened' => 'engagement',
            'content_viewed' => 'engagement',
            'wish_list_added' => 'engagement',
            'review_submitted' => 'engagement',
            'cart_abandoned' => 'transactions',
            'product_clicked' => 'engagement',
            'share_product' => 'engagement',
        ];

        foreach ($users as $user) {
            // Get brands this user is associated with
            $userBrands = $user->brands()->pluck('brands.id');

            foreach ($userBrands as $brandId) {
                // Create 5-20 events per user per brand
                $eventCount = rand(5, 20);

                for ($i = 0; $i < $eventCount; $i++) {
                    $eventType = array_rand($eventTypes);
                    $eventCategory = $eventTypes[$eventType];

                    $eventData = [
                        'user_id' => $user->id,
                        'brand_id' => $brandId,
                        'event_type' => $eventType,
                        'event_category' => $eventCategory,
                        'event_timestamp' => Carbon::now()->subDays(rand(0, 180)),
                    ];

                    // Add transaction value for purchase events
                    if ($eventType === 'purchase') {
                        $eventData['value'] = rand(50, 500);
                        $eventData['product_id'] = 'PROD-' . rand(1000, 9999);
                        $eventData['product_name'] = $this->getRandomProductName();
                    }

                    // Add metadata for certain events
                    if (in_array($eventType, ['review_submitted', 'wish_list_added'])) {
                        $eventData['metadata'] = [
                            'rating' => $eventType === 'review_submitted' ? rand(1, 5) : null,
                            'comment' => $eventType === 'review_submitted' ? 'Great product!' : null,
                        ];
                    }

                    UserEvent::create($eventData);
                }
            }
        }
    }

    private function getRandomProductName(): string
    {
        $products = [
            'Classic T-Shirt', 'Premium Jeans', 'Summer Dress', 'Winter Jacket',
            'Casual Sneakers', 'Formal Shoes', 'Sports Shorts', 'Athletic Leggings',
            'Casual Blazer', 'Cotton Socks', 'Wool Sweater', 'Linen Shirt',
            'Denim Jacket', 'Khaki Pants', 'Polo Shirt', 'Yoga Pants',
            'Water Bottle', 'Gym Bag', 'Running Shoes', 'Compression Shirt',
            'Face Cream', 'Moisturizer', 'Sunscreen', 'Lip Balm',
            'Reusable Bag', 'Bamboo Cup', 'Cotton Towel', 'Organic Tea',
        ];

        return $products[array_rand($products)];
    }
}
