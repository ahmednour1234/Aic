<?php

namespace App\Policies\Branch;

use Illuminate\Database\Eloquent\Model;
use App\Models\Branch\Branch;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Policies\Traits\HasSuperAdminAccess;

class BranchPolicy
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
        return $model->can('view_any_branch');
    }

    /**
     * Determine whether the model can view the model.
     */
    public function view(Model $model, Branch $branch): bool
    {
        return $model->can('view_branch');
    }

    /**
     * Determine whether the model can create models.
     */
    public function create(Model $model): bool
    {
        return $model->can('create_branch');
    }

    /**
     * Determine whether the model can update the model.
     */
    public function update(Model $model, Branch $branch): bool
    {
        return $model->can('update_branch');
    }

    /**
     * Determine whether the model can delete the model.
     */
    public function delete(Model $model, Branch $branch): bool
    {
        return $model->can('delete_branch');
    }

    /**
     * Determine whether the model can bulk delete.
     */
    public function deleteAny(Model $model): bool
    {
        return $model->can('delete_any_branch');
    }

    /**
     * Determine whether the model can permanently delete.
     */
    public function forceDelete(Model $model, Branch $branch): bool
    {
        return $model->can('force_delete_branch');
    }

    /**
     * Determine whether the model can permanently bulk delete.
     */
    public function forceDeleteAny(Model $model): bool
    {
        return $model->can('force_delete_any_branch');
    }

    /**
     * Determine whether the model can restore.
     */
    public function restore(Model $model, Branch $branch): bool
    {
        return $model->can('restore_branch');
    }

    /**
     * Determine whether the model can bulk restore.
     */
    public function restoreAny(Model $model): bool
    {
        return $model->can('restore_any_branch');
    }

    /**
     * Determine whether the model can replicate.
     */
    public function replicate(Model $model, Branch $branch): bool
    {
        return $model->can('replicate_branch');
    }

    /**
     * Determine whether the model can reorder.
     */
    public function reorder(Model $model): bool
    {
        return $model->can('reorder_branch');
    }
}
