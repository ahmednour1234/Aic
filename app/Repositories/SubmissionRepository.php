<?php

namespace App\Repositories;

use App\Models\FormSubmission;
use App\Models\Visit;

class SubmissionRepository
{
    /**
     * Get submission for a visit
     *
     * @param Visit $visit
     * @return FormSubmission|null
     */
    public function getSubmissionForVisit(Visit $visit): ?FormSubmission
    {
        return $visit->formSubmission()
            ->with('visit.form')
            ->first();
    }

    /**
     * Create a new submission
     *
     * @param Visit $visit
     * @param array $data
     * @param mixed $user
     * @return FormSubmission
     */
    public function create(Visit $visit, array $data, $user): FormSubmission
    {
        $submissionData = $data['submission_data'] ?? [];
        
        return FormSubmission::create([
            'visit_id' => $visit->id,
            'form_id' => $visit->form_id,
            'submission_data' => $submissionData,
            'total_score' => $data['total_score'] ?? 100,
            'pass_fail_status' => $data['pass_fail_status'] ?? 'pass',
            'total_deductions' => $data['total_deductions'] ?? 0,
            'na_field_count' => $data['na_field_count'] ?? 0,
            'submitted_by' => $data['is_complete'] ? $user->id : null,
            'submitted_at' => $data['is_complete'] ? now() : null,
        ]);
    }

    /**
     * Update an existing submission
     *
     * @param FormSubmission $submission
     * @param array $data
     * @param mixed $user
     * @return FormSubmission
     */
    public function update(FormSubmission $submission, array $data, $user): FormSubmission
    {
        $updateData = [
            'submission_data' => $data['submission_data'] ?? $submission->submission_data,
            'total_score' => $data['total_score'] ?? $submission->total_score,
            'pass_fail_status' => $data['pass_fail_status'] ?? $submission->pass_fail_status,
            'total_deductions' => $data['total_deductions'] ?? $submission->total_deductions,
            'na_field_count' => $data['na_field_count'] ?? $submission->na_field_count,
        ];

        // If marking as complete, set submitted_by and submitted_at
        if (isset($data['is_complete']) && $data['is_complete']) {
            $updateData['submitted_by'] = $user->id;
            $updateData['submitted_at'] = now();
        }

        $submission->update($updateData);
        $submission->refresh();

        return $submission;
    }

    /**
     * Add or update a comment on a field
     *
     * @param FormSubmission $submission
     * @param string $fieldKey
     * @param array $commentData
     * @param mixed $user
     * @return FormSubmission
     */
    public function addComment(FormSubmission $submission, string $fieldKey, array $commentData, $user): FormSubmission
    {
        $submissionData = $submission->submission_data;
        
        if (!isset($submissionData['field_comments'])) {
            $submissionData['field_comments'] = [];
        }

        if (!isset($submissionData['field_comments'][$fieldKey])) {
            $submissionData['field_comments'][$fieldKey] = [];
        }

        // Add new comment with user info and timestamp
        $comment = [
            'text' => $commentData['text'],
            'commenter_id' => $user->id,
            'commenter_type' => $commentData['commenter_type'] ?? get_class($user),
            'commenter_name' => $user->name,
            'attachments' => $commentData['attachments'] ?? [],
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ];

        $submissionData['field_comments'][$fieldKey][] = $comment;

        $submission->update(['submission_data' => $submissionData]);
        $submission->refresh();

        return $submission;
    }

    /**
     * Update an existing comment
     *
     * @param FormSubmission $submission
     * @param string $fieldKey
     * @param int $commentIndex
     * @param array $commentData
     * @param mixed $user
     * @return FormSubmission
     */
    public function updateComment(
        FormSubmission $submission,
        string $fieldKey,
        int $commentIndex,
        array $commentData,
        $user
    ): FormSubmission {
        $submissionData = $submission->submission_data;

        if (!isset($submissionData['field_comments'][$fieldKey][$commentIndex])) {
            throw new \Exception('Comment not found.');
        }

        $existingComment = $submissionData['field_comments'][$fieldKey][$commentIndex];

        // Verify the user owns this comment
        if ($existingComment['commenter_id'] != $user->id) {
            throw new \Exception('Unauthorized: You can only edit your own comments.');
        }

        // Update comment
        $submissionData['field_comments'][$fieldKey][$commentIndex]['text'] = $commentData['text'];
        $submissionData['field_comments'][$fieldKey][$commentIndex]['attachments'] = $commentData['attachments'] ?? $existingComment['attachments'];
        $submissionData['field_comments'][$fieldKey][$commentIndex]['updated_at'] = now()->toDateTimeString();

        $submission->update(['submission_data' => $submissionData]);
        $submission->refresh();

        return $submission;
    }

    /**
     * Delete a comment
     *
     * @param FormSubmission $submission
     * @param string $fieldKey
     * @param int $commentIndex
     * @param mixed $user
     * @return FormSubmission
     */
    public function deleteComment(
        FormSubmission $submission,
        string $fieldKey,
        int $commentIndex,
        $user
    ): FormSubmission {
        $submissionData = $submission->submission_data;

        if (!isset($submissionData['field_comments'][$fieldKey][$commentIndex])) {
            throw new \Exception('Comment not found.');
        }

        $existingComment = $submissionData['field_comments'][$fieldKey][$commentIndex];

        // Verify the user owns this comment
        if ($existingComment['commenter_id'] != $user->id) {
            throw new \Exception('Unauthorized: You can only delete your own comments.');
        }

        // Remove comment
        unset($submissionData['field_comments'][$fieldKey][$commentIndex]);
        
        // Re-index array
        $submissionData['field_comments'][$fieldKey] = array_values($submissionData['field_comments'][$fieldKey]);

        // If no comments left for this field, remove the field key
        if (empty($submissionData['field_comments'][$fieldKey])) {
            unset($submissionData['field_comments'][$fieldKey]);
        }

        $submission->update(['submission_data' => $submissionData]);
        $submission->refresh();

        return $submission;
    }
}

