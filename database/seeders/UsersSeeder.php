<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        
        $brands = Brand::all();

       
        $usersData = [
            // High-value customer
            [
                'name' => 'Sarah Anderson',
                'email' => 'sarah.anderson@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0101',
                'country' => 'USA',
                'city' => 'New York',
                'state' => 'NY',
                'postal_code' => '10001',
                'acquisition_source' => 'paid_ads',
                'lifecycle_stage' => 'loyal',
                'lifetime_value' => 8500.00,
                'last_active_at' => now()->subHours(2),
                'last_purchase_at' => now()->subDays(5),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => true, 'sms_updates' => false],
            ],
            // Cross-brand user
            [
                'name' => 'James Wilson',
                'email' => 'james.wilson@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0102',
                'country' => 'USA',
                'city' => 'Los Angeles',
                'state' => 'CA',
                'postal_code' => '90001',
                'acquisition_source' => 'organic',
                'lifecycle_stage' => 'customer',
                'lifetime_value' => 4200.00,
                'last_active_at' => now()->subHours(8),
                'last_purchase_at' => now()->subDays(12),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => false, 'sms_updates' => true],
            ],
            // Active but low spend
            [
                'name' => 'Emma Taylor',
                'email' => 'emma.taylor@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0103',
                'country' => 'USA',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60601',
                'acquisition_source' => 'referral',
                'lifecycle_stage' => 'prospect',
                'lifetime_value' => 320.00,
                'last_active_at' => now()->subHours(1),
                'last_purchase_at' => now()->subDays(45),
                'is_active' => true,
                'preferences' => ['notifications' => false, 'email_marketing' => true, 'sms_updates' => false],
            ],
            // Dormant user
            [
                'name' => 'Michael Chen',
                'email' => 'michael.chen@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0104',
                'country' => 'USA',
                'city' => 'Houston',
                'state' => 'TX',
                'postal_code' => '77001',
                'acquisition_source' => 'direct',
                'lifecycle_stage' => 'dormant',
                'lifetime_value' => 2150.00,
                'last_active_at' => now()->subMonths(4),
                'last_purchase_at' => now()->subMonths(5),
                'is_active' => true,
                'preferences' => ['notifications' => false, 'email_marketing' => false, 'sms_updates' => false],
            ],
            // Recently registered
            [
                'name' => 'Olivia Martinez',
                'email' => 'olivia.martinez@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0105',
                'country' => 'USA',
                'city' => 'Miami',
                'state' => 'FL',
                'postal_code' => '33101',
                'acquisition_source' => 'paid_ads',
                'lifecycle_stage' => 'prospect',
                'lifetime_value' => 645.00,
                'last_active_at' => now()->subDays(1),
                'last_purchase_at' => now()->subDays(2),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => true, 'sms_updates' => true],
            ],
            // High engagement low purchase
            [
                'name' => 'David Rodriguez',
                'email' => 'david.rodriguez@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0106',
                'country' => 'USA',
                'city' => 'Phoenix',
                'state' => 'AZ',
                'postal_code' => '85001',
                'acquisition_source' => 'organic',
                'lifecycle_stage' => 'prospect',
                'lifetime_value' => 180.00,
                'last_active_at' => now()->subHours(3),
                'last_purchase_at' => now()->subDays(90),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => true, 'sms_updates' => false],
            ],
            // Another loyal customer
            [
                'name' => 'Sophia Johnson',
                'email' => 'sophia.johnson@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0107',
                'country' => 'USA',
                'city' => 'Seattle',
                'state' => 'WA',
                'postal_code' => '98101',
                'acquisition_source' => 'referral',
                'lifecycle_stage' => 'loyal',
                'lifetime_value' => 12300.00,
                'last_active_at' => now()->subHours(6),
                'last_purchase_at' => now()->subDays(8),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => true, 'sms_updates' => true],
            ],
            // Medium value customer
            [
                'name' => 'Daniel Lee',
                'email' => 'daniel.lee@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0108',
                'country' => 'USA',
                'city' => 'Boston',
                'state' => 'MA',
                'postal_code' => '02101',
                'acquisition_source' => 'organic',
                'lifecycle_stage' => 'customer',
                'lifetime_value' => 3800.00,
                'last_active_at' => now()->subDays(2),
                'last_purchase_at' => now()->subDays(20),
                'is_active' => true,
                'preferences' => ['notifications' => false, 'email_marketing' => true, 'sms_updates' => false],
            ],
            // High purchase frequency
            [
                'name' => 'Jessica Brown',
                'email' => 'jessica.brown@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0109',
                'country' => 'USA',
                'city' => 'Denver',
                'state' => 'CO',
                'postal_code' => '80201',
                'acquisition_source' => 'paid_ads',
                'lifecycle_stage' => 'customer',
                'lifetime_value' => 6500.00,
                'last_active_at' => now()->subHours(4),
                'last_purchase_at' => now()->subDays(3),
                'is_active' => true,
                'preferences' => ['notifications' => true, 'email_marketing' => false, 'sms_updates' => false],
            ],
            // Recently churned
            [
                'name' => 'Nathan White',
                'email' => 'nathan.white@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1-555-0110',
                'country' => 'USA',
                'city' => 'Portland',
                'state' => 'OR',
                'postal_code' => '97201',
                'acquisition_source' => 'direct',
                'lifecycle_stage' => 'dormant',
                'lifetime_value' => 5200.00,
                'last_active_at' => now()->subMonths(3),
                'last_purchase_at' => now()->subMonths(6),
                'is_active' => true,
                'preferences' => ['notifications' => false, 'email_marketing' => false, 'sms_updates' => false],
            ],
        ];

        // Create users
        foreach ($usersData as $userData) {
            $user = User::create($userData);

            // Assign users to random brands
            $assignedBrands = $brands->random(rand(1, 3))->pluck('id');
            
            foreach ($assignedBrands as $brandId) {
         
                $user->brands()->attach($brandId, [
                    'total_spend' => rand(50, 3000),
                    'total_purchases' => rand(1, 50),
                    'total_interactions' => rand(5, 200),
                    'first_interaction_at' => Carbon::now()->subMonths(rand(1, 12)),
                    'last_interaction_at' => now()->subDays(rand(0, 90)),
                    'registered_at' => now(),
                ]);
            }
        }
    }
}
