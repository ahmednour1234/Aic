<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubmissionResource;
use App\Services\Api\FormService;
use App\Services\Api\SubmissionService;
use App\Services\Api\VisitService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    protected $visitService;
    protected $formService;
    protected $submissionService;

    public function __construct(
        VisitService $visitService,
        FormService $formService,
        SubmissionService $submissionService
    ) {
        $this->visitService = $visitService;
        $this->formService = $formService;
        $this->submissionService = $submissionService;
    }

    /**
     * Get form structure for a visit (from snapshot)
     *
     * @param Request $request
     * @param int $visitId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getForm(Request $request, int $visitId)
    {
        try {
            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $formData = $this->formService->getFormForVisit($visit);

            return response()->json([
                'success' => true,
                'data' => $formData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get existing submission for a visit
     *
     * @param Request $request
     * @param int $visitId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, int $visitId)
    {
        try {
            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $submission = $this->submissionService->getSubmission($visit);

            if (!$submission) {
                return response()->json([
                    'success' => false,
                    'message' => 'Submission not found.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new SubmissionResource($submission),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save or update submission
     *
     * @param Request $request
     * @param int $visitId
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request, int $visitId)
    {
        try {
            $request->validate([
                'submission_data' => 'required|array',
                'is_complete' => 'nullable|boolean',
            ]);

            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $isComplete = $request->input('is_complete', false);
            $submission = $this->submissionService->saveSubmission(
                $visit,
                $request->all(),
                $user,
                $isComplete
            );

            // Auto-update check_out when saving/calculating
            if (!$visit->check_out) {
                $visit->check_out = now();
                $visit->save();
            }

            return response()->json([
                'success' => true,
                'message' => $isComplete ? 'Submission completed successfully.' : 'Submission saved successfully.',
                'data' => new SubmissionResource($submission),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Add a comment to a field
     *
     * @param Request $request
     * @param int $visitId
     * @return \Illuminate\Http\JsonResponse
     */
    public function addComment(Request $request, int $visitId)
    {
        try {
            $request->validate([
                'field_key' => 'required|string',
                'text' => 'required|string',
                'attachments' => 'nullable|array',
            ]);

            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $submission = $this->submissionService->addComment(
                $visit,
                $request->input('field_key'),
                [
                    'text' => $request->input('text'),
                    'attachments' => $request->input('attachments', []),
                    'commenter_type' => get_class($user),
                ],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully.',
                'data' => new SubmissionResource($submission),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update a comment
     *
     * @param Request $request
     * @param int $visitId
     * @param string $fieldKey
     * @param int $commentIndex
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateComment(Request $request, int $visitId, string $fieldKey, int $commentIndex)
    {
        try {
            $request->validate([
                'text' => 'required|string',
                'attachments' => 'nullable|array',
            ]);

            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $submission = $this->submissionService->updateComment(
                $visit,
                $fieldKey,
                $commentIndex,
                [
                    'text' => $request->input('text'),
                    'attachments' => $request->input('attachments', []),
                ],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => 'Comment updated successfully.',
                'data' => new SubmissionResource($submission),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Delete a comment
     *
     * @param Request $request
     * @param int $visitId
     * @param string $fieldKey
     * @param int $commentIndex
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteComment(Request $request, int $visitId, string $fieldKey, int $commentIndex)
    {
        try {
            $user = $request->user();
            $visit = $this->visitService->getVisit($visitId, $user);

            if (!$visit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visit not found or access denied.',
                ], 404);
            }

            $submission = $this->submissionService->deleteComment(
                $visit,
                $fieldKey,
                $commentIndex,
                $user
            );

            return response()->json([
                'success' => true,
                'message' => 'Comment deleted successfully.',
                'data' => new SubmissionResource($submission),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Calculate score using server-side FormSubmissionPage logic
     *
     * @param Request $request
     * @param int $visitId
     * @return \Illuminate\Http\JsonResponse
     */
    public function calculateScore(Request $request, int $visitId)
    {
        try {
            $user = $request->user();
            
            // Use ONLY the data sent from mobile app - do NOT load from database
            // This ensures we're calculating the current editing state, not the saved snapshot
            $sections = $request->input('sections', []);
            $naFields = $request->input('na_fields', []);
            $answers = $request->input('answers', []);
            $naOptions = $request->input('na_options', []);
            $sectionDeductions = $request->input('section_deductions', []);

            if (empty($sections)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sections data is required for score calculation.',
                ], 400);
            }

            \Log::info("Score calculation API called for visit {$visitId} (using mobile app snapshot)", [
                'sections_count' => count($sections),
                'answers_count' => count($answers),
                'na_fields_count' => count($naFields),
                'section_deductions' => $sectionDeductions,
            ]);

            // Use ScoreCalculationService with FormSubmissionPage's exact logic
            $scoreService = app(\App\Services\Api\ScoreCalculationService::class);
            $result = $scoreService->calculateScore(
                $sections,
                $naFields,
                $answers,
                $naOptions,
                $sectionDeductions
            );

            \Log::info("Score calculated for visit {$visitId}: {$result['total_score']}%");

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            \Log::error("Score calculation failed for visit {$visitId}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Score calculation failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}

