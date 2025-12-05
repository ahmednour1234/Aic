<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Components\TextInput;
use App\Filament\Resources\BranchResource\Pages;
use App\Models\Branch\Branch;
use App\Models\Client;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use CactusGalaxy\FilamentAstrotomic\Forms\Components\TranslatableTabs;
use CactusGalaxy\FilamentAstrotomic\Resources\Concerns\ResourceTranslatable;
use CactusGalaxy\FilamentAstrotomic\TranslatableTab;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
class BranchResource extends Resource implements HasShieldPermissions
{
    use ResourceTranslatable;
    protected static ?string $model = Branch::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Clients Management';
    public static function getNavigationGroup(): string
    {
        return __('Clients Management');
    }
    protected static ?int $navigationSort = 4;
    public static function getNavigationLabel(): string
    {
        return __('Branches');
    }
    public static function getModelLabel(): string
    {
        return __('Branch');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Branches');
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\BranchResource\Widgets\BranchStatsWidget::class,
        ];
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
                Forms\Components\Grid::make()->schema([
                    Forms\Components\Section::make(__('Branch Information'))
                        ->schema([
                            TranslatableTabs::make()
                                ->localeTabSchema(fn (TranslatableTab $tab) => [
                                    TextInput::make($tab->makeName('name'))
                                        ->label(__('Name'))
                                        ->required()
                                        ->maxLength(255)
                                        ->rules([
                                            function ($get, $record) use ($tab) {
                                                return function ($attribute, $value, $fail) use ($get, $record, $tab) {
                                                    $clientId = $get('client_id');
                                                    $locale = $tab->getLocale();
                                                    if (!$clientId) return;
                                                    $query = \App\Models\Branch\Branch::where('client_id', $clientId)
                                                        ->whereHas('translations', function ($q) use ($value, $locale) {
                                                            $q->where('locale', $locale)
                                                              ->where('name', $value);
                                                        });
                                                    if ($record) {
                                                        $query->where('id', '!=', $record->id);
                                                    }
                                                    if ($query->exists()) {
                                                        $fail(__('This branch name already exists for this client.'));
                                                    }
                                                };
                                            }
                                        ]),
                                    Forms\Components\Textarea::make($tab->makeName('description'))
                                        ->label(__('Description'))
                                        ->nullable()
                                        ->rows(3),
                                    Forms\Components\Textarea::make($tab->makeName('notes'))
                                        ->label(__('Notes'))
                                        ->nullable()
                                        ->rows(3),
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columnSpan(1),
                    Forms\Components\Section::make(__('Client & Location'))
                        ->schema([
                            Forms\Components\Select::make('client_id')
                                ->label(__('Client'))
                                ->options(fn () => Client::where('status', 'active')->pluck('name', 'id'))
                                ->required()
                                ->native(false)
                                ->searchable()
                                ->preload(),
                            Forms\Components\TextInput::make('map_link')
                                ->label(__('Map Link'))
                                ->url()
                                ->nullable(),
                            Forms\Components\TextInput::make('latitude')
                                ->label(__('Latitude'))
                                ->numeric()
                                ->step(0.00000001)
                                ->minValue(-90)
                                ->maxValue(90)
                                ->nullable(),
                            Forms\Components\TextInput::make('longitude')
                                ->label(__('Longitude'))
                                ->numeric()
                                ->step(0.00000001)
                                ->minValue(-180)
                                ->maxValue(180)
                                ->nullable(),
                            Forms\Components\Select::make('status')
                                ->label(__('Status'))
                                ->native(false)
                                ->options([
                                    'active' => __('Active'),
                                    'inactive' => __('Inactive'),
                                ])
                                ->default('active')
                                ->required(),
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
                        ->columnSpan(1),
                ])
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Branch Name'))
                    ->getStateUsing(fn ($record) => $record?->name ?? '-')
                    ->searchable(query: function ($query, $search) {
                        return $query->whereTranslationLike('name', "%{$search}%");
                    })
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
                    ->getStateUsing(fn ($record) => $record?->notes ?? '-')
                    ->limit(50)
                    ->searchable(query: function ($query, $search) {
                        return $query->whereTranslationLike('notes', "%{$search}%");
                    })
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->wrap(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('client_id')
                    ->label(__('Client'))
                    ->relationship('client', 'name', fn ($query) => $query->where('status', 'active'))
                    ->native(false)
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->native(false)
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ])
                    ->searchable(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\BranchResource\Pages\ListBranches::route('/'),
            'create' => \App\Filament\Admin\Resources\BranchResource\Pages\CreateBranch::route('/create'),
            'view' => \App\Filament\Admin\Resources\BranchResource\Pages\ViewBranch::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\BranchResource\Pages\EditBranch::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['translations', 'client', 'createdBy']);
        return $query;
    }
}
