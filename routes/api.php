<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\SegmentationController;
use App\Http\Controllers\PropensityScoreController;
use App\Http\Controllers\UserEventController;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Consumer Intelligence Platform API is running',
        'timestamp' => now(),
    ]);
});

Route::apiResource('users', UserController::class);
Route::apiResource('brands', BrandController::class);
Route::apiResource('segments', SegmentationController::class, ['only' => ['index', 'show']]);

// User Routes
Route::prefix('users')->group(function () {
    Route::post('/{user}/register-with-brand', [UserController::class, 'registerWithBrand']);
    Route::get('/{user}/brands', [UserController::class, 'getUserBrands']);
    Route::get('/{user}/segments', [UserController::class, 'getUserSegments']);
    Route::get('/{user}/events', [UserController::class, 'getUserEvents']);
    Route::get('/search', [UserController::class, 'search']);
});

// Brand Routes
Route::prefix('brands')->group(function () {
    Route::get('/{brand}/users', [BrandController::class, 'getBrandUsers']);
    Route::get('/{brand}/high-value-users', [BrandController::class, 'getHighValueUsers']);
    Route::get('/{brand}/propensity-distribution', [BrandController::class, 'getPropensityDistribution']);
});

// Segmentation Routes
Route::prefix('segmentation')->group(function () {
    Route::get('/', [SegmentationController::class, 'index']);
    Route::get('/{segment}', [SegmentationController::class, 'show']);
    Route::post('/evaluate-user', [SegmentationController::class, 'evaluateUserSegments']);
    Route::get('/{segment}/users', [SegmentationController::class, 'getSegmentUsers']);
    Route::post('/user-segments', [SegmentationController::class, 'getUserSegments']);
    Route::get('/{segment}/stats', [SegmentationController::class, 'getSegmentStats']);
    Route::post('/add-user', [SegmentationController::class, 'addUserToSegment']);
    Route::post('/remove-user', [SegmentationController::class, 'removeUserFromSegment']);
    Route::post('/re-evaluate-all', [SegmentationController::class, 'reEvaluateAllSegments']);
});

// Propensity Score Routes
Route::prefix('propensity-scores')->group(function () {
    Route::post('/calculate', [PropensityScoreController::class, 'calculateScore']);
    Route::get('/user/{user}/brand/{brand}', [PropensityScoreController::class, 'getScore']);
    Route::get('/user/{user}', [PropensityScoreController::class, 'getUserScores']);
    Route::get('/brand/{brand}', [PropensityScoreController::class, 'getBrandScores']);
    Route::get('/brand/{brand}/high-propensity', [PropensityScoreController::class, 'getHighPropensityUsers']);
    Route::get('/brand/{brand}/distribution', [PropensityScoreController::class, 'getDistribution']);
    Route::get('/brand/{brand}/analytics', [PropensityScoreController::class, 'getBrandAnalytics']);
    Route::post('/recalculate-brand', [PropensityScoreController::class, 'recalculateBrandScores']);
    Route::post('/recalculate', [PropensityScoreController::class, 'recalculateScore']);
});

// User Events Routes
Route::prefix('events')->group(function () {
    Route::get('/', [UserEventController::class, 'index']);
    Route::post('/record', [UserEventController::class, 'recordEvent']);
    Route::get('/user/{user}/brand/{brand}', [UserEventController::class, 'getUserBrandEvents']);
    Route::get('/stats', [UserEventController::class, 'getStats']);
    Route::get('/brand/{brand}', [UserEventController::class, 'getBrandEvents']);
    Route::get('/purchases', [UserEventController::class, 'getPurchases']);
    Route::get('/engagements', [UserEventController::class, 'getEngagements']);
});

// Analytics/Dashboard Routes - to be expanded
Route::prefix('analytics')->group(function () {
    Route::get('/dashboard', function () {
        return response()->json([
            'success' => true,
            'message' => 'Dashboard analytics endpoint - to be implemented',
        ]);
    });
});
