<?php

namespace App\Services\Api;

use App\Repositories\VisitRepository;
use App\Models\Visit;

class VisitService
{
    protected $visitRepository;

    public function __construct(VisitRepository $visitRepository)
    {
        $this->visitRepository = $visitRepository;
    }

    /**
     * Get all visits for the authenticated user
     *
     * @param mixed $user
     * @param string $guard
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getVisits($user, string $guard, array $filters = [])
    {
        return $this->visitRepository->getVisitsForUser($user, $guard, $filters);
    }

    /**
     * Get a single visit by ID
     *
     * @param int $visitId
     * @param mixed $user
     * @return Visit|null
     */
    public function getVisit(int $visitId, $user): ?Visit
    {
        return $this->visitRepository->getVisitByIdForUser($visitId, $user);
    }

    /**
     * Create a new visit
     *
     * @param array $data
     * @param mixed $user
     * @return Visit
     */
    public function createVisit(array $data, $user): Visit
    {
        $visitData = [
            'branch_id' => $data['branch_id'],
            'form_id' => $data['form_id'],
            'admin_id' => $data['admin_id'] ?? $user->id,
            'check_in_date' => $data['check_in_date'] ?? now(),
            'notes' => $data['notes'] ?? null,
            'status' => 'in_progress',
        ];

        return $this->visitRepository->create($visitData, $user);
    }

    /**
     * Update an existing visit
     *
     * @param int $visitId
     * @param array $data
     * @param mixed $user
     * @return Visit
     */
    public function updateVisit(int $visitId, array $data, $user): Visit
    {
        $visit = $this->visitRepository->getVisitByIdForUser($visitId, $user);

        if (!$visit) {
            throw new \Exception('Visit not found or access denied.');
        }

        $updateData = [];

        if (isset($data['branch_id'])) {
            $updateData['branch_id'] = $data['branch_id'];
        }

        if (isset($data['form_id'])) {
            $updateData['form_id'] = $data['form_id'];
        }

        if (isset($data['admin_id'])) {
            $updateData['admin_id'] = $data['admin_id'];
        }

        if (isset($data['check_in_date'])) {
            $updateData['check_in_date'] = $data['check_in_date'];
        }

        if (isset($data['notes'])) {
            $updateData['notes'] = $data['notes'];
        }

        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }

        return $this->visitRepository->update($visit, $updateData, $user);
    }

    /**
     * Delete a visit
     *
     * @param int $visitId
     * @param mixed $user
     * @return bool
     */
    public function deleteVisit(int $visitId, $user): bool
    {
        $visit = $this->visitRepository->getVisitByIdForUser($visitId, $user);

        if (!$visit) {
            throw new \Exception('Visit not found or access denied.');
        }

        return $this->visitRepository->delete($visit, $user);
    }
}

