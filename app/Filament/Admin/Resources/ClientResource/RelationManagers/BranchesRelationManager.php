<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use App\Filament\Admin\Resources\BranchResource;
use App\Filament\Components\TextInput;
use App\Models\Branch\Branch;
use CactusGalaxy\FilamentAstrotomic\Forms\Components\TranslatableTabs;
use CactusGalaxy\FilamentAstrotomic\Resources\RelationManagers\Concerns\TranslatableRelationManager;
use CactusGalaxy\FilamentAstrotomic\TranslatableTab;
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
class BranchesRelationManager extends RelationManager
{
    use TranslatableRelationManager;
    protected static string $relationship = 'branches';
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static int $navigationSort = 1;
    public function isReadOnly(): bool
    {
        return false;
    }
    public function canCreate(): bool
    {
        return auth()->user()->can('create_branch');
    }
    public function canEdit($record): bool
    {
        return auth()->user()->can('update_branch');
    }
    public function canDelete($record): bool
    {
        return auth()->user()->can('delete_branch');
    }
    public function canDeleteAny(): bool
    {
        return auth()->user()->can('delete_any_branch');
    }
    public function canView($record): bool
    {
        return auth()->user()->can('view_branch');
    }
    public function form(Form $form): Form
    {
        return $form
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
                                        $query = Branch::where('client_id', $clientId)
                                            ->whereHas('translations', function ($q) use ($value, $locale) {
                                                $q->where('locale', $locale)->where('name', $value);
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
                    ->columnSpan('full'),
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('map_link')
                            ->label(__('Map Link'))
                            ->url()
                            ->nullable()
                            ->maxLength(255),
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
                            ->options([
                                'active' => __('Active'),
                                'inactive' => __('Inactive'),
                            ])
                            ->required()
                            ->native(false)
                            ->default('active'),
                    ])
                    ->columnSpan('full'),
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'createdBy']))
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
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('latitude')
                    ->label(__('Latitude'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('longitude')
                    ->label(__('Longitude'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('map_link')
                    ->label(__('Map Link'))
                    ->limit(30)
                    ->url(fn ($record) => $record->map_link)
                    ->openUrlInNewTab(),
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
            ])
            ->headerActions([
                CreateAction::make()
                    ->modalHeading(__('Create Branch'))
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['client_id'] = $this->ownerRecord->id;
                        return $data;
                    }),
            ])
            ->actions([
                ViewAction::make()
                    ->mutateRecordDataUsing(function (Branch $record, array $data) {
                        return BranchResource::mutateTranslatableData($record, $data);
                    }),
                EditAction::make()
                    ->mutateRecordDataUsing(function (Branch $record, array $data) {
                        return BranchResource::mutateTranslatableData($record, $data);
                    })
                    ->mutateFormDataUsing(function (Branch $record, array $data) {
                        $record->unsetRelation('translation');
                        return $data;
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
