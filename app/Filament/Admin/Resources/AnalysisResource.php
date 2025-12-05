<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Resources\AnalysisResource\Pages;
use App\Models\Analysis;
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
class AnalysisResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Analysis::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Lab Analysis';
    protected static ?string $modelLabel = 'Lab Analysis';
    public static function getNavigationLabel(): string
    {
        return __('Lab Analysis');
    }
    protected static ?string $pluralModelLabel = 'Lab Analysis';
    protected static ?string $navigationGroup = 'Clients Management';
    public static function getNavigationGroup(): string
    {
        return __('Clients Management');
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
                Forms\Components\Section::make('Analysis Information')
                    ->schema([
                        Forms\Components\Select::make('client_id')
                            ->label(__('Client'))
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn (callable $set) => $set('branch_id', null)),
                        Forms\Components\Select::make('branch_id')
                            ->label(__('Branch'))
                            ->options(function (callable $get) {
                                $clientId = $get('client_id');
                                if (!$clientId) {
                                    return [];
                                }
                                return \App\Models\Branch\Branch::where('client_id', $clientId)
                                    ->get()
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn (callable $get) => $get('client_id')),
                        Forms\Components\DatePicker::make('date_of_submission')
                            ->label(__('Date of Submission'))
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Select::make('type_of_analysis')
                            ->label(__('Type of Analysis'))
                            ->options([
                                'chemical' => __('Chemical'),
                                'micro' => __('Micro'),
                            ])
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('type_of_sample')
                            ->label(__('Type of Sample'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('no_of_samples')
                            ->label(__('Number of Samples'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1),
                        Forms\Components\TextInput::make('lab_name')
                            ->label(__('Lab Name'))
                            ->required()
                            ->maxLength(255),
                        CuratorPicker::make('attachment')
                            ->label(__('Attachment'))
                            ->acceptedFileTypes(['application/pdf', 'image/*', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                            ->maxSize(10240), // 10MB
                    ])
                    ->columns(2),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label(__('Branch'))
                    ->getStateUsing(fn ($record) => $record->branch->name)
                    ->sortable()
                    ->searchable(query: function ($query, $search) {
                        return $query->whereHas('branch', function ($q) use ($search) {
                            $q->whereHas('translations', function ($tq) use ($search) {
                                $tq->where('name', 'like', "%{$search}%");
                            });
                        });
                    }),
                Tables\Columns\TextColumn::make('date_of_submission')
                    ->label(__('Date of Submission'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('type_of_analysis')
                    ->label(__('Type'))
                    ->colors([
                        'primary' => 'chemical',
                        'success' => 'micro',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'chemical' => __('Chemical'),
                        'micro' => __('Micro'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('type_of_sample')
                    ->label(__('Sample Type'))
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('no_of_samples')
                    ->label(__('Samples'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('lab_name')
                    ->label(__('Lab Name'))
                    ->searchable()
                    ->limit(30),
                CuratorColumn::make('attachment')
                    ->label(__('Attachment'))
                    ->size('sm'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('client_id')
                    ->label(__('Client'))
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branch'))
                    ->options(function () {
                        return \App\Models\Branch\Branch::with('translations')
                            ->get()
                            ->mapWithKeys(function ($branch) {
                                return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                            })
                            ->toArray();
                    })
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('type_of_analysis')
                    ->label(__('Type of Analysis'))
                    ->options([
                        'chemical' => __('Chemical'),
                        'micro' => __('Micro'),
                    ])
                    ->searchable()
                    ->native(false),
                Tables\Filters\Filter::make('date_of_submission')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label(__('From Date')),
                        Forms\Components\DatePicker::make('until')
                            ->label(__('Until Date')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date_of_submission', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date_of_submission', '<=', $date),
                            );
                    }),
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
            ])
            ->defaultSort('date_of_submission', 'desc');
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\AnalysisResource\Pages\ListAnalyses::route('/'),
            'create' => \App\Filament\Admin\Resources\AnalysisResource\Pages\CreateAnalysis::route('/create'),
            'view' => \App\Filament\Admin\Resources\AnalysisResource\Pages\ViewAnalysis::route('/{record}'),
            'edit' => \App\Filament\Admin\Resources\AnalysisResource\Pages\EditAnalysis::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['client', 'branch.translations', 'attachmentFile', 'createdBy']);
        return $query;
    }
    public static function getPermissionPrefixes(): array
    {
        return [
            'view',
            'view_any',
            'create',
            'update',
            'delete',
            'delete_any'
        ];
    }
}
