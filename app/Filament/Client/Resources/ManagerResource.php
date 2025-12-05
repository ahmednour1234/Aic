<?php
namespace App\Filament\Client\Resources;
use App\Models\Manager\Manager;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
class ManagerResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Manager::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 4;
    public static function getNavigationLabel(): string
    {
        return __('Managers');
    }
    public static function getModelLabel(): string
    {
        return __('Manager');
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
            ->whereHas('branches', function($query) use ($manager) {
                $query->whereIn('branches.id', $manager->branches->pluck('id'));
            })
            ->where('status', 'active')
            ->count();
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('branches', function ($query) {
                $query->whereIn('branches.id', auth('manager')->user()->branches->pluck('id'));
            })
            ->with(['branches.translations', 'client'])
            ->where('status', 'active');
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('branches_count')
                    ->label(__('Branches'))
                    ->counts('branches'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color('success'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('Manager Information'))
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label(__('Name')),
                        Infolists\Components\TextEntry::make('email')
                            ->label(__('Email')),
                        Infolists\Components\TextEntry::make('client.name')
                            ->label(__('Client')),
                        Infolists\Components\TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->color('success'),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make(__('Assigned Branches'))
                    ->schema([
                        Infolists\Components\TextEntry::make('branches')
                            ->label(__('Branches'))
                            ->formatStateUsing(fn ($record) => 
                                collect($record->branches)->map(fn ($branch) => $branch->name)->join(', ')
                            )
                            ->badge()
                            ->separator(',')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Client\Resources\ManagerResource\Pages\ListManagers::route('/'),
            'view' => \App\Filament\Client\Resources\ManagerResource\Pages\ViewManager::route('/{record}'),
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
