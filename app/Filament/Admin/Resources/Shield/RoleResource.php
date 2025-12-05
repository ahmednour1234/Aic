<?php
namespace App\Filament\Admin\Resources\Shield;
use App\Filament\Components\TextInput;
use App\Filament\Resources\Shield\RoleResource\Pages;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Forms;
use Filament\Forms\Components\Component;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
class RoleResource extends Resource implements HasShieldPermissions
{
    protected static ?string $recordTitleAttribute = 'name';
    protected static $permissionsCollection;
    public static function getPermissionPrefixes(): array
    {
        return [
            'view',
            'view_any',
            'create',
            'update',
            'delete',
            'delete_any',
        ];
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make()
                    ->schema([
                        Forms\Components\Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('filament-shield::filament-shield.field.name'))
                                    ->unique(ignoreRecord: true)
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Select::make('guard_name')
                                    ->label(__('filament-shield::filament-shield.field.guard_name'))
                                    ->options([
                                        'admin' => 'Admin',
                                        'manager' => 'Manager',
                                    ])
                                    ->required()
                                    ->reactive()
                                    ->native(false)
                                    ->default(Utils::getFilamentAuthGuard()),
                                \BezhanSalleh\FilamentShield\Forms\ShieldSelectAllToggle::make('select_all')
                                    ->onIcon('heroicon-s-shield-check')
                                    ->offIcon('heroicon-s-shield-exclamation')
                                    ->label(__('filament-shield::filament-shield.field.select_all.name'))
                                    ->helperText(fn (): HtmlString => new HtmlString(__('filament-shield::filament-shield.field.select_all.message')))
                                    ->dehydrated(fn ($state): bool => $state),
                            ])
                            ->columns([
                                'sm' => 2,
                                'lg' => 3,
                            ]),
                    ]),
                Forms\Components\Tabs::make('Permissions')
                    ->contained()
                    ->tabs(function ($get) {
                        $guard = $get('guard_name') ?: Utils::getFilamentAuthGuard();
                        return [
                            Forms\Components\Tabs\Tab::make(__('filament-shield::filament-shield.resources'))
                                ->visible(fn (): bool => (bool) Utils::isResourceEntityEnabled())
                                ->badge(function () use ($guard) {
                                    // Get resources directly from the panel
                                    $panelId = $guard === 'admin' ? 'admin' : 'client';
                                    $panel = \Filament\Facades\Filament::getPanel($panelId);
                                    $panelResources = $panel->getResources();
                                    
                                    return collect($panelResources)
                                        ->filter(fn($fqcn) => is_subclass_of($fqcn, \BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions::class))
                                        ->map(function ($fqcn) {
                                            $prefixes = Utils::getResourcePermissionPrefixes($fqcn);
                                            return count($prefixes);
                                        })
                                        ->sum();
                                })
                                ->schema(function () use ($guard) {
                                    // Get resources directly from the panel instead of Shield's cache
                                    // This ensures we get the correct resources with their actual permissions
                                    $panelId = $guard === 'admin' ? 'admin' : 'client';
                                    $panel = \Filament\Facades\Filament::getPanel($panelId);
                                    $panelResources = $panel->getResources();
                                    
                                    $resources = collect($panelResources)
                                        ->filter(fn($fqcn) => is_subclass_of($fqcn, \BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions::class))
                                        ->map(function($fqcn) {
                                            $parts = explode('\\', $fqcn);
                                            $resourceName = end($parts);
                                            $resourceSlug = Str::kebab(Str::replaceLast('Resource', '', $resourceName));
                                            return [
                                                'fqcn' => $fqcn,
                                                'resource' => $resourceSlug,
                                            ];
                                        })
                                        ->values();

                                    return [
                                        Forms\Components\Grid::make()
                                            ->schema($resources->map(function ($entity) use ($guard) {
                                                $fqcn = $entity['fqcn'];
                                                // Get permission prefixes from the resource
                                                // This respects custom permissions like lock/unlock
                                                $prefixes = Utils::getResourcePermissionPrefixes($fqcn);
                                                
                                                // For manager guard, restrict to view permissions only
                                                if ($guard === 'manager') {
                                                    $prefixes = array_intersect($prefixes, ['view', 'view_any']);
                                                }

                                                $options = collect($prefixes)->flatMap(fn ($p) => [
                                                    $p . '_' . $entity['resource'] => FilamentShield::getLocalizedResourcePermissionLabel($p),
                                                ])->toArray();

                                                return Forms\Components\Section::make(FilamentShield::getLocalizedResourceLabel($fqcn))
                                                    ->description(new HtmlString('<span style="word-break: break-word;">' . Utils::showModelPath($fqcn) . '</span>'))
                                                    ->compact()
                                                    ->schema([
                                                        static::getCheckboxListFormComponent($entity['resource'], $options),
                                                    ])
                                                    ->columnSpan(FilamentShieldPlugin::get()->getSectionColumnSpan())
                                                    ->collapsible();
                                            })->values()->all())
                                            ->columns(FilamentShieldPlugin::get()->getGridColumns()),
                                    ];
                                }),
                            static::getTabFormComponentForPage(),
                            static::getTabFormComponentForWidget(),
                            static::getTabFormComponentForCustomPermissions(),
                        ];
                    })
                    ->columnSpan('full'),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.name'))
                    ->formatStateUsing(fn ($state): string => Str::headline($state))
                    ->colors(['primary'])
                    ->searchable(),
                Tables\Columns\TextColumn::make('guard_name')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.guard_name')),
                Tables\Columns\TextColumn::make('permissions_count')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.permissions'))
                    ->counts('permissions')
                    ->colors(['success']),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('filament-shield::filament-shield.column.updated_at'))
                    ->dateTime(),
            ])
            ->query(function (Role $query){
                return $query->whereNotIn('name', ['super_admin']);
            })
            ->filters([
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\Shield\RoleResource\Pages\ListRoles::route('/'),
            'create' => \App\Filament\Admin\Resources\Shield\RoleResource\Pages\CreateRole::route('/create'),
            'view' => \App\Filament\Admin\Resources\Shield\RoleResource\Pages\ViewRole::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\Shield\RoleResource\Pages\EditRole::route('/{record}/edit'),
        ];
    }
    public static function getModel(): string
    {
        return Utils::getRoleModel();
    }
    public static function getModelLabel(): string
    {
        return __('filament-shield::filament-shield.resource.label.role');
    }
    public static function getPluralModelLabel(): string
    {
        return __('filament-shield::filament-shield.resource.label.roles');
    }
    public static function shouldRegisterNavigation(): bool
    {
        return Utils::isResourceNavigationRegistered();
    }
    public static function getNavigationGroup(): ?string
    {
        return __("Users Management");
    }
    public static function getNavigationLabel(): string
    {
        return __('filament-shield::filament-shield.nav.role.label');
    }
    public static function getNavigationIcon(): string
    {
        return __('filament-shield::filament-shield.nav.role.icon');
    }
    public static function getNavigationSort(): ?int
    {
        return Utils::getResourceNavigationSort();
    }
    public static function getSlug(): string
    {
        return Utils::getResourceSlug();
    }
    public static function getNavigationBadge(): ?string
    {
        return Utils::isResourceNavigationBadgeEnabled()
            ? static::getModel()::count()
            : null;
    }
    public static function isScopedToTenant(): bool
    {
        return Utils::isScopedToTenant();
    }
    public static function canGloballySearch(): bool
    {
        return Utils::isResourceGloballySearchable() && count(static::getGloballySearchableAttributes()) && static::canViewAny();
    }
    public static function getResourceEntitiesSchema(): ?array
    {
        static::$permissionsCollection = static::$permissionsCollection ?: Utils::getPermissionModel()::all();
        return collect(FilamentShield::getResources())
            ->sortKeys()
            ->map(function ($entity) {
                return Forms\Components\Section::make(FilamentShield::getLocalizedResourceLabel($entity['fqcn']))
                    ->description(fn () => new HtmlString('<span style="word-break: break-word;">' . Utils::showModelPath($entity['fqcn']) . '</span>'))
                    ->compact()
                    ->schema([
                        static::getCheckBoxListComponentForResource($entity),
                    ])
                    ->columnSpan(FilamentShieldPlugin::get()->getSectionColumnSpan())
                    ->collapsible();
            })
            ->toArray();
    }
    public static function getResourceTabBadgeCount(): ?int
    {
        return collect(FilamentShield::getResources())
            ->map(fn ($resource) => count(static::getResourcePermissionOptions($resource)))
            ->sum();
    }
    public static function getResourcePermissionOptions(array $entity): array
    {
        return collect(Utils::getResourcePermissionPrefixes($entity['fqcn']))
            ->flatMap(fn ($permission) => [
                $permission . '_' . $entity['resource'] => FilamentShield::getLocalizedResourcePermissionLabel($permission),
            ])
            ->toArray();
    }
    public static function setPermissionStateForRecordPermissions(Component $component, string $operation, array $permissions, ?Model $record): void
    {
        if (in_array($operation, ['edit', 'view'])) {
            if (blank($record)) {
                return;
            }
            if ($component->isVisible() && count($permissions) > 0) {
                $component->state(
                    collect($permissions)
                        ->filter(fn ($value, $key) => $record->checkPermissionTo($key))
                        ->keys()
                        ->toArray()
                );
            }
        }
    }
    public static function getPageOptions(): array
    {
        return collect(FilamentShield::getPages())
            ->flatMap(fn ($page) => [
                $page['permission'] => FilamentShield::getLocalizedPageLabel($page['class']),
            ])
            ->toArray();
    }
    public static function getWidgetOptions(): array
    {
        return collect(FilamentShield::getWidgets())
            ->flatMap(fn ($widget) => [
                $widget['permission'] => FilamentShield::getLocalizedWidgetLabel($widget['class']),
            ])
            ->toArray();
    }
    public static function getCustomPermissionOptions(): array
    {
        return collect(static::getCustomEntities())
            ->flatMap(fn ($customPermission) => [
                $customPermission => str($customPermission)->headline()->toString(),
            ])
            ->toArray();
    }
    protected static function getCustomEntities(): ?Collection
    {
        // Ensure permissions collection is initialized to avoid null access
        static::$permissionsCollection = static::$permissionsCollection ?: Utils::getPermissionModel()::all();

        $resourcePermissions = collect();
        collect(FilamentShield::getResources())->each(function ($entity) use ($resourcePermissions) {
            collect(Utils::getResourcePermissionPrefixes($entity['fqcn']))->map(function ($permission) use ($resourcePermissions, $entity) {
                $resourcePermissions->push((string) Str::of($permission . '_' . $entity['resource']));
            });
        });
        $entitiesPermissions = $resourcePermissions
            ->merge(collect(FilamentShield::getPages())->map(fn ($page) => $page['permission'])->values())
            ->merge(collect(FilamentShield::getWidgets())->map(fn ($widget) => $widget['permission'])->values())
            ->values();
        return static::$permissionsCollection->whereNotIn('name', $entitiesPermissions)->pluck('name');
    }
    public static function getCheckBoxListComponentForResource(array $entity): Component
    {
        $permissionsArray = static::getResourcePermissionOptions($entity);
        return static::getCheckboxListFormComponent($entity['resource'], $permissionsArray);
    }
    public static function getTabFormComponentForPage(): Component
    {
        $options = static::getPageOptions();
        $count = count($options);
        return Forms\Components\Tabs\Tab::make(__('filament-shield::filament-shield.pages'))
            ->visible(fn (): bool => (bool) Utils::isPageEntityEnabled() && $count > 0)
            ->badge($count)
            ->schema([
                static::getCheckboxListFormComponent('pages_tab', $options),
            ]);
    }
    public static function getTabFormComponentForWidget(): Component
    {
        $options = static::getWidgetOptions();
        $count = count($options);
        return Forms\Components\Tabs\Tab::make(__('filament-shield::filament-shield.widgets'))
            ->visible(fn (): bool => (bool) Utils::isWidgetEntityEnabled() && $count > 0)
            ->badge($count)
            ->schema([
                static::getCheckboxListFormComponent('widgets_tab', $options),
            ]);
    }
    public static function getTabFormComponentForCustomPermissions(): Component
    {
        $options = static::getCustomPermissionOptions();
        $count = count($options);
        return Forms\Components\Tabs\Tab::make(__('filament-shield::filament-shield.custom'))
            ->visible(fn (): bool => (bool) Utils::isCustomPermissionEntityEnabled() && $count > 0)
            ->badge($count)
            ->schema([
                static::getCheckboxListFormComponent('custom_permissions', $options),
            ]);
    }
    public static function getCheckboxListFormComponent(string $name, array $options): Component
    {
        return Forms\Components\CheckboxList::make($name)
            ->label('')
            ->options(fn (): array => $options)
            ->searchable()
            ->afterStateHydrated(
                fn (Component $component, string $operation, ?Model $record) => static::setPermissionStateForRecordPermissions(
                    component: $component,
                    operation: $operation,
                    permissions: $options,
                    record: $record
                )
            )
            ->dehydrated(fn ($state) => ! blank($state))
            ->bulkToggleable()
            ->gridDirection('row')
            ->columns(FilamentShieldPlugin::get()->getCheckboxListColumns())
            ->columnSpan(FilamentShieldPlugin::get()->getCheckboxListColumnSpan());
    }
}
