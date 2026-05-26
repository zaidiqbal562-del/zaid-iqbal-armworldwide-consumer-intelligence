<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Segment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Services\SegmentationEngine;

class SegmentationController extends Controller
{
    protected SegmentationEngine $segmentationEngine;

    public function __construct(SegmentationEngine $segmentationEngine)
    {
        $this->segmentationEngine = $segmentationEngine;
    }

   
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $isActive = $request->input('is_active');

        $query = Segment::withCount('users');

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        $segments = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $segments,
        ]);
    }

  
    public function show(Segment $segment, Request $request)
    {
        $perPage = $request->input('per_page', 15);

        $members = $this->segmentationEngine->getSegmentMembersPaginated($segment, $perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'segment' => $segment,
                'members' => $members,
                'total_members' => $segment->users()->wherePivot('expired_at', null)->count(),
            ],
        ]);
    }

  
    public function evaluateUserSegments(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($validated['user_id']);

        // Evaluate all segments
        $qualifiedSegments = $this->segmentationEngine->evaluateUserSegments($user);

        // Assign to user
        $this->segmentationEngine->assignSegmentsToUser($user, $qualifiedSegments);

        return response()->json([
            'success' => true,
            'message' => 'Segments evaluated and assigned successfully',
            'data' => [
                'user_id' => $user->id,
                'segments' => $qualifiedSegments->toArray(),
                'segment_count' => $qualifiedSegments->count(),
            ],
        ]);
    }

    public function getSegmentUsers(Segment $segment, Request $request)
    {
        $perPage = $request->input('per_page', 15);

        $users = $segment->users()
            ->wherePivot('expired_at', null)
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users,
            'total' => $segment->users()->wherePivot('expired_at', null)->count(),
        ]);
    }

    public function getUserSegments(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($validated['user_id']);
        $perPage = $request->input('per_page', 15);

        $segments = $this->segmentationEngine->getUserSegmentsPaginated($user, $perPage);

        return response()->json([
            'success' => true,
            'data' => $segments,
        ]);
    }

 
    public function getSegmentStats(Segment $segment)
    {
        $activeMembers = $segment->users()->wherePivot('expired_at', null)->count();
        $expiredMembers = $segment->users()->wherePivot('expired_at', '!=', null)->count();

        // Calculate average score for members
        $avgScore = $segment->users()
            ->wherePivot('expired_at', null)
            ->avg('score');

        return response()->json([
            'success' => true,
            'data' => [
                'segment_name' => $segment->name,
                'active_members' => $activeMembers,
                'expired_members' => $expiredMembers,
                'average_score' => round($avgScore, 2),
                'segment_type' => $segment->segment_type,
            ],
        ]);
    }

    public function addUserToSegment(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'segment_id' => 'required|exists:segments,id',
            'reason' => 'nullable|string',
        ]);

        $user = User::find($validated['user_id']);
        $segment = Segment::find($validated['segment_id']);

        // Check if already assigned
        if ($user->segments()->where('segment_id', $segment->id)->wherePivot('expired_at', null)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User already belongs to this segment',
            ], Response::HTTP_CONFLICT);
        }

        $user->segments()->attach($segment->id, [
            'score' => 100,
            'reason' => $validated['reason'] ?? 'Manually assigned',
            'qualified_at' => now(),
            'last_verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User added to segment successfully',
        ], Response::HTTP_CREATED);
    }

    public function removeUserFromSegment(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'segment_id' => 'required|exists:segments,id',
        ]);

        $user = User::find($validated['user_id']);

        $user->segments()->wherePivot('segment_id', $validated['segment_id'])->updateExistingPivot(
            $validated['segment_id'],
            ['expired_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'User removed from segment',
        ]);
    }

    public function reEvaluateAllSegments(Request $request)
    {
        $users = User::all();
        $processedCount = 0;

        foreach ($users as $user) {
            $qualifiedSegments = $this->segmentationEngine->evaluateUserSegments($user);
            $this->segmentationEngine->assignSegmentsToUser($user, $qualifiedSegments);
            $processedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "Re-evaluated {$processedCount} users",
            'processed_count' => $processedCount,
        ]);
    }
}
