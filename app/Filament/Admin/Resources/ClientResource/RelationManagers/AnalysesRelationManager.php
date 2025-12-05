<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
class AnalysesRelationManager extends RelationManager
{
    protected static string $relationship = 'analyses';
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('branch_id')
                    ->label(__('Branch'))
                    ->options(function () {
                        $clientId = $this->ownerRecord->id;
                        return \App\Models\Branch\Branch::where('client_id', $clientId)
                            ->where('status', 'active')
                            ->get()
                            ->pluck('name', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload()
                    ->required(),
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
                Forms\Components\Select::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ])
                    ->default('active')
                    ->required()
                    ->native(false),
            ])
            ->columns(2);
    }
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch.translations', 'client']))
            ->recordTitleAttribute('id')
            ->columns([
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
                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('Status'))
                    ->colors([
                        'success' => 'active',
                        'danger' => 'inactive',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branch'))
                    ->relationship('branch')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?? 'Unnamed Branch')
                    ->preload(),
                Tables\Filters\SelectFilter::make('type_of_analysis')
                    ->label(__('Type of Analysis'))
                    ->options([
                        'chemical' => __('Chemical'),
                        'micro' => __('Micro'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date_of_submission', 'desc');
    }
    public function isReadOnly(): bool
    {
        return false;
    }
}
