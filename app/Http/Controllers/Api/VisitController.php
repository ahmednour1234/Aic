<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Services\Api\VisitService;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    protected $visitService;

    public function __construct(VisitService $visitService)
    {
        $this->visitService = $visitService;
    }

    /**
     * Get all visits for the authenticated user
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $guard = $user->getJWTCustomClaims()['guard'] ?? 'admin';

            $filters = $request->only([
                'status',
                'client_id',
                'branch_id',
                'form_id',
                'from_date',
                'to_date',
                'page',
                'per_page',
            ]);

            $visits = $this->visitService->getVisits($user, $guard, $filters);

            return response()->json([
                'success' => true,
                'data' => VisitResource::collection($visits->items()),
                'pagination' => [
                    'current_page' => $visits->currentPage(),
                    'last_page' => $visits->lastPage(),
                    'per_page' => $visits->perPage(),
                    'total' => $visits->total(),
                    'from' => $visits->firstItem(),
                    'to' => $visits->lastItem(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a single visit
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, int $id)
    {
        try {
            $user = $request->user();
            $visit = $this->visitService->getVisit($id, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new VisitResource($visit),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new visit
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'branch_id' => 'required|exists:branches,id',
                'form_id' => 'required|exists:forms,id',
                'admin_id' => 'nullable|exists:admins,id',
                'check_in_date' => 'nullable|date',
                'notes' => 'nullable|string',
            ]);

            $user = $request->user();
            $visit = $this->visitService->createVisit($request->all(), $user);

            return response()->json([
                'success' => true,
                'message' => 'Visit created successfully.',
                'data' => new VisitResource($visit),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update a visit
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, int $id)
    {
        try {
            $request->validate([
                'branch_id' => 'nullable|exists:branches,id',
                'form_id' => 'nullable|exists:forms,id',
                'admin_id' => 'nullable|exists:admins,id',
                'check_in_date' => 'nullable|date',
                'notes' => 'nullable|string',
                'status' => 'nullable|in:in_progress,completed,cancelled',
            ]);

            $user = $request->user();
            $visit = $this->visitService->updateVisit($id, $request->all(), $user);

            return response()->json([
                'success' => true,
                'message' => 'Visit updated successfully.',
                'data' => new VisitResource($visit),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Delete a visit
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, int $id)
    {
        try {
            $user = $request->user();
            $this->visitService->deleteVisit($id, $user);

            return response()->json([
                'success' => true,
                'message' => 'Visit deleted successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Check in to a visit
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkIn(Request $request, int $id)
    {
        try {
            $visit = \App\Models\Visit::findOrFail($id);
            
            // Set check_in to current timestamp
            $visit->check_in = now();
            $visit->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Checked in successfully',
                'data' => [
                    'check_in' => $visit->check_in->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}

