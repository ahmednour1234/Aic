<?php

namespace App\Services\Api;

use App\Repositories\SubmissionRepository;
use App\Models\FormSubmission;
use App\Models\Visit;

class SubmissionService
{
    protected $submissionRepository;

    public function __construct(SubmissionRepository $submissionRepository)
    {
        $this->submissionRepository = $submissionRepository;
    }

    /**
     * Get submission for a visit
     *
     * @param Visit $visit
     * @return FormSubmission|null
     */
    public function getSubmission(Visit $visit): ?FormSubmission
    {
        return $this->submissionRepository->getSubmissionForVisit($visit);
    }

    /**
     * Save or update submission
     *
     * @param Visit $visit
     * @param array $data
     * @param mixed $user
     * @param bool $isComplete
     * @return FormSubmission
     */
    public function saveSubmission(Visit $visit, array $data, $user, bool $isComplete = false): FormSubmission
    {
        // Calculate score
        $scoreData = $this->calculateScore($data['submission_data']);

        $submissionData = [
            'submission_data' => $data['submission_data'],
            'total_score' => $scoreData['total_score'],
            'pass_fail_status' => $scoreData['pass_fail_status'],
            'total_deductions' => $scoreData['total_deductions'],
            'na_field_count' => $scoreData['na_field_count'],
            'is_complete' => $isComplete,
        ];

        $existingSubmission = $this->submissionRepository->getSubmissionForVisit($visit);

        if ($existingSubmission) {
            // Update existing submission
            return $this->submissionRepository->update($existingSubmission, $submissionData, $user);
        } else {
            // Create new submission
            return $this->submissionRepository->create($visit, $submissionData, $user);
        }
    }

    /**
     * Calculate score from submission data
     *
     * @param array $submissionData
     * @return array
     */
    protected function calculateScore(array $submissionData): array
    {
        $sections = $submissionData['sections'] ?? [];
        $weightedSum = 0;
        $totalDeductions = 0;
        $naFieldCount = 0;

        foreach ($sections as $section) {
            $sectionWeight = $section['weight'] ?? 0;
            $sectionDeduction = $section['deduction'] ?? 0;
            $additionalDeduction = $section['additional_deduction'] ?? 0;

            // Calculate section score
            $sectionScore = $this->calculateSectionScore($section, $naFieldCount);
            
            // Apply weights and deductions
            if ($sectionWeight > 0) {
                $weightedSum += ($sectionScore * $sectionWeight / 100);
            }

            $totalDeductions += $sectionDeduction + $additionalDeduction;

            // Process subsections
            foreach ($section['subsections'] ?? [] as $subsection) {
                $subsectionWeight = $subsection['weight'] ?? 0;
                $subsectionScore = $this->calculateSubsectionScore($subsection, $naFieldCount);

                if ($subsectionWeight > 0) {
                    $weightedSum += ($subsectionScore * $subsectionWeight / 100);
                }
            }
        }

        $totalScore = round(max(0, min(100, $weightedSum - $totalDeductions)), 2);

        // Determine pass/fail status
        $passFailStatus = 'pass';
        if (isset($submissionData['pass_threshold']) && $submissionData['pass_threshold'] !== null) {
            $passFailStatus = $totalScore >= $submissionData['pass_threshold'] ? 'pass' : 'fail';
        }

        return [
            'total_score' => $totalScore,
            'pass_fail_status' => $passFailStatus,
            'total_deductions' => $totalDeductions,
            'na_field_count' => $naFieldCount,
        ];
    }

    /**
     * Calculate score for a section
     *
     * @param array $section
     * @param int &$naFieldCount
     * @return float
     */
    protected function calculateSectionScore(array $section, int &$naFieldCount): float
    {
        $fields = $section['fields'] ?? [];
        $totalWeight = 0;
        $weightedScore = 0;

        foreach ($fields as $field) {
            if ($field['is_na'] ?? false) {
                $naFieldCount++;
                continue;
            }

            $fieldWeight = $field['weight'] ?? 0;
            $fieldScore = $this->calculateFieldScore($field);

            $totalWeight += $fieldWeight;
            $weightedScore += ($fieldScore * $fieldWeight);
        }

        return $totalWeight > 0 ? ($weightedScore / $totalWeight) : 100;
    }

    /**
     * Calculate score for a subsection
     *
     * @param array $subsection
     * @param int &$naFieldCount
     * @return float
     */
    protected function calculateSubsectionScore(array $subsection, int &$naFieldCount): float
    {
        return $this->calculateSectionScore($subsection, $naFieldCount);
    }

    /**
     * Calculate score for a field
     *
     * @param array $field
     * @return float
     */
    protected function calculateFieldScore(array $field): float
    {
        $type = $field['type'] ?? 'boolean';
        $answer = $field['answer'] ?? null;

        switch ($type) {
            case 'boolean':
                return $answer == 1 ? 100 : 0;

            case 'number-range':
                $max = $field['max'] ?? 100;
                return $max > 0 ? (($answer / $max) * 100) : 0;

            case 'checklist':
                $options = $field['options'] ?? [];
                $naOptions = $field['na_options'] ?? [];
                $answers = is_array($answer) ? $answer : [];
                
                $totalOptions = 0;
                $checkedOptions = 0;

                foreach ($answers as $index => $checked) {
                    if (!in_array($index, $naOptions)) {
                        $totalOptions++;
                        if ($checked == 1) {
                            $checkedOptions++;
                        }
                    }
                }

                return $totalOptions > 0 ? (($checkedOptions / $totalOptions) * 100) : 100;

            default:
                return 100;
        }
    }

    /**
     * Add a comment to a field
     *
     * @param Visit $visit
     * @param string $fieldKey
     * @param array $commentData
     * @param mixed $user
     * @return FormSubmission
     */
    public function addComment(Visit $visit, string $fieldKey, array $commentData, $user): FormSubmission
    {
        $submission = $this->submissionRepository->getSubmissionForVisit($visit);

        if (!$submission) {
            throw new \Exception('Submission not found.');
        }

        return $this->submissionRepository->addComment($submission, $fieldKey, $commentData, $user);
    }

    /**
     * Update a comment
     *
     * @param Visit $visit
     * @param string $fieldKey
     * @param int $commentIndex
     * @param array $commentData
     * @param mixed $user
     * @return FormSubmission
     */
    public function updateComment(
        Visit $visit,
        string $fieldKey,
        int $commentIndex,
        array $commentData,
        $user
    ): FormSubmission {
        $submission = $this->submissionRepository->getSubmissionForVisit($visit);

        if (!$submission) {
            throw new \Exception('Submission not found.');
        }

        return $this->submissionRepository->updateComment($submission, $fieldKey, $commentIndex, $commentData, $user);
    }

    /**
     * Delete a comment
     *
     * @param Visit $visit
     * @param string $fieldKey
     * @param int $commentIndex
     * @param mixed $user
     * @return FormSubmission
     */
    public function deleteComment(Visit $visit, string $fieldKey, int $commentIndex, $user): FormSubmission
    {
        $submission = $this->submissionRepository->getSubmissionForVisit($visit);

        if (!$submission) {
            throw new \Exception('Submission not found.');
        }

        return $this->submissionRepository->deleteComment($submission, $fieldKey, $commentIndex, $user);
    }
}

