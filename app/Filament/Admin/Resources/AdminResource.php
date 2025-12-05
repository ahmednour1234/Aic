<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Components\TextInput;
use App\Filament\Resources\AdminResource\Pages;
use App\Filament\Resources\AdminResource\RelationManagers;
use App\Models\Admin;
use App\Models\Branch\Branch;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
class AdminResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Admin::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Users Management';
    public static function getNavigationGroup(): string
    {
        return __('Users Management');
    }
    protected static ?int $navigationSort = 1;
    public static function getNavigationLabel(): string
    {
        return __('Admins');
    }
    public static function getModelLabel(): string
    {
        return __('Admin');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Admins');
    }
    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::query(); // Respects soft deletes by default
        return (string) $query->count();
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\AdminResource\Widgets\AdminStatsWidget::class,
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
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Section::make(__('Basic Information'))
                            ->schema([
                                TextInput::make('first_name')
                                    ->label(__('First Name'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('last_name')
                                    ->label(__('Last Name'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('email')
                                    ->label(__('Email'))
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->whereNull('deleted_at'))
                                    ->maxLength(255),
                            ])
                            ->columns(2),
                        Forms\Components\Section::make(__('Security'))
                            ->schema([
                                Forms\Components\TextInput::make('password')
                                    ->label(__('Password'))
                                    ->password()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->minLength(8)
                                    ->dehydrated(fn ($state) => filled($state))
                                    ->hiddenOn('view')
                                    ->dehydrateStateUsing(fn ($state) => Hash::make($state)),
                                Forms\Components\TextInput::make('password_confirmation')
                                    ->label(__('Confirm Password'))
                                    ->password()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->same('password')
                                    ->hiddenOn('view')
                                    ->dehydrated(false),
                                Forms\Components\Select::make('status')
                                    ->label(__('Status'))
                                    ->native(false)
                                    ->options([
                                        'active' => __('Active'),
                                        'inactive' => __('Inactive'),
                                        'suspended' => __('Suspended'),
                                    ])
                                    ->default('active')
                                    ->required(),
                            ])
                            ->columns(2),
                        Forms\Components\Section::make(__('Access Control'))
                            ->schema([
                                Forms\Components\Toggle::make('is_super_admin')
                                    ->label(__('Super Admin'))
                                    ->helperText(__('Super admins have access to all clients and branches without restrictions'))
                                    ->reactive()
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        if ($state) {
                                            $set('clients', []);
                                            $set('branches', []);
                                        }
                                    }),
                                Forms\Components\Select::make('clients')
                                    ->label(__('Clients'))
                                    ->relationship('clients', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->reactive()
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('select_all_clients')
                                            ->label(__('Select All'))
                                            ->action(fn (Forms\Components\Select $component) => $component->state(array_keys($component->getOptions())))
                                    )
                                    ->helperText(__('Select clients this admin can access'))
                                    ->visible(fn (callable $get) => !$get('is_super_admin')),
                                Forms\Components\Select::make('branches')
                                    ->label(__('Branches'))
                                    ->relationship('branches')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                                    ->options(function (callable $get) {
                                        $clientIds = $get('clients');
                                        if ($clientIds) {
                                            return Branch::whereIn('client_id', $clientIds)
                                                ->where('status', 'active')
                                                ->get()
                                                ->pluck('name', 'id');
                                        }
                                        return [];
                                    })
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->getSearchResultsUsing(function (string $search) {
                                        return Branch::where('status', 'active')
                                            ->whereTranslationLike('name', "%{$search}%")
                                            ->get()
                                            ->pluck('name', 'id');
                                    })
                                    ->getOptionLabelUsing(fn ($value): ?string => Branch::find($value)?->name)
                                    ->reactive()
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('select_all_branches')
                                            ->label(__('Select All'))
                                            ->action(fn (Forms\Components\Select $component) => $component->state(array_keys($component->getOptions())))
                                    )
                                    ->required(fn (callable $get) => !$get('is_super_admin'))
                                    ->minItems(1)
                                    ->helperText(__('Select all branches or at least one'))
                                    ->visible(fn (callable $get) => !$get('is_super_admin') && !empty($get('clients'))),
                                Forms\Components\Select::make('forms')
                                    ->label(__('Forms'))
                                    ->relationship('forms')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getLocalizedTitle())
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->getSearchResultsUsing(function (string $search) {
                                        return \App\Models\Form::query()
                                            ->whereTranslationLike('title', "%{$search}%")
                                            ->get()
                                            ->mapWithKeys(fn ($form) => [$form->id => $form->getLocalizedTitle()]);
                                    })
                                    ->getOptionLabelUsing(fn ($value): ?string => \App\Models\Form::find($value)?->getLocalizedTitle())
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('select_all_forms')
                                            ->label(__('Select All'))
                                            ->action(fn (Forms\Components\Select $component) => $component->state(array_keys($component->getOptions())))
                                    )
                                    ->helperText(__('Select forms this admin can access. Leave empty to deny all forms.'))
                                    ->visible(fn (callable $get) => !$get('is_super_admin')),
                            ])
                            ->columns(1),
                        Forms\Components\Section::make(__('Roles'))
                            ->schema([
                                Forms\Components\CheckboxList::make('roles')
                                    ->label(__('Assign Roles'))
                                    ->relationship('roles', 'name')
                                    ->options(Role::where('guard_name', 'admin')->pluck('name', 'id'))
                                    ->descriptions(Role::where('guard_name', 'admin')->pluck('name', 'id'))
                                    ->disabled(fn ($record) => $record && auth('admin')->id() === $record->id)
                                    ->dehydrated(fn ($record) => !$record || auth('admin')->id() !== $record->id)
                                    ->helperText(fn ($record) => $record && auth('admin')->id() === $record->id ? __('You cannot modify your own roles') : null)
                                    ->columns(2)
                                    ->gridDirection('row'),
                                Forms\Components\Select::make('created_by')
                                    ->label(__('Created By'))
                                    ->relationship('createdBy', 'first_name')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name . ' ' . $record->last_name)
                                    ->disabled()
                                    ->nullable()
                                    ->native(false),
                                Forms\Components\Placeholder::make('created_at')
                                    ->label(__('Created At'))
                                    ->content(fn ($record): string => $record?->created_at ? $record->created_at->diffForHumans() : '-'),
                                Forms\Components\Placeholder::make('updated_at')
                                    ->label(__('Updated At'))
                                    ->content(fn ($record): string => $record?->updated_at ? $record->updated_at->diffForHumans() : '-'),
                            ])
                            ->columns(1),
                    ])
                    ->columnSpan(2),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Full Name'))
                    ->getStateUsing(fn (Admin $record): string => $record->first_name . ' ' . $record->last_name)
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'warning',
                        'suspended' => 'danger',
                    }),
                Tables\Columns\IconColumn::make('is_super_admin')
                    ->label(__('Super Admin'))
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-check')
                    ->falseIcon('heroicon-o-shield-exclamation')
                    ->trueColor('success')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label(__('Roles'))
                    ->badge()
                    ->color('info')
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->native(false)
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                        'suspended' => __('Suspended'),
                    ])
                    ->searchable(),
                Tables\Filters\SelectFilter::make('roles')
                    ->label(__('Role'))
                    ->relationship('roles', 'name')
                    ->native(false)
                    ->multiple()
                    ->searchable(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('view_audits')
                    ->label(__('Logs'))
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->modalHeading(fn ($record) => __('Audit Logs: :name', ['name' => $record->name]))
                    ->modalContent(fn ($record) => view('filament.components.livewire-wrapper', [
                        'component' => 'admin-audit-logs',
                        'params' => ['admin' => $record]
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalWidth('7xl')
                    ->slideOver(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->requiresConfirmation(),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->requiresConfirmation(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\BulkAction::make('update_status')
                        ->label(__('Update Status'))
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label(__('Status'))
                                ->native(false)
                                ->options([
                                    'active' => __('Active'),
                                    'inactive' => __('Inactive'),
                                    'suspended' => __('Suspended'),
                                ])
                                ->required(),
                        ])
                        ->action(function (array $data, $records) {
                            $records->each->update(['status' => $data['status']]);
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\AdminResource\Pages\ListAdmins::route('/'),
            'create' => \App\Filament\Admin\Resources\AdminResource\Pages\CreateAdmin::route('/create'),
            'view' => \App\Filament\Admin\Resources\AdminResource\Pages\ViewAdmin::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\AdminResource\Pages\EditAdmin::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['createdBy']);
    }
    public static function canDelete(Model $record): bool
    {
        return auth('admin')->id() !== $record->id;
    }
    public static function canDeleteAny(): bool
    {
        return true;
    }
}
