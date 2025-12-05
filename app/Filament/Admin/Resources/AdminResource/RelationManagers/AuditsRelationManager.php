<?php
namespace App\Filament\Admin\Resources\AdminResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Models\Audit;
class AuditsRelationManager extends RelationManager
{
    protected static string $relationship = 'userAudits';
    protected static ?string $title = 'Audit Logs';
    protected static ?string $modelLabel = 'Audit Log';
    protected static ?string $pluralModelLabel = 'Audit Logs';
    public function form(Form $form): Form
    {
        return $form
            ->schema([
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event')
                    ->label(__('Event'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        'restored' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('auditable_type')
                    ->label(__('Model'))
                    ->formatStateUsing(fn (string $state): string => class_basename($state))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('auditable_id')
                    ->label(__('Model ID'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('changes_summary')
                    ->label(__('Changes'))
                    ->getStateUsing(function (Audit $record): string {
                        $oldValues = $record->old_values ?? [];
                        $newValues = $record->new_values ?? [];
                        if (empty($oldValues) && empty($newValues)) {
                            return 'No changes';
                        }
                        $changes = [];
                        foreach ($newValues as $key => $value) {
                            if (!isset($oldValues[$key])) {
                                $changes[] = "{$key}: " . (is_array($value) ? json_encode($value) : $value);
                            }
                        }
                        foreach ($oldValues as $key => $oldValue) {
                            if (isset($newValues[$key]) && $oldValue !== $newValues[$key]) {
                                $newValue = $newValues[$key];
                                $changes[] = "{$key}: " . (is_array($oldValue) ? json_encode($oldValue) : $oldValue) . " → " . (is_array($newValue) ? json_encode($newValue) : $newValue);
                            }
                        }
                        return implode(', ', array_slice($changes, 0, 3)) . (count($changes) > 3 ? '...' : '');
                    })
                    ->wrap()
                    ->limit(50),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label(__('IP Address'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user_agent')
                    ->label(__('User Agent'))
                    ->limit(30)
                    ->tooltip(function (Audit $record): ?string {
                        return $record->user_agent;
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')
                    ->label(__('Event Type'))
                    ->native(false)
                    ->options([
                        'created' => __('Created'),
                        'updated' => __('Updated'),
                        'deleted' => __('Deleted'),
                        'restored' => __('Restored'),
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('auditable_type')
                    ->label(__('Model Type'))
                    ->native(false)
                    ->options(function () {
                        return Audit::distinct()
                            ->pluck('auditable_type')
                            ->mapWithKeys(fn ($type) => [class_basename($type) => class_basename($type)])
                            ->toArray();
                    })
                    ->multiple(),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label(__('Created From')),
                        Forms\Components\DatePicker::make('created_until')
                            ->label(__('Created Until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('view_details')
                    ->label(__('View Details'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(__('Audit Details'))
                    ->modalContent(function (Audit $record) {
                        return view('filament.components.audit-details', [
                            'audit' => $record,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }
    public function isReadOnly(): bool
    {
        return true;
    }
}
