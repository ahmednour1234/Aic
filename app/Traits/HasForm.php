<?php
namespace App\Traits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
trait HasForm
{
    protected static function bootHasForm(): void
    {
        static::addGlobalScope('form_scope', function (Builder $builder) {
            $formIds = static::getAccessibleFormIdsInternal();
            if ($formIds === null) {
                return; // Super admin, no restrictions
            }
            if (empty($formIds)) {
                $builder->whereRaw('1 = 0');
                return;
            }
            $model = $builder->getModel();
            if ($model instanceof \App\Models\Form) {
                $builder->whereIn('forms.id', $formIds);
                return;
            }
            if (in_array('form_id', $model->getFillable())) {
                $builder->whereIn('form_id', $formIds);
            }
        });
    }
    private static function getAccessibleFormIdsInternal(): ?array
    {
        if (!Auth::guard('admin')->check()) {
            return null;
        }
        $admin = Auth::guard('admin')->user();
        if ($admin->is_super_admin) {
            return null; // No restrictions
        }
        return Cache::remember("accessible_forms_admin_{$admin->id}", 300, function () use ($admin) {
            return DB::table('admin_form')
                ->where('admin_id', $admin->id)
                ->pluck('form_id')
                ->toArray();
        });
    }
}
