<?php
namespace App\Traits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
trait HasBranch
{
    protected static function bootHasBranch(): void
    {
        static::addGlobalScope('branch_scope', function (Builder $builder) {
            $branchIds = static::getAccessibleBranchIdsInternal();
            if ($branchIds === null) {
                return; // Super admin, no restrictions
            }
            if (empty($branchIds)) {
                $builder->whereRaw('1 = 0');
                return;
            }
            $model = $builder->getModel();
            if ($model instanceof \App\Models\Branch\Branch) {
                $builder->whereIn('branches.id', $branchIds);
                return;
            }
            if (in_array('branch_id', $model->getFillable())) {
                $builder->whereIn('branch_id', $branchIds);
                return;
            }
            if (method_exists($model, 'branches')) {
                $builder->whereHas('branches', fn($q) => $q->whereIn('branches.id', $branchIds));
            }
        });
    }
    private static function getAccessibleBranchIdsInternal(): ?array
    {
        if (Auth::guard('admin')->check()) {
            $admin = Auth::guard('admin')->user();
            if ($admin->is_super_admin) {
                return null;
            }
            return Cache::remember("accessible_branches_admin_{$admin->id}", 300, function () use ($admin) {
                return DB::table('admin_branch')
                    ->where('admin_id', $admin->id)
                    ->pluck('branch_id')
                    ->toArray();
            });
        }
        if (Auth::guard('manager')->check()) {
            $manager = Auth::guard('manager')->user();
            return Cache::remember("accessible_branches_manager_{$manager->id}", 300, function () use ($manager) {
                return DB::table('branch_manager')
                    ->where('manager_id', $manager->id)
                    ->pluck('branch_id')
                    ->toArray();
            });
        }
        return [];
    }
}
