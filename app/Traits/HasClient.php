<?php
namespace App\Traits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
trait HasClient
{
    protected static function bootHasClient(): void
    {
        static::addGlobalScope('client_scope', function (Builder $builder) {
            $clientIds = static::getAccessibleClientIdsInternal();
            if ($clientIds === null) {
                return; // Super admin, no restrictions
            }
            if (empty($clientIds)) {
                $builder->whereRaw('1 = 0');
                return;
            }
            $model = $builder->getModel();
            if ($model instanceof \App\Models\Client) {
                $builder->whereIn('clients.id', $clientIds);
                return;
            }
            if (in_array('client_id', $model->getFillable())) {
                $builder->whereIn('client_id', $clientIds);
                return;
            }
            if (method_exists($model, 'clients')) {
                $builder->whereHas('clients', fn($q) => $q->whereIn('clients.id', $clientIds));
            }
        });
    }
    private static function getAccessibleClientIdsInternal(): ?array
    {
        if (Auth::guard('admin')->check()) {
            $admin = Auth::guard('admin')->user();
            if ($admin->is_super_admin) {
                return null;
            }
            return Cache::remember("accessible_clients_admin_{$admin->id}", 300, function () use ($admin) {
                return DB::table('admin_client')
                    ->where('admin_id', $admin->id)
                    ->pluck('client_id')
                    ->toArray();
            });
        }
        if (Auth::guard('manager')->check()) {
            $manager = Auth::guard('manager')->user();
            return Cache::remember("accessible_clients_manager_{$manager->id}", 300, function () use ($manager) {
                return DB::table('branch_manager')
                    ->join('branches', 'branch_manager.branch_id', '=', 'branches.id')
                    ->where('manager_id', $manager->id)
                    ->pluck('branches.client_id')
                    ->unique()
                    ->toArray();
            });
        }
        return [];
    }
}
