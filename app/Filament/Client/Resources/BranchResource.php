<?php
namespace App\Filament\Client\Resources;
use App\Models\Branch\Branch;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
class BranchResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Branch::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?int $navigationSort = 3;
    public static function getNavigationLabel(): string
    {
        return __('Branches');
    }
    public static function getModelLabel(): string
    {
        return __('Branch');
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
            ->whereIn('branches.id', $manager->branches->pluck('id'))
            ->where('status', 'active')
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
            ->whereIn('branches.id', $branchIds)
            ->with(['translations', 'client'])
            ->where('status', 'active');
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Branch Name'))
                    ->searchable(query: function ($query, $search) {
                        return $query->whereTranslationLike('name', "%{$search}%");
                    }),
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('Branch Information'))
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label(__('Branch Name')),
                        Infolists\Components\TextEntry::make('client.name')
                            ->label(__('Client')),
                        Infolists\Components\TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label(__('Created At'))
                            ->date('d/m/Y'),
                    ])
                    ->columns(2),
            ]);
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Client\Resources\BranchResource\Pages\ListBranches::route('/'),
            'view' => \App\Filament\Client\Resources\BranchResource\Pages\ViewBranch::route('/{record}'),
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
