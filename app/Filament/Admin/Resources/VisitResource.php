<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Admin\Resources\VisitResource\Pages;
use App\Filament\Admin\Resources\VisitResource\RelationManagers;
use App\Models\Visit;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
class VisitResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Visit::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar';
    protected static ?string $navigationGroup = 'Client Management';
    public static function getNavigationGroup(): string
    {
        return __('Clients Management');
    }
    protected static ?int $navigationSort = 1;
    public static function getNavigationLabel(): string
    {
        return __('Visits');
    }
    public static function getModelLabel(): string
    {
        return __('Visit');
    }
    public static function getPluralModelLabel(): string
    {
        return __('Visits');
    }
    public static function getNavigationBadge(): ?string
    {
        $admin = auth()->user();
        
        // Super admins see all active visits
        if ($admin && ($admin->is_super_admin ?? false)) {
            return (string) static::getModel()::active()->count();
        }
        
        // Regular admins see only visits from their branches
        if ($admin) {
            // Eager load branches to avoid N+1
            $admin->load('branches');
            if ($admin->branches->isNotEmpty()) {
                $branchIds = $admin->branches->pluck('id')->toArray();
                return (string) static::getModel()::active()->whereIn('branch_id', $branchIds)->count();
            }
        }
        
        return '0';
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $admin = auth()->user();
        
        // Super admins can see all visits
        if ($admin && ($admin->is_super_admin ?? false)) {
            return $query;
        }
        
        // Regular admins only see visits from their assigned branches
        if ($admin) {
            // Eager load branches to avoid N+1
            $admin->load('branches');
            if ($admin->branches->isNotEmpty()) {
                $branchIds = $admin->branches->pluck('id')->toArray();
                return $query->whereIn('branch_id', $branchIds);
            }
        }
        
        // If admin has no branches, show no visits
        return $query->whereRaw('1 = 0');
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
            'lock',
            'unlock',
        ];
    }
    public static function form(Form $form): Form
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
                                ->preload()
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
                                ->native(false)
                                ->disabled(fn ($record) => $record && $record->formSubmission()->exists() && !(auth()->user()->is_super_admin ?? false))
                                ->dehydrated(fn ($record) => !($record && $record->formSubmission()->exists()) || (auth()->user()->is_super_admin ?? false))
                                ->helperText(fn ($record) => $record && $record->formSubmission()->exists() && !(auth()->user()->is_super_admin ?? false) ? __('Cannot change status after submission') : null),
                        ])
                        ->columnSpan(1),
                    Forms\Components\Section::make(__('Timeline & Notes'))
                        ->schema([
                            Forms\Components\DateTimePicker::make('visit_at')
                                ->native(false)
                                ->label(__('Visit Date & Time'))
                                ->nullable(),
                            Forms\Components\DateTimePicker::make('check_in')
                                ->native(false)
                                ->label(__('Check In'))
                                ->nullable(),
                            Forms\Components\DateTimePicker::make('check_out')
                                ->native(false)
                                ->after(fn ($get) => $get('check_in'))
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
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $admin = auth()->user();
                
                // Super admins can see all visits
                if ($admin && ($admin->is_super_admin ?? false)) {
                    return $query->with([
                        'admin',
                        'client', 
                        'branch.translations',
                        'form'
                    ]);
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
                        ]);
                }
                
                // If admin has no branches, show no visits
                return $query->whereRaw('1 = 0');
            })
            ->defaultSort('check_in', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('admin.name')
                    ->label(__('Admin'))
                    ->searchable(query: function ($query, $search) {
                        return $query->whereHas('admin', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                              ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.id')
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
                    ->getStateUsing(fn ($record) => $record->form?->getLocalizedTitle() ?? '-')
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
                        'success' => 'completed',
                        'warning' => 'in_progress',
                        'danger' => 'not_started',
                        'primary' => 'pending',
                        'gray' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => __('Completed'),
                        'in_progress' => __('In Progress'),
                        'not_started' => __('Not Started'),
                        'pending' => __('Pending'),
                        'cancelled' => __('Cancelled'),
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_in')
                    ->label(__('Check In'))
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label(__('Check Out'))
                    ->dateTime()
                    ->sortable()
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->native(false)
                    ->options([
                        'pending' => __('Pending'),
                        'in_progress' => __('In Progress'),
                        'completed' => __('Completed'),
                        'cancelled' => __('Cancelled'),
                    ])
                    ->searchable(),
                Tables\Filters\Filter::make('client_branch_form')
                    ->form([
                        Forms\Components\Select::make('client_id')
                            ->label(__('Client'))
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->native(false),
                        Forms\Components\Select::make('branch_id')
                            ->label(__('Branch'))
                            ->options(function (Forms\Get $get) {
                                $clientId = $get('client_id');
                                
                                $query = \App\Models\Branch\Branch::where('status', 'active')
                                    ->with('translations');
                                
                                if ($clientId) {
                                    $query->where('client_id', $clientId);
                                }
                                
                                return $query->get()
                                    ->mapWithKeys(function ($branch) {
                                        return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                                    });
                            })
                            ->searchable()
                            ->native(false),
                        Forms\Components\Select::make('form_id')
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
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['client_id'] ?? null,
                                fn (Builder $query, $clientId): Builder => $query->where('client_id', $clientId),
                            )
                            ->when(
                                $data['branch_id'] ?? null,
                                fn (Builder $query, $branchId): Builder => $query->where('branch_id', $branchId),
                            )
                            ->when(
                                $data['form_id'] ?? null,
                                fn (Builder $query, $formId): Builder => $query->where('form_id', $formId),
                            );
                    }),
                Tables\Filters\Filter::make('check_in')
                    ->label(__('Check In Date Range'))
                    ->form([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\DatePicker::make('from')
                                    ->label(__('From Date'))
                                    ->native(false),
                                Forms\Components\DatePicker::make('to')
                                    ->label(__('To Date'))
                                    ->native(false),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('check_in', '>=', $date),
                            )
                            ->when(
                                $data['to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('check_in', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(function (Visit $record) {
                        // Eager load formSubmission
                        $record->loadMissing('formSubmission');
                        
                        if ($record->formSubmission) {
                            $submissionData = $record->formSubmission->submission_data ?? [];
                            return !($submissionData['is_locked'] ?? false);
                        }
                        return true;
                    }),
                Tables\Actions\Action::make('submission')
                    ->label(__('Submission'))
                    ->icon('heroicon-o-document-text')
                    ->url(fn (Visit $record) => route('filament.admin.resources.visits.form-submission', $record))
                    ->visible(fn (Visit $record) => $record->form_id !== null)
                    ->color(fn (Visit $record) => $record->hasSubmission() ? 'success' : 'warning'),
                Tables\Actions\Action::make('unlock')
                    ->label(__('Unlock'))
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('Unlock Visit'))
                    ->modalDescription(__('Are you sure you want to unlock this visit? It will become editable again.'))
                    ->action(function (Visit $record) {
                        $submission = $record->formSubmission;
                        if ($submission) {
                            $submissionData = $submission->submission_data ?? [];
                            $submissionData['is_locked'] = false;
                            $submission->update([
                                'submission_data' => $submissionData,
                                'manually_locked' => true
                            ]);
                        }
                        \Filament\Notifications\Notification::make()
                            ->title(__('Visit Unlocked'))
                            ->body(__('The visit has been unlocked and can now be edited.'))
                            ->success()
                            ->send();
                    })
                    ->visible(function (Visit $record) {
                        if ($record->formSubmission()->exists()) {
                            $submission = $record->formSubmission;
                            $submissionData = $submission->submission_data ?? [];
                            return ($submissionData['is_locked'] ?? false);
                        }
                        return false;
                    })
                    ->authorize('unlock'),
                Tables\Actions\Action::make('duplicate')
                    ->label(__('Duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('Duplicate Visit'))
                    ->modalDescription(__('This will create a copy of the visit with its form submission. Only the first admin comment per field will be kept.'))
                    ->action(function (Visit $record) {
                        // Eager load formSubmission before processing
                        $record->loadMissing('formSubmission');
                        
                        // Create new visit
                        $newVisit = Visit::create([
                            'admin_id' => $record->admin_id,
                            'client_id' => $record->client_id,
                            'branch_id' => $record->branch_id,
                            'form_id' => $record->form_id,
                            'status' => 'in_progress',
                            'visit_at' => null,
                            'check_in' => null,
                            'check_out' => null,
                            'notes' => null,
                            'created_by' => auth()->id(),
                        ]);
                        
                        // Duplicate form submission if exists
                        $originalSubmission = $record->formSubmission;
                        if ($originalSubmission) {
                            $submissionData = $originalSubmission->submission_data ?? [];
                            
                            // Debug: Log original data
                            \Log::info('Duplicate Visit - Original Data', [
                                'visit_id' => $record->id,
                                'has_submission_data' => !empty($submissionData),
                                'has_field_comments' => isset($submissionData['field_comments']),
                                'field_comments_count' => count($submissionData['field_comments'] ?? []),
                                'field_comments_keys' => array_keys($submissionData['field_comments'] ?? []),
                                'total_score' => $originalSubmission->total_score,
                            ]);
                            
                            // Filter comments
                            $filteredComments = [];
                            if (!empty($submissionData['field_comments'])) {
                                foreach ($submissionData['field_comments'] as $fieldId => $comments) {
                                    if (is_array($comments)) {
                                        // Check if this field has option comments
                                        $hasOptionComments = false;
                                        foreach (array_keys($comments) as $key) {
                                            if (is_string($key) && str_starts_with($key, 'option_')) {
                                                $hasOptionComments = true;
                                                break;
                                            }
                                        }
                                        
                                        if ($hasOptionComments) {
                                            // Handle option comments
                                            foreach ($comments as $optionKey => $optionComments) {
                                                if (is_string($optionKey) && str_starts_with($optionKey, 'option_')) {
                                                    if (is_array($optionComments) && !empty($optionComments)) {
                                                        // Keep only first admin comment that is not rejected
                                                        $foundFirst = false;
                                                        foreach ($optionComments as $comment) {
                                                            if (!$foundFirst &&
                                                                isset($comment['commenter_type']) &&
                                                                $comment['commenter_type'] === 'App\\Models\\Admin' && 
                                                                ($comment['status'] ?? null) !== 'rejected') {
                                                                $filteredComments[$fieldId][$optionKey] = [$comment];
                                                                $foundFirst = true;
                                                                break;
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        } else {
                                            // Handle regular field comments
                                            if (!empty($comments)) {
                                                // Keep only first admin comment that is not rejected
                                                $foundFirst = false;
                                                foreach ($comments as $comment) {
                                                    if (!$foundFirst &&
                                                        isset($comment['commenter_type']) &&
                                                        $comment['commenter_type'] === 'App\\Models\\Admin' && 
                                                        ($comment['status'] ?? null) !== 'rejected') {
                                                        $filteredComments[$fieldId] = [$comment];
                                                        $foundFirst = true;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                            
                            // Debug: Log filtered comments
                            \Log::info('Duplicate Visit - After Filtering', [
                                'filtered_comments_count' => count($filteredComments),
                                'filtered_field_ids' => array_keys($filteredComments),
                            ]);
                            
                            // Update submission data with filtered comments
                            $submissionData['field_comments'] = $filteredComments;
                            $submissionData['is_locked'] = false;
                            
                            // Debug: Log final submission data structure
                            \Log::info('Duplicate Visit - Before Creating Submission', [
                                'new_visit_id' => $newVisit->id,
                                'has_sections' => isset($submissionData['sections']),
                                'sections_count' => count($submissionData['sections'] ?? []),
                                'final_field_comments_count' => count($submissionData['field_comments']),
                            ]);
                            
                            // Update or create form submission (updateOrCreate because Visit::created event already created an empty one)
                            \App\Models\FormSubmission::updateOrCreate(
                                ['visit_id' => $newVisit->id],
                                [
                                    'form_id' => $record->form_id,
                                    'submission_data' => $submissionData,
                                    'total_score' => $originalSubmission->total_score,
                                    'pass_fail_status' => $originalSubmission->pass_fail_status,
                                    'total_deductions' => $originalSubmission->total_deductions,
                                    'na_field_count' => $originalSubmission->na_field_count,
                                    'submitted_by' => auth()->id(),
                                    'submitted_at' => now(),
                                ]
                            );
                        }
                        
                        // Enhanced notification with details
                        $commentCount = count($filteredComments ?? []);
                        \Filament\Notifications\Notification::make()
                            ->title(__('Visit Duplicated'))
                            ->body(__('The visit has been duplicated successfully.') . ' ' . 
                                   __('Comments preserved: :count', ['count' => $commentCount]))
                            ->success()
                            ->send();
                        
                        \Log::info('Duplicate Visit - Completed', [
                            'original_visit_id' => $record->id,
                            'new_visit_id' => $newVisit->id,
                            'comments_preserved' => $commentCount,
                        ]);
                        
                        return redirect()->route('filament.admin.resources.visits.form-submission', $newVisit);
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Visit $record) => !$record->isLocked() && $record->status !== 'completed'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\VisitResource\Widgets\VisitStatsWidget::class,
        ];
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisits::route('/'),
            'create' => Pages\CreateVisit::route('/create'),
            'view' => Pages\ViewVisit::route('/{record}'),
            'edit' => Pages\EditVisit::route('/{record}/edit'),
            'form-submission' => \App\Filament\Admin\Resources\VisitResource\Pages\FormSubmissionPage::route('/{record}/submission'),
        ];
    }
}
