<?php
namespace App\Filament\Admin\Resources\Shield\RoleResource\Pages;
use App\Filament\Admin\Resources\Shield\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;
    public Collection $permissions;
    protected function afterCreate(): void
    {
        $permissionModels = collect();
        $this->permissions->each(function ($permission) use ($permissionModels) {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $this->data['guard_name'],
            ]));
        });
        $this->record->syncPermissions($permissionModels);
    }
}
