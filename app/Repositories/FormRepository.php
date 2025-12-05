<?php

namespace App\Repositories;

use App\Models\Form;

class FormRepository
{
    /**
     * Get form structure with all sections, subsections, and fields
     *
     * @param int $formId
     * @return Form|null
     */
    public function getFormStructure(int $formId): ?Form
    {
        return Form::with([
            'sections' => function ($query) {
                $query->orderBy('order')
                    ->whereNull('parent_section_id');
            },
            'sections.subsections' => function ($query) {
                $query->orderBy('order');
            },
            'sections.subsections.fields' => function ($query) {
                $query->orderBy('order');
            },
            'sections.fields' => function ($query) {
                $query->orderBy('order');
            }
        ])->find($formId);
    }

    /**
     * Get forms accessible by the user (based on branches)
     *
     * @param mixed $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getFormsForUser($user)
    {
        // Get branch IDs the user has access to
        $branchIds = $user->branches->pluck('id')->toArray();
        
        if (empty($branchIds)) {
            return collect();
        }

        // Get client IDs from those branches
        $clientIds = $user->branches->pluck('client_id')->unique()->toArray();

        // Get forms for those clients
        return Form::whereHas('clients', function ($query) use ($clientIds) {
            $query->whereIn('client_id', $clientIds);
        })
            ->select('id', 'title', 'description', 'language', 'is_active', 'has_pass_fail', 'pass_threshold')
            ->where('is_active', true)
            ->get();
    }
}

