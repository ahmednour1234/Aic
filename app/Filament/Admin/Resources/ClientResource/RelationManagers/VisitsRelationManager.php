<?php
namespace App\Filament\Admin\Resources\ClientResource\RelationManagers;
use App\Filament\Admin\Resources\VisitResource;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';
    
    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Visits');
    }
    
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make()->schema([
                    Forms\Components\Section::make(__('Visit Details'))
                        ->schema([
                            Forms\Components\Select::make('admin_id')
                                ->label(__('Assigned Admin'))
                                ->relationship('admin', 'first_name')
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name . ' ' . $record->last_name)
                                ->searchable()
                                ->required()
                                ->preload()
                                ->native(false),
                            Forms\Components\Select::make('client_id')
                                ->label(__('Client'))
                                ->relationship('client', 'name')
                                ->searchable()
                                ->required()
                                ->reactive()
                                ->preload()
                                ->native(false),
                            Forms\Components\Select::make('branch_id')
                                ->label(__('Branch'))
                                ->searchable()
                                ->required()
                                ->native(false)
                                ->options(function (callable $get) {
                                    $clientId = $get('client_id');
                                    if (!$clientId) {
                                        return [];
                                    }
                                    return \App\Models\Branch\Branch::where('client_id', $clientId)
                                        ->with('translations')
                                        ->get()
                                        ->mapWithKeys(function ($branch) {
                                            return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                                        });
                                })
                                ->visible(fn (callable $get) => !empty($get('client_id'))),
                            Forms\Components\Select::make('form_id')
                                ->label(__('Form'))
                                ->relationship('form', 'title')
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->getLocalizedTitle())
                                ->searchable()
                                ->required()
                                ->preload()
                                ->native(false),
                            Forms\Components\Select::make('status')
                                ->label(__('Status'))
                                ->options([
                                    'pending' => __('Pending'),
                                    'in_progress' => __('In Progress'),
                                    'completed' => __('Completed'),
                                    'cancelled' => __('Cancelled'),
                                ])
                                ->default('pending')
                                ->required()
                                ->native(false),
                        ])
                        ->columnSpan(1),
                    Forms\Components\Section::make(__('Timeline & Notes'))
                        ->schema([
                            Forms\Components\DateTimePicker::make('check_in')
                                ->label(__('Check In'))
                                ->nullable(),
                            Forms\Components\DateTimePicker::make('check_out')
                                ->label(__('Check Out'))
                                ->nullable(),
                            Forms\Components\Textarea::make('notes')
                                ->label(__('Notes'))
                                ->nullable()
                                ->rows(4),
                        ])
                        ->columnSpan(1),
                ])
                ->columns(2),
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $admin = auth()->user();
                
                // Super admins can see all visits for this client
                if ($admin && ($admin->is_super_admin ?? false)) {
                    return $query->with([
                        'admin',
                        'client', 
                        'branch.translations',
                        'form'
                    ])->orderBy('created_at', 'desc');
                }
                
                // Regular admins only see visits from their assigned branches
                if ($admin && $admin->branches()->exists()) {
                    $branchIds = $admin->branches()->pluck('branches.id')->toArray();
                    return $query->whereIn('branch_id', $branchIds)
                        ->with([
                            'admin',
                            'client', 
                            'branch.translations',
                            'form'
                        ])->orderBy('check_in', 'desc');
                }
                
                // If admin has no branches, show no visits
                return $query->whereRaw('1 = 0');
            })
            ->columns([
                Tables\Columns\TextColumn::make('admin.name')
                    ->label(__('Admin'))
                    ->getStateUsing(fn ($record) => $record->admin->first_name . ' ' . $record->admin->last_name)
                    ->searchable(query: function ($query, $search) {
                        return $query->whereHas('admin', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                              ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label(__('Branch'))
                    ->getStateUsing(fn ($record) => $record->branch?->name ?? '-')
                    ->searchable(query: function ($query, $search) {
                        return $query->whereHas('branch', function ($q) use ($search) {
                            $q->whereHas('translations', function ($tq) use ($search) {
                                $tq->where('name', 'like', "%{$search}%");
                            });
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('form.title')
                    ->label(__('Form'))
                    ->getStateUsing(fn ($record) => $record->form->getLocalizedTitle())
                    ->searchable(query: function ($query, $search) {
                        return $query->whereHas('form', function ($q) use ($search) {
                            $q->where('title->en', 'like', "%{$search}%")
                              ->orWhere('title->ar', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('Status'))
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => __('Pending'),
                        'in_progress' => __('In Progress'),
                        'completed' => __('Completed'),
                        'cancelled' => __('Cancelled'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('check_in')
                    ->label(__('Check In'))
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label(__('Check Out'))
                    ->dateTime()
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
                        'pending' => __('Pending'),
                        'in_progress' => __('In Progress'),
                        'completed' => __('Completed'),
                        'cancelled' => __('Cancelled'),
                    ])
                    ->searchable(),
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branch'))
                    ->options(function () {
                        return \App\Models\Branch\Branch::with('translations')
                            ->get()
                            ->mapWithKeys(function ($branch) {
                                return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                            });
                    })
                    ->searchable()
                    ->preload()
                    ->native(false),
                Tables\Filters\SelectFilter::make('form_id')
                    ->label(__('Form'))
                    ->options(function () {
                        return \App\Models\Form::all()
                            ->mapWithKeys(function ($form) {
                                return [$form->id => $form->getLocalizedTitle()];
                            });
                    })
                    ->searchable()
                    ->preload()
                    ->native(false),
                Tables\Filters\Filter::make('check_in')
                    ->label(__('Check In Date Range'))
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label(__('From Date'))
                            ->native(false),
                        Forms\Components\DatePicker::make('to')
                            ->label(__('To Date'))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('check_in', '>=', $date),
                            )
                            ->when(
                                $data['to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('check_in', '<=', $date),
                            );
                    }),
                Tables\Filters\Filter::make('check_out')
                    ->label(__('Check Out Date Range'))
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label(__('From Date'))
                            ->native(false),
                        Forms\Components\DatePicker::make('to')
                            ->label(__('To Date'))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('check_out', '>=', $date),
                            )
                            ->when(
                                $data['to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('check_out', '<=', $date),
                            );
                    }),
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
            ]);
    }
}
