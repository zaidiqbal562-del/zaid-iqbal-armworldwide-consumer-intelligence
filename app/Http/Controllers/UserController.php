<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use App\Services\SegmentationEngine;
use App\Services\PropensityScoreCalculator;

class UserController extends Controller
{
    protected SegmentationEngine $segmentationEngine;
    protected PropensityScoreCalculator $propensityCalculator;

    public function __construct(
        SegmentationEngine $segmentationEngine,
        PropensityScoreCalculator $propensityCalculator
    ) {
        $this->segmentationEngine = $segmentationEngine;
        $this->propensityCalculator = $propensityCalculator;
    }

    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $lifecycle = $request->input('lifecycle_stage');

        $query = User::with(['brands', 'segments']);

        if ($lifecycle) {
            $query->where('lifecycle_stage', $lifecycle);
        }

        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string',
            'country' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'postal_code' => 'nullable|string',
            'acquisition_source' => 'nullable|string',
            'preferences' => 'nullable|array',
        ]);

        $validated['password'] = bcrypt($validated['password']);
        $validated['lifecycle_stage'] = 'prospect';

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user->load('brands', 'segments'),
        ], Response::HTTP_CREATED);
    }

    public function show(User $user)
    {
        $user->load(['brands', 'segments', 'propensityScores.brand', 'events']);

        // Get active segments
        $activeSegments = $this->segmentationEngine->getUserSegmentsPaginated($user, 100);

        // Get propensity scores
        $propensityScores = $this->propensityCalculator->getUserBrandScores($user);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'total_spend' => $user->lifetime_value,
                'active_brand_count' => $user->brands()->count(),
                'active_segments' => $activeSegments,
                'propensity_scores' => $propensityScores,
            ],
        ]);
    }

    /**
     * Update user profile
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string',
            'country' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'postal_code' => 'nullable|string',
            'lifecycle_stage' => 'nullable|string|in:prospect,customer,loyal,dormant',
            'preferences' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $user->update($validated);

        // Re-evaluate segments after profile update
        $qualifiedSegments = $this->segmentationEngine->evaluateUserSegments($user);
        $this->segmentationEngine->assignSegmentsToUser($user, $qualifiedSegments);

        return response()->json([
            'success' => true,
            'message' => 'User profile updated successfully',
            'data' => $user->load('brands', 'segments'),
        ]);
    }

    /**
     * Register user with a brand
     */
    public function registerWithBrand(Request $request, User $user)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
        ]);

        $brandId = $validated['brand_id'];

        // Check if already registered
        if ($user->brands()->where('brand_id', $brandId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User already registered with this brand',
            ], Response::HTTP_CONFLICT);
        }

        // Register user with brand
        $user->brands()->attach($brandId, [
            'total_spend' => 0,
            'total_purchases' => 0,
            'total_interactions' => 0,
            'first_interaction_at' => now(),
            'last_interaction_at' => now(),
            'registered_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User registered with brand successfully',
            'data' => $user->load('brands'),
        ], Response::HTTP_CREATED);
    }

    /**
     * Get user's brands
     */
    public function getUserBrands(User $user)
    {
        $brands = $user->brands()->with('pivot')->get();

        return response()->json([
            'success' => true,
            'data' => $brands,
            'total' => $brands->count(),
        ]);
    }

    /**
     * Get user's segments
     */
    public function getUserSegments(User $user, Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $segments = $this->segmentationEngine->getUserSegmentsPaginated($user, $perPage);

        return response()->json([
            'success' => true,
            'data' => $segments,
        ]);
    }

    /**
     * Get user's events
     */
    public function getUserEvents(User $user, Request $request)
    {
        $perPage = $request->input('per_page', 50);
        $eventType = $request->input('event_type');

        $query = $user->events()->latest('event_timestamp');

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        $events = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    /**
     * Delete user (soft delete would be better in production)
     */
    public function destroy(User $user)
    {
        // Detach from all brands
        $user->brands()->detach();
        $user->segments()->detach();

        // Delete user
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ]);
    }

    /**
     * Search users
     */
    public function search(Request $request)
    {
        $term = $request->input('q');

        if (!$term || strlen($term) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Search term must be at least 2 characters',
            ], Response::HTTP_BAD_REQUEST);
        }

        $users = User::where('name', 'LIKE', "%{$term}%")
            ->orWhere('email', 'LIKE', "%{$term}%")
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }
}
