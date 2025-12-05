<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $branch = $this->whenLoaded('branch');
        $client = $branch && $branch->relationLoaded('client') ? $branch->client : null;
        
        // Get logo URL - logo is stored as Media ID in logo column
        $logoUrl = null;
        if ($client && $client->logo) {
            // Use static cache to avoid N+1 queries
            static $logoCache = [];
            
            if (!isset($logoCache[$client->logo])) {
                $logoMedia = \Awcodes\Curator\Models\Media::find($client->logo);
                if ($logoMedia && $logoMedia->path) {
                    // Build full URL from storage path
                    $logoCache[$client->logo] = url('storage/' . $logoMedia->path);
                } else {
                    $logoCache[$client->logo] = null;
                }
            }
            
            $logoUrl = $logoCache[$client->logo];
        }
        
        return [
            'id' => $this->id,
            'branch' => [
                'id' => $branch?->id,
                'name' => $branch?->name,
                'client' => [
                    'id' => $client?->id,
                    'name' => $client?->name,
                    'logo' => $logoUrl,
                ],
            ],
            'form' => [
                'id' => $this->whenLoaded('form', fn() => $this->form?->id),
                'title' => $this->whenLoaded('form', fn() => $this->form?->title ?? []),
                'language' => $this->whenLoaded('form', fn() => $this->form?->language ?? 'en'),
            ],
            'admin' => [
                'id' => $this->whenLoaded('admin', fn() => $this->admin?->id),
                'name' => $this->whenLoaded('admin', fn() => $this->admin?->name),
                'email' => $this->whenLoaded('admin', fn() => $this->admin?->email),
            ],
            'created_by' => [
                'id' => $this->whenLoaded('createdBy', fn() => $this->createdBy?->id),
                'name' => $this->whenLoaded('createdBy', fn() => $this->createdBy?->name),
            ],
            'check_in_date' => $this->check_in_date,
            'check_in' => $this->check_in,
            'check_out' => $this->check_out,
            'notes' => $this->notes,
            'status' => $this->status,
            'has_submission' => $this->relationLoaded('formSubmission') && $this->formSubmission !== null,
            'submission_status' => $this->whenLoaded('formSubmission', fn() => 
                $this->formSubmission?->submitted_at ? 'completed' : 'in_progress'
            ),
            'total_score' => $this->whenLoaded('formSubmission', fn() => $this->formSubmission?->total_score),
            'pass_fail_status' => $this->whenLoaded('formSubmission', fn() => $this->formSubmission?->pass_fail_status),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

