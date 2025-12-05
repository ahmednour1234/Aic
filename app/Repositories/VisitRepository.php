<?php

namespace App\Repositories;

use App\Models\Visit;
use Illuminate\Database\Eloquent\Collection;

class VisitRepository
{
    /**
     * Get visits for a specific user (admin or manager) filtered by their branches
     *
     * @param mixed $user
     * @param string $guard
     * @param array $filters
     * @return Collection
     */
    public function getVisitsForUser($user, string $guard, array $filters = [])
    {
        $query = Visit::query()
            ->with([
                'branch' => function ($query) {
                    $query->withoutGlobalScope('branch_scope')->with([
                        'client' => function ($query) {
                            $query->withoutGlobalScope('client_scope');
                        }
                    ]);
                },
                'form',
                'formSubmission',
                'createdBy:id,first_name,last_name,email',
                'admin:id,first_name,last_name,email'
            ]);

        // Super admin can see all visits
        if ($guard === 'admin' && isset($user->is_super_admin) && $user->is_super_admin) {
            // No branch filtering for super admin
        } else {
            // Branch scoping - users can only see visits for their assigned branches
            $branchIds = $user->branches->pluck('id')->toArray();
            if (!empty($branchIds)) {
                $query->whereIn('branch_id', $branchIds);
            } else {
                // No branches assigned, return empty paginator
                return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            }
        }

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['client_id'])) {
            \Log::info('Filtering visits by client_id: ' . $filters['client_id']);
            $query->whereHas('branch', function ($q) use ($filters) {
                $q->withoutGlobalScope('branch_scope')
                  ->where('client_id', $filters['client_id']);
            });
        }

        if (isset($filters['branch_id'])) {
            \Log::info('Filtering visits by branch_id: ' . $filters['branch_id']);
            $query->where('branch_id', $filters['branch_id']);
        }

        if (isset($filters['form_id'])) {
            \Log::info('Filtering visits by form_id: ' . $filters['form_id']);
            $query->where('form_id', $filters['form_id']);
        }

        if (isset($filters['from_date'])) {
            $query->whereDate('check_in', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->whereDate('check_in', '<=', $filters['to_date']);
        }

        $perPage = $filters['per_page'] ?? 20;
        $page = $filters['page'] ?? 1;

        return $query->orderBy('check_in', 'desc')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get a single visit by ID with branch access check
     *
     * @param int $visitId
     * @param mixed $user
     * @return Visit|null
     */
    public function getVisitByIdForUser(int $visitId, $user): ?Visit
    {
        $query = Visit::with([
            'branch' => function ($query) {
                $query->withoutGlobalScope('branch_scope')->with([
                    'client' => function ($query) {
                        $query->withoutGlobalScope('client_scope')->with('logo');
                    }
                ]);
            },
            'form.sections.subsections.fields',
            'form.sections.fields',
            'formSubmission',
            'createdBy:id,first_name,last_name,email',
            'admin:id,first_name,last_name,email'
        ]);

        // Super admin can access any visit
        if (isset($user->is_super_admin) && $user->is_super_admin) {
            return $query->find($visitId);
        }

        // Regular users - apply branch scoping
        $branchIds = $user->branches->pluck('id')->toArray();
        return $query->whereIn('branch_id', $branchIds)->find($visitId);
    }

    /**
     * Create a new visit
     *
     * @param array $data
     * @param mixed $user
     * @return Visit
     */
    public function create(array $data, $user): Visit
    {
        // Super admin can create visits for any branch
        if (!isset($user->is_super_admin) || !$user->is_super_admin) {
            // Regular users - ensure they have access to the branch
            $branchIds = $user->branches->pluck('id')->toArray();
            if (!in_array($data['branch_id'], $branchIds)) {
                throw new \Exception('Unauthorized: You do not have access to this branch.');
            }
        }

        $visit = new Visit($data);
        $visit->created_by = $user->id;
        $visit->save();

        // Reload with relationships
        $visit->load([
            'branch.client',
            'form',
            'formSubmission',
            'createdBy:id,first_name,last_name,email'
        ]);

        return $visit;
    }

    /**
     * Update a visit
     *
     * @param Visit $visit
     * @param array $data
     * @param mixed $user
     * @return Visit
     */
    public function update(Visit $visit, array $data, $user): Visit
    {
        // Super admin can update any visit
        if (!isset($user->is_super_admin) || !$user->is_super_admin) {
            // Regular users - ensure they have access to the visit's branch
            $branchIds = $user->branches->pluck('id')->toArray();
            if (!in_array($visit->branch_id, $branchIds)) {
                throw new \Exception('Unauthorized: You do not have access to this visit.');
            }

            // If updating branch_id, ensure user has access to new branch
            if (isset($data['branch_id']) && $data['branch_id'] != $visit->branch_id) {
                if (!in_array($data['branch_id'], $branchIds)) {
                    throw new \Exception('Unauthorized: You do not have access to the new branch.');
                }
            }
        }

        $visit->update($data);
        $visit->load([
            'branch.client',
            'form',
            'formSubmission',
            'createdBy:id,first_name,last_name,email',
            'admin:id,first_name,last_name,email'
        ]);

        return $visit;
    }

    /**
     * Delete a visit
     *
     * @param Visit $visit
     * @param mixed $user
     * @return bool
     */
    public function delete(Visit $visit, $user): bool
    {
        // Super admin can delete any visit
        if (!isset($user->is_super_admin) || !$user->is_super_admin) {
            // Regular users - ensure they have access to the visit's branch
            $branchIds = $user->branches->pluck('id')->toArray();
            if (!in_array($visit->branch_id, $branchIds)) {
                throw new \Exception('Unauthorized: You do not have access to this visit.');
            }
        }

        return $visit->delete();
    }
}

