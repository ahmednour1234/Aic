<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'visit_id' => $this->visit_id,
            'form_id' => $this->form_id,
            'submission_data' => $this->submission_data,
            'total_score' => $this->total_score,
            'pass_fail_status' => $this->pass_fail_status,
            'total_deductions' => $this->total_deductions,
            'na_field_count' => $this->na_field_count,
            'submitted_by' => $this->submitted_by,
            'submitted_at' => $this->submitted_at?->toDateTimeString(),
            'is_locked' => $this->submission_data['is_locked'] ?? false,
            'status' => $this->submitted_at ? 'completed' : 'in_progress',
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

