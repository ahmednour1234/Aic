<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Components\TextInput;
use App\Filament\Resources\ClientResource\Pages;
use App\Filament\Resources\ClientResource\RelationManagers;
use App\Models\Client;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Components\Tables\CuratorColumn;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
class ClientResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Client::class;
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'Clients Management';
    public static function getNavigationGroup(): string
    {
        return __('Clients Management');
    }
    protected static ?int $navigationSort = 3;
    public static function getNavigationLabel(): string
    {
        return __('Clients');
    }
    public static function getModelLabel(): string
    {
        return __('Client');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Clients');
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\ClientResource\Widgets\ClientStatsWidget::class,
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
    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::query(); // Respects soft deletes by default
        return (string) $query->count();
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Section::make(__('Basic Information'))
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('Name'))
                                    ->required()
                                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->whereNull('deleted_at'))
                                    ->maxLength(255),
                                CuratorPicker::make('logo')
                                    ->label(__('Logo'))
                                    ->buttonLabel(__('Select Logo'))
                                    ->size('md')
                                    ->constrained(true)
                                    ->maxSize(2048)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->nullable(),
                            ])
                            ->columnSpan(1)
                            ->columns(1),
                        Forms\Components\Section::make(__('Details'))
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label(__('Status'))
                                    ->native(false)
                                    ->options([
                                        'active' => __('Active'),
                                        'inactive' => __('Inactive'),
                                    ])
                                    ->default('active')
                                    ->required(),
                                Forms\Components\Toggle::make('has_recommendation')
                                    ->label(__('Recommendation'))
                                    ->default(false),
                                Forms\Components\TextInput::make('auto_lock_after')
                                    ->label(__('Auto-Lock After (Hours)'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(720)
                                    ->suffix(__('hours'))
                                    ->helperText(__('Submissions will be automatically locked after this many hours from submission time'))
                                    ->nullable(),
                                Forms\Components\Textarea::make('notes')
                                    ->label(__('Notes'))
                                    ->nullable()
                                    ->rows(4),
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
                            ->columnSpan(1)
                            ->columns(1),
                    ])
                    ->columnSpan(2),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                CuratorColumn::make('logo')
                    ->label(__('Logo'))
                    ->size(40)
                    ->circular(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('notes')
                    ->label(__('Notes'))
                    ->limit(50)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->wrap(),
                Tables\Columns\IconColumn::make('has_recommendation')
                    ->label(__('Recommendation'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->native(false)
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ])
                    ->searchable(),
                Tables\Filters\TernaryFilter::make('has_recommendation')
                    ->label(__('Recommendation'))
                    ->native(false)
                    ->boolean(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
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
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
    public static function getRelations(): array
    {
        return [
            \App\Filament\Admin\Resources\ClientResource\RelationManagers\BranchesRelationManager::class,
            \App\Filament\Admin\Resources\ClientResource\RelationManagers\ManagersRelationManager::class,
            \App\Filament\Admin\Resources\ClientResource\RelationManagers\AnalysesRelationManager::class,
            \App\Filament\Admin\Resources\ClientResource\RelationManagers\VisitsRelationManager::class,
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\ClientResource\Pages\ListClients::route('/'),
            'create' => \App\Filament\Admin\Resources\ClientResource\Pages\CreateClient::route('/create'),
            'view' => \App\Filament\Admin\Resources\ClientResource\Pages\ViewClient::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\ClientResource\Pages\EditClient::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['createdBy', 'logo'])
            ->withCount(['branches', 'managers']);
        return $query;
    }
}
