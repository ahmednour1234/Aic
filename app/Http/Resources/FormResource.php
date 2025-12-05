<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FormResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            'language' => $this->language ?? 'en',
            'is_active' => $this->is_active ?? true,
            'has_pass_fail' => $this->has_pass_fail ?? false,
            'pass_threshold' => $this->pass_threshold,
        ];
    }
}

