<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;
use App\Models\Visit;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Policies\Traits\HasSuperAdminAccess;

class VisitPolicy
{
    use HandlesAuthorization, HasSuperAdminAccess;

    public function before(Model $model, string $ability): ?bool
    {
        if ($this->isSuperAdmin($model)) {
            return true;
        }
        return null;
    }

    /**
     * Determine whether the model can view any models.
     */
    public function viewAny(Model $model): bool
    {
        return $model->can('view_any_visit');
    }

    /**
     * Determine whether the model can view the model.
     */
    public function view(Model $model, Visit $visit): bool
    {
        return $model->can('view_visit');
    }

    /**
     * Determine whether the model can create models.
     */
    public function create(Model $model): bool
    {
        return $model->can('create_visit');
    }

    /**
     * Determine whether the model can update the model.
     */
    public function update(Model $model, Visit $visit): bool
    {
        if ($visit->status === 'completed' && !$this->isSuperAdmin($model)) {
            return false;
        }
        
        return $model->can('update_visit');
    }

    /**
     * Determine whether the model can delete the model.
     */
    public function delete(Model $model, Visit $visit): bool
    {
        return $model->can('delete_visit');
    }

    /**
     * Determine whether the model can bulk delete.
     */
    public function deleteAny(Model $model): bool
    {
        return $model->can('delete_any_visit');
    }

    /**
     * Determine whether the model can permanently delete.
     */
    public function forceDelete(Model $model, Visit $visit): bool
    {
        return $model->can('force_delete_visit');
    }

    /**
     * Determine whether the model can permanently bulk delete.
     */
    public function forceDeleteAny(Model $model): bool
    {
        return $model->can('force_delete_any_visit');
    }

    /**
     * Determine whether the model can restore.
     */
    public function restore(Model $model, Visit $visit): bool
    {
        return $model->can('restore_visit');
    }

    /**
     * Determine whether the model can bulk restore.
     */
    public function restoreAny(Model $model): bool
    {
        return $model->can('restore_any_visit');
    }

    /**
     * Determine whether the model can replicate.
     */
    public function replicate(Model $model, Visit $visit): bool
    {
        return $model->can('replicate_visit');
    }

    /**
     * Determine whether the model can reorder.
     */
    public function reorder(Model $model): bool
    {
        return $model->can('reorder_visit');
    }

    /**
     * Determine whether the model can lock the visit form submission.
     */
    public function lock(Model $model, Visit $visit): bool
    {
        return $model->can('lock_visit');
    }

    /**
     * Determine whether the model can unlock the visit form submission.
     */
    public function unlock(Model $model, Visit $visit): bool
    {
        return $model->can('unlock_visit');
    }
}
