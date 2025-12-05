<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;
use App\Models\Analysis;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Policies\Traits\HasSuperAdminAccess;

class AnalysisPolicy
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
        // Check all permission naming variations
        // Admin panel: view_any_analysis
        // Client panel (database): view_any_lab-analysis
        return $model->can('view_any_analysis') 
            || $model->can('view_any_lab::analysis')
            || $model->can('view_any_lab-analysis');
    }

    /**
     * Determine whether the model can view the model.
     */
    public function view(Model $model, Analysis $analysis): bool
    {
        // Check all permission naming variations
        return $model->can('view_analysis') 
            || $model->can('view_lab::analysis')
            || $model->can('view_lab-analysis');
    }

    /**
     * Determine whether the model can create models.
     */
    public function create(Model $model): bool
    {
        return $model->can('create_analysis');
    }

    /**
     * Determine whether the model can update the model.
     */
    public function update(Model $model, Analysis $analysis): bool
    {
        return $model->can('update_analysis');
    }

    /**
     * Determine whether the model can delete the model.
     */
    public function delete(Model $model, Analysis $analysis): bool
    {
        return $model->can('delete_analysis');
    }

    /**
     * Determine whether the model can bulk delete.
     */
    public function deleteAny(Model $model): bool
    {
        return $model->can('delete_any_analysis');
    }

    /**
     * Determine whether the model can permanently delete.
     */
    public function forceDelete(Model $model, Analysis $analysis): bool
    {
        return $model->can('force_delete_analysis');
    }

    /**
     * Determine whether the model can permanently bulk delete.
     */
    public function forceDeleteAny(Model $model): bool
    {
        return $model->can('force_delete_any_analysis');
    }

    /**
     * Determine whether the model can restore.
     */
    public function restore(Model $model, Analysis $analysis): bool
    {
        return $model->can('restore_analysis');
    }

    /**
     * Determine whether the model can bulk restore.
     */
    public function restoreAny(Model $model): bool
    {
        return $model->can('restore_any_analysis');
    }

    /**
     * Determine whether the model can replicate.
     */
    public function replicate(Model $model, Analysis $analysis): bool
    {
        return $model->can('replicate_analysis');
    }

    /**
     * Determine whether the model can reorder.
     */
    public function reorder(Model $model): bool
    {
        return $model->can('reorder_analysis');
    }
}
