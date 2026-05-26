<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandsSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            [
                'name' => 'LuxeStyle',
                'slug' => 'luxestyle',
                'description' => 'Premium luxury fashion brand targeting high-income professionals',
                'brand_type' => 'luxury',
                'target_demographic' => '25-45, high income',
                'website' => 'https://luxestyle.example.com',
                'is_active' => true,
            ],
            [
                'name' => 'TrendWear',
                'slug' => 'trendwear',
                'description' => 'Contemporary fashion for trend-conscious millennials',
                'brand_type' => 'mid_market',
                'target_demographic' => '18-35, fashion enthusiasts',
                'website' => 'https://trendwear.example.com',
                'is_active' => true,
            ],
            [
                'name' => 'ComfortLife',
                'slug' => 'comfortlife',
                'description' => 'Casual lifestyle brand for families and everyday wear',
                'brand_type' => 'mass_market',
                'target_demographic' => 'All ages, families',
                'website' => 'https://comfortlife.example.com',
                'is_active' => true,
            ],
            [
                'name' => 'SportFit Pro',
                'slug' => 'sportfit-pro',
                'description' => 'Premium sports and fitness wear for athletes',
                'brand_type' => 'sports',
                'target_demographic' => 'Fitness enthusiasts, athletes',
                'website' => 'https://sportfitpro.example.com',
                'is_active' => true,
            ],
            [
                'name' => 'BeautyGlow',
                'slug' => 'beautyglow',
                'description' => 'Beauty and cosmetics for all skin types',
                'brand_type' => 'beauty',
                'target_demographic' => '16-55, beauty conscious',
                'website' => 'https://beautyglow.example.com',
                'is_active' => true,
            ],
            [
                'name' => 'EcoGreen',
                'slug' => 'ecogreen',
                'description' => 'Sustainable and eco-friendly products',
                'brand_type' => 'sustainability',
                'target_demographic' => 'Eco-conscious consumers',
                'website' => 'https://ecogreen.example.com',
                'is_active' => true,
            ],
        ];

        foreach ($brands as $brand) {
            Brand::create($brand);
        }
    }
}
