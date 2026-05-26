<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\PropensityScore;
use App\Services\PropensityScoreCalculator;

class PropensityScoreController extends Controller
{
    protected PropensityScoreCalculator $scoreCalculator;

    public function __construct(PropensityScoreCalculator $scoreCalculator)
    {
        $this->scoreCalculator = $scoreCalculator;
    }

   
    public function calculateScore(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'brand_id' => 'required|exists:brands,id',
        ]);

        $user = User::find($validated['user_id']);
        $brand = Brand::find($validated['brand_id']);

        $score = $this->scoreCalculator->calculateScore($user, $brand);

        return response()->json([
            'success' => true,
            'message' => 'Propensity score calculated successfully',
            'data' => $score,
        ]);
    }

 
    public function getScore(User $user, Brand $brand)
    {
        $score = PropensityScore::where('user_id', $user->id)
            ->where('brand_id', $brand->id)
            ->first();

        if (!$score) {
            return response()->json([
                'success' => false,
                'message' => 'Score not found. Please calculate it first.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $score,
        ]);
    }


    public function getUserScores(User $user, Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $minScore = $request->input('min_score');
        $maxScore = $request->input('max_score');

        $query = $user->propensityScores()->with('brand');

        if ($minScore !== null) {
            $query->where('overall_score', '>=', $minScore);
        }

        if ($maxScore !== null) {
            $query->where('overall_score', '<=', $maxScore);
        }

        $scores = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $scores,
        ]);
    }

    public function getBrandScores(Brand $brand, Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $tier = $request->input('tier'); // high, medium, low

        $query = $brand->propensityScores()->with('user');

        if ($tier) {
            $query = match ($tier) {
                'high' => $query->where('overall_score', '>=', 70),
                'medium' => $query->whereBetween('overall_score', [40, 69]),
                'low' => $query->where('overall_score', '<', 40),
                default => $query,
            };
        }

        $scores = $query->latest('overall_score')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $scores,
        ]);
    }


    public function getHighPropensityUsers(Brand $brand, Request $request)
    {
        $limit = $request->input('limit', 50);

        $scores = $this->scoreCalculator->getHighPropensityUsersForBrand($brand, $limit);

        return response()->json([
            'success' => true,
            'data' => $scores,
            'total' => $scores->count(),
        ]);
    }

   
    public function getDistribution(Brand $brand)
    {
        $high = $brand->propensityScores()->where('overall_score', '>=', 70)->count();
        $medium = $brand->propensityScores()->whereBetween('overall_score', [40, 69])->count();
        $low = $brand->propensityScores()->where('overall_score', '<', 40)->count();
        $total = $high + $medium + $low;

        return response()->json([
            'success' => true,
            'data' => [
                'high' => [
                    'count' => $high,
                    'percentage' => $total > 0 ? round(($high / $total) * 100, 2) : 0,
                ],
                'medium' => [
                    'count' => $medium,
                    'percentage' => $total > 0 ? round(($medium / $total) * 100, 2) : 0,
                ],
                'low' => [
                    'count' => $low,
                    'percentage' => $total > 0 ? round(($low / $total) * 100, 2) : 0,
                ],
                'total_users' => $total,
            ],
        ]);
    }


    public function recalculateBrandScores(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
        ]);

        $brand = Brand::find($validated['brand_id']);

        $this->scoreCalculator->recalculateAllBrandScores($brand);

        return response()->json([
            'success' => true,
            'message' => 'All propensity scores recalculated for brand',
            'brand_id' => $brand->id,
        ]);
    }

   
    public function getBrandAnalytics(Brand $brand)
    {
        $scores = $brand->propensityScores()->get();

        $avgScore = $scores->avg('overall_score');
        $highestScore = $scores->max('overall_score');
        $lowestScore = $scores->min('overall_score');

        $avgRecency = $scores->avg('recency_score');
        $avgFrequency = $scores->avg('frequency_score');
        $avgEngagement = $scores->avg('engagement_score');

        return response()->json([
            'success' => true,
            'data' => [
                'brand_name' => $brand->name,
                'total_users_scored' => $scores->count(),
                'average_propensity' => round($avgScore, 2),
                'highest_score' => $highestScore,
                'lowest_score' => $lowestScore,
                'score_components' => [
                    'average_recency' => round($avgRecency, 2),
                    'average_frequency' => round($avgFrequency, 2),
                    'average_engagement' => round($avgEngagement, 2),
                ],
            ],
        ]);
    }

    
    public function recalculateScore(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'brand_id' => 'required|exists:brands,id',
        ]);

        $user = User::find($validated['user_id']);
        $brand = Brand::find($validated['brand_id']);

        $score = $this->scoreCalculator->calculateScore($user, $brand);

        return response()->json([
            'success' => true,
            'message' => 'Score recalculated successfully',
            'data' => $score,
        ]);
    }
}
