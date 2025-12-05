<?php
namespace App\Filament\Client\Resources;
use App\Models\Analysis;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
class LabAnalysisResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Analysis::class;
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?int $navigationSort = 2;
    public static function getNavigationLabel(): string
    {
        return __('Lab Analysis');
    }
    public static function getModelLabel(): string
    {
        return __('Lab Analysis');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Lab Analyses');
    }
    public static function getPermissionPrefixes(): array
    {
        return [
            'view',
            'view_any',
        ];
    }
    public static function getNavigationBadge(): ?string
    {
        $manager = auth()->guard('manager')->user();
        if (!$manager) {
            return null;
        }
        return static::getModel()::query()
            ->whereIn('branch_id', $manager->branches->pluck('id'))
            ->count();
    }
    public static function getEloquentQuery(): Builder
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query
        }
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        return parent::getEloquentQuery()
            ->whereIn('branch_id', $branchIds)
            ->with(['branch.translations', 'attachmentFile'])
            ->latest('date_of_submission');
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('branch.name')
                    ->label(__('Branch'))
                    ->searchable()
                    ->sortable(false),
                Tables\Columns\TextColumn::make('date_of_submission')
                    ->label(__('Date of Submission'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type_of_analysis')
                    ->label(__('Type of Analysis'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'chemical' => 'primary',
                        'micro' => 'success',
                        default => 'gray',
                    })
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
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branch'))
                    ->options(function () {
                        $manager = auth('manager')->user();
                        if (!$manager) {
                            return [];
                        }
                        // Only show branches that belong to this manager's client
                        return $manager->branches()
                            ->where('status', 'active')
                            ->with('translations')
                            ->get()
                            ->mapWithKeys(function ($branch) {
                                return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                            })->toArray();
                    })
                    ->query(function (Builder $query, $value) {
                        if ($value) {
                            $manager = auth('manager')->user();
                            if ($manager) {
                                // Ensure the selected branch belongs to the manager
                                $branchIds = $manager->branches()->pluck('branches.id')->toArray();
                                if (in_array($value, $branchIds)) {
                                    return $query->where('branch_id', $value);
                                }
                            }
                        }
                        return $query;
                    })
                    ->searchable()
                    ->native(false),
                Tables\Filters\SelectFilter::make('type_of_analysis')
                    ->label(__('Type of Analysis'))
                    ->options([
                        'chemical' => __('Chemical'),
                        'micro' => __('Micro'),
                    ])
                    ->searchable()
                    ->native(false),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('Analysis Information'))
                    ->schema([
                        Infolists\Components\TextEntry::make('branch.name')
                            ->label(__('Branch')),
                        Infolists\Components\TextEntry::make('date_of_submission')
                            ->label(__('Date of Submission'))
                            ->date('d/m/Y'),
                        Infolists\Components\TextEntry::make('type_of_analysis')
                            ->label(__('Type of Analysis'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'chemical' => 'primary',
                                'micro' => 'success',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'chemical' => __('Chemical'),
                                'micro' => __('Micro'),
                                default => $state,
                            }),
                        Infolists\Components\TextEntry::make('type_of_sample')
                            ->label(__('Sample Type')),
                        Infolists\Components\TextEntry::make('no_of_samples')
                            ->label(__('Number of Samples')),
                        Infolists\Components\TextEntry::make('lab_name')
                            ->label(__('Lab Name')),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make(__('Additional Information'))
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make(__('Attachment'))
                    ->schema([
                        Infolists\Components\ViewEntry::make('attachmentFile')
                            ->label('')
                            ->view('filament.client.components.pdf-viewer')
                            ->viewData(fn ($record) => [
                                'media' => $record->attachmentFile
                            ])
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->attachmentFile !== null),
            ]);
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Client\Resources\LabAnalysisResource\Pages\ListLabAnalyses::route('/'),
            'view' => \App\Filament\Client\Resources\LabAnalysisResource\Pages\ViewLabAnalysis::route('/{record}'),
        ];
    }
    public static function canCreate(): bool
    {
        return false;
    }
    public static function canEdit($record): bool
    {
        return false;
    }
    public static function canDelete($record): bool
    {
        return false;
    }
}
