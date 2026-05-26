<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Services\PropensityScoreCalculator;

class BrandController extends Controller
{
    protected PropensityScoreCalculator $propensityCalculator;

    public function __construct(PropensityScoreCalculator $propensityCalculator)
    {
        $this->propensityCalculator = $propensityCalculator;
    }

    
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $isActive = $request->input('is_active');

        $query = Brand::withCount('users');

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        $brands = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $brands,
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:brands|max:255',
            'slug' => 'required|string|unique:brands|max:255',
            'description' => 'nullable|string',
            'brand_type' => 'required|string',
            'target_demographic' => 'nullable|string',
            'logo_url' => 'nullable|url',
            'website' => 'nullable|url',
            'is_active' => 'nullable|boolean',
        ]);

        $brand = Brand::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Brand created successfully',
            'data' => $brand,
        ], Response::HTTP_CREATED);
    }


    public function show(Brand $brand)
    {
        $brand->load('users', 'events', 'propensityScores.user');

        $stats = [
            'total_users' => $brand->users()->count(),
            'total_revenue' => $brand->propensityScores()->sum('overall_score') > 0 
                ? $brand->users()->sum('total_spend') 
                : 0,
            'active_events_count' => $brand->events()->where('event_timestamp', '>=', now()->subDays(30))->count(),
            'high_propensity_users' => $brand->propensityScores()->where('overall_score', '>=', 70)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'brand' => $brand,
                'stats' => $stats,
            ],
        ]);
    }


    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|unique:brands,name,' . $brand->id,
            'slug' => 'sometimes|string|unique:brands,slug,' . $brand->id,
            'description' => 'nullable|string',
            'brand_type' => 'sometimes|string',
            'target_demographic' => 'nullable|string',
            'logo_url' => 'nullable|url',
            'website' => 'nullable|url',
            'is_active' => 'nullable|boolean',
        ]);

        $brand->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Brand updated successfully',
            'data' => $brand,
        ]);
    }


    public function getBrandUsers(Brand $brand, Request $request)
    {
        $perPage = $request->input('per_page', 15);

        $users = $brand->users()
            ->withPivot('total_spend', 'total_purchases', 'registered_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }


    public function getHighValueUsers(Brand $brand, Request $request)
    {
        $limit = $request->input('limit', 20);
        $minSpend = $request->input('min_spend', 1000);

        $users = $brand->users()
            ->withPivot('total_spend')
            ->where('total_spend', '>=', $minSpend)
            ->orderBy('total_spend', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
            'total' => $users->count(),
        ]);
    }

    public function getPropensityDistribution(Brand $brand)
    {
        $high = $brand->propensityScores()->where('overall_score', '>=', 70)->count();
        $medium = $brand->propensityScores()->whereBetween('overall_score', [40, 69])->count();
        $low = $brand->propensityScores()->where('overall_score', '<', 40)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'high_propensity' => $high,
                'medium_propensity' => $medium,
                'low_propensity' => $low,
                'total_users' => $high + $medium + $low,
            ],
        ]);
    }

    public function destroy(Brand $brand)
    {
        // Detach all users
        $brand->users()->detach();

        $brand->delete();

        return response()->json([
            'success' => true,
            'message' => 'Brand deleted successfully',
        ]);
    }
}
