<?php
namespace App\Filament\Client\Resources;
use App\Models\Visit;
use App\Models\Form;
use App\Filament\Client\Resources\VisitResource\Widgets\CommentDistributionChart;
use App\Filament\Client\Resources\VisitResource\Widgets\ProgressChart;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Resources\Resource;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
class VisitResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Visit::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar';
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
        
        // Eager load branches to avoid N+1
        $manager->load('branches');
        $branchIds = $manager->branches->pluck('id')->toArray();
        
        return static::getModel()::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission')
            ->count();
    }
    public static function getEloquentQuery(): Builder
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query
        }
        
        // Eager load branches to avoid N+1
        $manager->load('branches');
        $branchIds = $manager->branches->pluck('id')->toArray();
        
        return parent::getEloquentQuery()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission')
            ->with(['branch.translations', 'form', 'formSubmission'])
            ->latest('check_in');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('branch.name')
                    ->label(__('Branch'))
                    ->searchable()
                    ->sortable(false),
                Tables\Columns\TextColumn::make('form.title')
                    ->label(__('Form'))
                    ->getStateUsing(fn ($record) => $record->form?->getLocalizedTitle() ?? '-')
                    ->searchable()
                    ->sortable(false),
                Tables\Columns\TextColumn::make('formSubmission.total_score')
                    ->label(__('Score'))
                    ->formatStateUsing(fn ($state) => $state ? round($state, 2) : 'N/A')
                    ->badge()
                    ->color(fn ($state) => $state >= 80 ? 'success' : ($state >= 60 ? 'warning' : 'danger')),
                Tables\Columns\TextColumn::make('admin_comments')
                    ->label(__('Admin Comments'))
                    ->getStateUsing(fn ($record) => static::getAdminCommentsCount($record))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('client_comments')
                    ->label(__('Client Comments'))
                    ->getStateUsing(fn ($record) => static::getClientCommentsCount($record))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('accepted_comments')
                    ->label(__('Accepted'))
                    ->getStateUsing(fn ($record) => static::getAcceptedCommentsCount($record))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('rejected_comments')
                    ->label(__('Rejected'))
                    ->getStateUsing(fn ($record) => static::getRejectedCommentsCount($record))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('awaiting_reply')
                    ->label(__('Awaiting Reply'))
                    ->getStateUsing(fn ($record) => static::getAwaitingReplyCount($record))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('check_in')
                    ->label(__('Check In'))
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label(__('Check Out'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label(__('Branch'))
                    ->options(function () {
                        $manager = auth('manager')->user();
                        if (!$manager) {
                            return [];
                        }
                        // Eager load branches to avoid N+1
                        $manager->load('branches.translations');
                        // Only show branches that belong to this manager's client
                        return $manager->branches()
                            ->where('status', 'active')
                            ->get()
                            ->mapWithKeys(function ($branch) {
                                return [$branch->id => $branch->name ?? 'Unnamed Branch'];
                            })->toArray();
                    })
                    ->searchable()
                    ->native(false),
                Tables\Filters\SelectFilter::make('form_id')
                    ->label(__('Form'))
                    ->options(function () {
                        $manager = auth('manager')->user();
                        if (!$manager) {
                            return [];
                        }
                        
                        // Eager load branches to avoid N+1
                        $manager->load('branches');
                        $branchIds = $manager->branches->pluck('id')->toArray();
                        
                        // Get only forms used in visits within manager's branches
                        $formIds = Visit::whereIn('branch_id', $branchIds)
                            ->distinct()
                            ->pluck('form_id')
                            ->filter();
                        
                        $forms = Form::whereIn('id', $formIds)->get();
                        
                        $formOptions = [];
                        foreach ($forms as $form) {
                            $title = $form->getLocalizedTitle();
                            $formOptions[$form->id] = $title;
                        }
                        
                        return $formOptions;
                    })
                    ->searchable()
                    ->native(false),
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
            ]);
    }
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('Visit Information'))
                    ->schema([
                        Infolists\Components\TextEntry::make('branch.name')
                            ->label(__('Branch')),
                        Infolists\Components\TextEntry::make('form.title')
                            ->label(__('Form'))
                            ->formatStateUsing(fn ($record) => 
                                is_array($record->form?->title) 
                                    ? ($record->form->title[app()->getLocale()] ?? $record->form->title['en'] ?? 'N/A')
                                    : ($record->form?->title ?? 'N/A')
                            ),
                        Infolists\Components\TextEntry::make('check_in')
                            ->label(__('Visit Date'))
                            ->date('d/m/Y'),
                        Infolists\Components\TextEntry::make('status')
                            ->label(__('Status'))
                            ->formatStateUsing(fn () => __('Submitted'))
                            ->badge()
                            ->color('success'),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make(__('Form Submission'))
                    ->schema([
                        Infolists\Components\TextEntry::make('formSubmission.total_score')
                            ->label(__('Total Score'))
                            ->formatStateUsing(fn ($state) => $state ? round($state, 2) . '%' : 'N/A')
                            ->badge()
                            ->color(fn ($state) => $state >= 80 ? 'success' : ($state >= 60 ? 'warning' : 'danger')),
                        Infolists\Components\TextEntry::make('formSubmission.created_at')
                            ->label(__('Submitted At'))
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Client\Resources\VisitResource\Pages\ListVisits::route('/'),
            'view' => \App\Filament\Client\Resources\VisitResource\Pages\ViewSubmission::route('/{record}'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            CommentDistributionChart::class,
            ProgressChart::class,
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

    /**
     * Get admin comments count for a visit
     */
    public static function getAdminCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $submissionData = $record->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        // Debug: Let's see what we actually have
        if (empty($fieldComments)) {
            // Try to find comments in individual fields
            $totalFromFields = 0;
            foreach ($submissionData['sections'] ?? [] as $section) {
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        if (!empty($field['comments'])) {
                            $totalFromFields += count($field['comments']);
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    if (!empty($field['comments'])) {
                        $totalFromFields += count($field['comments']);
                    }
                }
            }
            return $totalFromFields;
        }
        $total = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $isAdmin = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
                            $isRejectionReason = $isAdmin && static::isRejectionReasonComment($fieldId, $commentKey, $comment, $fieldComments);
                            if ($isAdmin && !$isRejectionReason) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $isAdmin = isset($commentData['commenter_type']) && $commentData['commenter_type'] === 'App\\Models\\Admin';
                    $isRejectionReason = $isAdmin && static::isRejectionReasonComment($fieldId, $commentKey, $commentData, $fieldComments);
                    if ($isAdmin && !$isRejectionReason) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }

    /**
     * Get client comments count for a visit
     */
    public static function getClientCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $submissionData = $record->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        // If no field_comments, try individual field comments
        if (empty($fieldComments)) {
            $totalFromFields = 0;
            foreach ($submissionData['sections'] ?? [] as $section) {
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        if (!empty($field['comments'])) {
                            foreach ($field['comments'] as $comment) {
                                $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                                if ($isClient) {
                                    $totalFromFields++;
                                }
                            }
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    if (!empty($field['comments'])) {
                        foreach ($field['comments'] as $comment) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            if ($isClient) {
                                $totalFromFields++;
                            }
                        }
                    }
                }
            }
            return $totalFromFields;
        }
        $total = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            if ($isClient) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $isClient = !isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin';
                    if ($isClient) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }

    /**
     * Get accepted comments count for a visit
     */
    public static function getAcceptedCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $submissionData = $record->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        // If no field_comments, try individual field comments
        if (empty($fieldComments)) {
            $totalFromFields = 0;
            foreach ($submissionData['sections'] ?? [] as $section) {
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        if (!empty($field['comments'])) {
                            foreach ($field['comments'] as $comment) {
                                $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                                $isAccepted = isset($comment['status']) && $comment['status'] === 'accepted';
                                if ($isClient && $isAccepted) {
                                    $totalFromFields++;
                                }
                            }
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    if (!empty($field['comments'])) {
                        foreach ($field['comments'] as $comment) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            $isAccepted = isset($comment['status']) && $comment['status'] === 'accepted';
                            if ($isClient && $isAccepted) {
                                $totalFromFields++;
                            }
                        }
                    }
                }
            }
            return $totalFromFields;
        }
        $total = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            $isAccepted = isset($comment['status']) && $comment['status'] === 'accepted';
                            if ($isClient && $isAccepted) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $isClient = !isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin';
                    $isAccepted = isset($commentData['status']) && $commentData['status'] === 'accepted';
                    if ($isClient && $isAccepted) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }

    /**
     * Get rejected comments count for a visit
     */
    public static function getRejectedCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $submissionData = $record->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        // If no field_comments, try individual field comments
        if (empty($fieldComments)) {
            $totalFromFields = 0;
            foreach ($submissionData['sections'] ?? [] as $section) {
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        if (!empty($field['comments'])) {
                            foreach ($field['comments'] as $comment) {
                                $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                                $isRejected = isset($comment['status']) && $comment['status'] === 'rejected';
                                if ($isClient && $isRejected) {
                                    $totalFromFields++;
                                }
                            }
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    if (!empty($field['comments'])) {
                        foreach ($field['comments'] as $comment) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            $isRejected = isset($comment['status']) && $comment['status'] === 'rejected';
                            if ($isClient && $isRejected) {
                                $totalFromFields++;
                            }
                        }
                    }
                }
            }
            return $totalFromFields;
        }
        $total = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            $isRejected = isset($comment['status']) && $comment['status'] === 'rejected';
                            if ($isClient && $isRejected) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $isClient = !isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin';
                    $isRejected = isset($commentData['status']) && $commentData['status'] === 'rejected';
                    if ($isClient && $isRejected) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }

    /**
     * Get awaiting reply count for a visit
     */
    public static function getAwaitingReplyCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $submissionData = $record->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        // If no field_comments, try individual field comments
        if (empty($fieldComments)) {
            $totalFromFields = 0;
            foreach ($submissionData['sections'] ?? [] as $section) {
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        if (!empty($field['comments'])) {
                            foreach ($field['comments'] as $comment) {
                                $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                                $status = $comment['status'] ?? null;
                                if ($isClient && ($status === null || $status === 'pending')) {
                                    $totalFromFields++;
                                }
                            }
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    if (!empty($field['comments'])) {
                        foreach ($field['comments'] as $comment) {
                            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
                            $status = $comment['status'] ?? null;
                            if ($isClient && ($status === null || $status === 'pending')) {
                                $totalFromFields++;
                            }
                        }
                    }
                }
            }
            return $totalFromFields;
        }
        $total = 0;
        $fieldOptionTracker = [];

        // First pass: Extract all comments with their field/option identifiers
        $extractedComments = [];
        
        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }
            
            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $extractedComments[] = [
                                'field_option_key' => $fieldId . '-' . $commentKey,
                                'comment' => $comment,
                            ];
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $extractedComments[] = [
                        'field_option_key' => $fieldId,
                        'comment' => $commentData,
                    ];
                }
            }
        }

        // Second pass: Calculate statistics
        foreach ($extractedComments as $item) {
            $fieldOptionKey = $item['field_option_key'];
            $comment = $item['comment'];
            
            $isAdmin = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
            $isClient = !$isAdmin;
            $status = $comment['status'] ?? null;
            
            // Don't count rejection reasons as admin comments
            $isRejectionReason = $isAdmin && static::isRejectionReasonComment($fieldId, $commentKey, $comment, $fieldComments);
            
            // Track fields/options with admin comments
            if ($isAdmin && !$isRejectionReason) {
                if (!isset($fieldOptionTracker[$fieldOptionKey])) {
                    $fieldOptionTracker[$fieldOptionKey] = ['has_admin' => false, 'has_client' => false];
                }
                $fieldOptionTracker[$fieldOptionKey]['has_admin'] = true;
            }
            
            // Track fields/options with client comments
            if ($isClient) {
                if (!isset($fieldOptionTracker[$fieldOptionKey])) {
                    $fieldOptionTracker[$fieldOptionKey] = ['has_admin' => false, 'has_client' => false];
                }
                $fieldOptionTracker[$fieldOptionKey]['has_client'] = true;
            }
        }

        // Calculate "not replied by client" - fields/options where admin commented but client didn't
        foreach ($fieldOptionTracker as $tracker) {
            if ($tracker['has_admin'] && !$tracker['has_client']) {
                $total++;
            }
        }

        // Also count client comments that are pending (no status or status = null)
        foreach ($extractedComments as $item) {
            $comment = $item['comment'];
            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
            $status = $comment['status'] ?? null;
            
            if ($isClient && ($status === null || $status === 'pending')) {
                $total++;
            }
        }

        return $total;
    }

    /**
     * Check if a comment is a rejection reason
     */
    private static function isRejectionReasonComment($fieldId, $commentKey, $comment, $fieldComments): bool
    {
        $isAdminComment = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
        
        if (!$isAdminComment) {
            return false;
        }

        // Check if there's a rejected client comment before this admin comment
        $fieldCommentsData = $fieldComments[$fieldId] ?? [];
        $foundRejectedClientComment = false;
        
        foreach ($fieldCommentsData as $key => $c) {
            if ($key === $commentKey) {
                break; // Stop when we reach the current comment
            }
            
            if (is_array($c)) {
                $isClientComment = !isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin';
                $isRejected = isset($c['status']) && $c['status'] === 'rejected';
                
                if ($isClientComment && $isRejected) {
                    $foundRejectedClientComment = true;
                    break;
                }
            }
        }
        
        return $foundRejectedClientComment;
    }
}
