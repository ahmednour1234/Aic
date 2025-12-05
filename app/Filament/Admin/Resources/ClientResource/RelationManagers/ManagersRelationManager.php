<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use App\Filament\Components\TextInput;
use App\Models\Branch\Branch;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ManagersRelationManager extends RelationManager
{
    protected static string $relationship = 'managers';
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static int $navigationSort = 2;
    public function isReadOnly(): bool
    {
        return false;
    }
    public function canCreate(): bool
    {
        return auth()->user()->can('create_manager');
    }
    public function canEdit($record): bool
    {
        return auth()->user()->can('update_manager');
    }
    public function canDelete($record): bool
    {
        return auth()->user()->can('delete_manager');
    }
    public function canDeleteAny(): bool
    {
        return auth()->user()->can('delete_any_manager');
    }
    public function canView($record): bool
    {
        return auth()->user()->can('view_manager');
    }
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->nullable()
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpan('full'),
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->whereNull('deleted_at'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label(__('Password'))
                            ->password()
                            ->required(fn ($record) => !$record)
                            ->minLength(8)
                            ->dehydrated(fn ($state) => filled($state)),
                        Forms\Components\Select::make('branches')
                            ->label(__('Branches'))
                            ->multiple()
                            ->required()
                            ->options(function (callable $get) {
                                $clientId = $get('client_id');
                                if (!$clientId) {
                                    return [];
                                }
                                return Branch::where('client_id', $clientId)
                                    ->where('status', 'active')
                                    ->with('translations')
                                    ->get()
                                    ->pluck('name', 'id');
                            })
                            ->searchable()
                            ->hintAction(
                                Forms\Components\Actions\Action::make('select_all_branches')
                                    ->label(__('Select All'))
                                    ->action(fn (Forms\Components\Select $component) => $component->state(array_keys($component->getOptions())))
                            )
                            ->native(false)
                            ->preload(),
                        Forms\Components\Select::make('status')
                            ->label(__('Status'))
                            ->options([
                                'active' => __('Active'),
                                'inactive' => __('Inactive'),
                            ])
                            ->required()
                            ->native(false)
                            ->default('active'),
                        Forms\Components\CheckboxList::make('roles')
                            ->label(__('Roles'))
                            ->relationship('roles', 'name', function ($query) {
                                return $query->where('guard_name', 'manager');
                            })
                            ->columns(2)
                            ->searchable()
                            ->helperText(__('Select roles for this manager')),
                    ])
                    ->columnSpan('full'),
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'branches.translations',
                'roles',
                'createdBy'
            ])->withCount('branches'))
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->getStateUsing(fn ($record) => $record?->name ?? '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('translations', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('username')
                    ->label(__('Username'))
                    ->searchable()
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
                        'inactive' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label(__('Roles'))
                    ->badge()
                    ->separator(',')
                    ->searchable(),
                Tables\Columns\TextColumn::make('branches_count')
                    ->label(__('Branches'))
                    ->counts('branches')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ])
                    ->native(false),
                Tables\Filters\SelectFilter::make('roles')
                    ->label(__('Roles'))
                    ->multiple()
                    ->relationship('roles', 'name', function ($query) {
                        return $query->where('guard_name', 'manager');
                    })
                    ->native(false),
            ])
            ->headerActions([
                CreateAction::make()
                    ->modalHeading(__('Create Manager'))
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['client_id'] = $this->ownerRecord->id;
                        return $data;
                    })
                    ->after(function ($record, array $data) {
                        if (isset($data['branches'])) {
                            $record->branches()->sync($data['branches']);
                        }
                    }),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->after(function ($record, array $data) {
                        if (isset($data['branches'])) {
                            $record->branches()->sync($data['branches']);
                        }
                    }),
                DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
