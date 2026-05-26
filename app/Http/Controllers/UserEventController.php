<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Brand;
use App\Models\UserEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Services\UserEventService;

class UserEventController extends Controller
{
    protected UserEventService $eventService;

    public function __construct(UserEventService $eventService)
    {
        $this->eventService = $eventService;
    }

    public function recordEvent(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'brand_id' => 'required|exists:brands,id',
            'event_type' => 'required|string',
            'value' => 'nullable|numeric|min:0',
            'product_id' => 'nullable|string',
            'product_name' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        $user = User::find($validated['user_id']);
        $brand = Brand::find($validated['brand_id']);

        $event = $this->eventService->recordEvent(
            $user,
            $brand,
            $validated['event_type'],
            [
                'value' => $validated['value'] ?? null,
                'product_id' => $validated['product_id'] ?? null,
                'product_name' => $validated['product_name'] ?? null,
                'metadata' => $validated['metadata'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Event recorded successfully',
            'data' => $event,
        ], Response::HTTP_CREATED);
    }

    
    public function getUserBrandEvents(User $user, Brand $brand, Request $request)
    {
        $limit = $request->input('limit', 50);
        $eventType = $request->input('event_type');

        $query = UserEvent::where('user_id', $user->id)
            ->where('brand_id', $brand->id);

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        $events = $query->latest('event_timestamp')->limit($limit)->get();

        return response()->json([
            'success' => true,
            'data' => $events,
            'total' => $events->count(),
        ]);
    }

    
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 50);
        $userId = $request->input('user_id');
        $brandId = $request->input('brand_id');
        $eventType = $request->input('event_type');

        $query = UserEvent::with(['user', 'brand']);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        $events = $query->latest('event_timestamp')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    public function getStats(Request $request)
    {
        $userId = $request->input('user_id');
        $brandId = $request->input('brand_id');
        $days = $request->input('days', 30);

        $query = UserEvent::where('event_timestamp', '>=', now()->subDays($days));

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $totalEvents = $query->count();
        $purchases = (clone $query)->where('event_type', 'purchase')->count();
        $engagements = (clone $query)->where('event_category', 'engagement')->count();
        $totalValue = (clone $query)->where('event_type', 'purchase')->sum('value');

        $eventTypeBreakdown = (clone $query)
            ->select('event_type')
            ->selectRaw('count(*) as count')
            ->groupBy('event_type')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period_days' => $days,
                'total_events' => $totalEvents,
                'purchases' => $purchases,
                'engagements' => $engagements,
                'total_value' => $totalValue,
                'event_type_breakdown' => $eventTypeBreakdown,
            ],
        ]);
    }

   
    public function getBrandEvents(Brand $brand, Request $request)
    {
        $perPage = $request->input('per_page', 50);
        $days = $request->input('days');

        $query = $brand->events();

        if ($days) {
            $query->where('event_timestamp', '>=', now()->subDays($days));
        }

        $events = $query->with('user')->latest('event_timestamp')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    public function getPurchases(Request $request)
    {
        $perPage = $request->input('per_page', 50);
        $userId = $request->input('user_id');
        $brandId = $request->input('brand_id');

        $query = UserEvent::where('event_type', 'purchase');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $purchases = $query->with(['user', 'brand'])
            ->latest('event_timestamp')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $purchases,
        ]);
    }

    
    public function getEngagements(Request $request)
    {
        $perPage = $request->input('per_page', 50);
        $userId = $request->input('user_id');
        $brandId = $request->input('brand_id');

        $query = UserEvent::where('event_category', 'engagement');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $engagements = $query->with(['user', 'brand'])
            ->latest('event_timestamp')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $engagements,
        ]);
    }
}
