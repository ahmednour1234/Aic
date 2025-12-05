<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Resources\ManagerResource\Pages;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Manager\Manager;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
class ManagerResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Manager::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Clients Management';
    public static function getNavigationGroup(): string
    {
        return __('Clients Management');
    }
    protected static ?int $navigationSort = 5;
    public static function getNavigationLabel(): string
    {
        return __('Managers');
    }
    public static function getModelLabel(): string
    {
        return __('Manager');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Managers');
    }
    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::query(); // Respects soft deletes by default
        return (string) $query->count();
    }
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record?->name ?? null;
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\ManagerResource\Widgets\ManagerStatsWidget::class,
        ];
    }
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
                        Forms\Components\Section::make(__('Manager Information'))
                            ->columnSpan(1)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label(__('Name'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('email')
                                    ->label(__('Email'))
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->whereNull('deleted_at'))
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('password')
                                    ->label(__('Password'))
                                    ->password()
                                    ->required(fn (string $context): bool => $context === 'create')
                                    ->minLength(8)
                                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                    ->hiddenOn('view')
                                    ->dehydrated(fn ($state) => filled($state)),
                                Forms\Components\TextInput::make('password_confirmation')
                                    ->label(__('Confirm Password'))
                                    ->password()
                                    ->required(fn (string $context): bool => $context === 'create')
                                    ->hiddenOn('view')
                                    ->same('password')
                                    ->dehydrated(false),
                                Forms\Components\Textarea::make('notes')
                                    ->label(__('Notes'))
                                    ->nullable()
                                    ->rows(3),
                            ]),
                        Forms\Components\Section::make(__('Account & Relationships'))
                            ->columnSpan(1)
                            ->schema([
                                Forms\Components\Select::make('client_id')
                                    ->label(__('Client'))
                                    ->options(fn () => Client::where('status', 'active')->pluck('name', 'id'))
                                    ->required()
                                    ->searchable()
                                    ->native(false)
                                    ->reactive()
                                    ->afterStateUpdated(fn (callable $set) => $set('branches', [])),
                                Forms\Components\Select::make('branches')
                                    ->label(__('Branches'))
                                    ->multiple()
                                    ->required()
                                    ->minItems(1)
                                    ->relationship('branches')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                                    ->options(function (callable $get) {
                                        $clientId = $get('client_id');
                                        if (!$clientId) {
                                            return [];
                                        }
                                        return Branch::where('client_id', $clientId)
                                            ->where('status', 'active')
                                            ->get()
                                            ->pluck('name', 'id');
                                    })
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('select_all_branches')
                                            ->label(__('Select All'))
                                            ->action(fn (Forms\Components\Select $component) => $component->state(array_keys($component->getOptions())))
                                    )
                                    ->native(false)
                                    ->preload()
                                    ->helperText(__('Select all branches or at least one'))
                                    ->visible(fn (callable $get) => !empty($get('client_id'))),
                                Forms\Components\CheckboxList::make('roles')
                                    ->label(__('Roles'))
                                    ->relationship('roles', 'name', function ($query) {
                                        return $query->where('guard_name', 'manager');
                                    })
                                    ->columns(2)
                                    ->searchable()
                                    ->helperText(__('Select roles for this manager')),
                                Forms\Components\Select::make('status')
                                    ->label(__('Status'))
                                    ->options([
                                        'active' => __('Active'),
                                        'inactive' => __('Inactive'),
                                    ])
                                    ->required()
                                    ->native(false)
                                    ->default('active'),
                                Forms\Components\Select::make('created_by')
                                    ->label(__('Created By'))
                                    ->relationship('createdBy', 'first_name')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name . ' ' . $record->last_name)
                                    ->disabled()
                                    ->nullable()
                                    ->native(false),
                                Forms\Components\Placeholder::make('created_at')
                                    ->label(__('Created At'))
                                    ->content(fn ($record) => $record?->created_at?->diffForHumans() ?? '-'),
                                Forms\Components\Placeholder::make('updated_at')
                                    ->label(__('Updated At'))
                                    ->content(fn ($record) => $record?->updated_at?->diffForHumans() ?? '-'),
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label(__('Roles'))
                    ->badge()
                    ->separator(',')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('client_id')
                    ->label(__('Client'))
                    ->options(fn () => Client::where('status', 'active')->pluck('name', 'id'))
                    ->searchable()
                    ->native(false),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ])
                    ->searchable()
                    ->native(false),
                Tables\Filters\SelectFilter::make('roles')
                    ->label(__('Roles'))
                    ->multiple()
                    ->relationship('roles', 'name', function ($query) {
                        return $query->where('guard_name', 'manager');
                    })
                    ->searchable()
                    ->native(false),
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branches'))
                    ->multiple()
                    ->options(function () {
                        $tableFilters = request()->input('tableFilters', []);
                        $clientId = $tableFilters['client_id']['value'] ?? null;
                        
                        $query = Branch::where('status', 'active')
                            ->with('translations');
                        
                        if ($clientId) {
                            $query->where('client_id', $clientId);
                        } else {
                            $query->limit(100);
                        }
                        
                        return $query->get()
                            ->mapWithKeys(function ($branch) {
                                return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                            });
                    })
                    ->preload()
                    ->native(false),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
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
            'index' => \App\Filament\Admin\Resources\ManagerResource\Pages\ListManagers::route('/'),
            'create' => \App\Filament\Admin\Resources\ManagerResource\Pages\CreateManager::route('/create'),
            'view' => \App\Filament\Admin\Resources\ManagerResource\Pages\ViewManager::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\ManagerResource\Pages\EditManager::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['client', 'branches.translations', 'roles', 'createdBy'])
            ->withCount(['branches']);
        
        $admin = auth('admin')->user();
        if ($admin && $admin->is_super_admin) {
            return $query;
        }
        
        if ($admin) {
            // Eager load admin branches first
            $admin->load('branches');
            $branchIds = $admin->branches->pluck('id');
            
            $query->whereHas('branches', function ($q) use ($branchIds) {
                $q->whereIn('branches.id', $branchIds);
            });
        }
        
        return $query;
    }
}
