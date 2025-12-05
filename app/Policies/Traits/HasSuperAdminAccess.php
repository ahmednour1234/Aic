<?php
namespace App\Policies\Traits;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
trait HasSuperAdminAccess
{
    protected function isSuperAdmin(Model $model): bool
    {
        // Only check for super admin if the model is an Admin
        if ($model instanceof Admin) {
            return $model->is_super_admin ?? false;
        }
        // For other models (like Manager), never treat as super admin
        // This allows normal permission checks to proceed
        return false;
    }
    protected function hasPermissionOrSuperAdmin(Model $model, string $permission): bool
    {
        return $this->isSuperAdmin($model) || $model->can($permission);
    }
    protected function hasAnyPermissionOrSuperAdmin(Model $model, array $permissions): bool
    {
        if ($this->isSuperAdmin($model)) {
            return true;
        }
        foreach ($permissions as $permission) {
            if ($model->can($permission)) {
                return true;
            }
        }
        return false;
    }
}






