<?php
namespace App\Filament\Client\Widgets;
use App\Models\Visit;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
class RecentVisitsWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    
    public function getHeading(): ?string
    {
        return __('Recent Visits');
    }
    public function table(Table $table): Table
    {
        $manager = auth()->guard('manager')->user();
        
        // Eager load manager branches once
        $manager?->load('branches');
        $branchIds = $manager ? $manager->branches->pluck('id') : collect();
        
        return $table
            ->query(
                Visit::query()
                    ->with(['branch.translations', 'form', 'formSubmission', 'admin'])
                    ->when($branchIds->isNotEmpty(), function($query) use ($branchIds) {
                        return $query->whereIn('branch_id', $branchIds);
                    })
                    ->where('status', 'completed')
                    ->latest('check_in')
                    ->limit(10)
            )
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
                    ->label(__('Visit Date'))
                    ->dateTime(),
            ])
            ->defaultSort('check_in', 'desc')
            ->paginated(false);
    }

    public static function getAdminCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $fieldComments = $record->formSubmission->submission_data['field_comments'] ?? [];
        $count = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Checklist option comments
                    foreach ($commentData as $comment) {
                        if (is_array($comment) && isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin') {
                            if (!static::isRejectionReasonComment($comment, $commentData, $commentKey, null)) {
                                $count++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field comments
                    if (isset($commentData['commenter_type']) && $commentData['commenter_type'] === 'App\\Models\\Admin') {
                        if (!static::isRejectionReasonComment($commentData, $comments, $commentKey, null)) {
                            $count++;
                        }
                    }
                }
            }
        }

        return $count;
    }

    public static function getClientCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $fieldComments = $record->formSubmission->submission_data['field_comments'] ?? [];
        $count = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Checklist option comments
                    foreach ($commentData as $comment) {
                        if (is_array($comment) && (!isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin')) {
                            $count++;
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field comments
                    if (!isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin') {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    public static function getAcceptedCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $fieldComments = $record->formSubmission->submission_data['field_comments'] ?? [];
        $count = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Checklist option comments
                    foreach ($commentData as $comment) {
                        if (is_array($comment) && (!isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin')) {
                            if (($comment['status'] ?? null) === 'accepted') {
                                $count++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field comments
                    if (!isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin') {
                        if (($commentData['status'] ?? null) === 'accepted') {
                            $count++;
                        }
                    }
                }
            }
        }

        return $count;
    }

    public static function getRejectedCommentsCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $fieldComments = $record->formSubmission->submission_data['field_comments'] ?? [];
        $count = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Checklist option comments
                    foreach ($commentData as $comment) {
                        if (is_array($comment) && (!isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin')) {
                            if (($comment['status'] ?? null) === 'rejected') {
                                $count++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field comments
                    if (!isset($commentData['commenter_type']) || $commentData['commenter_type'] !== 'App\\Models\\Admin') {
                        if (($commentData['status'] ?? null) === 'rejected') {
                            $count++;
                        }
                    }
                }
            }
        }

        return $count;
    }

    public static function getAwaitingReplyCount($record): int
    {
        if (!$record->formSubmission) {
            return 0;
        }

        $fieldComments = $record->formSubmission->submission_data['field_comments'] ?? [];
        $count = 0;

        foreach ($fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }

            foreach ($comments as $commentKey => $commentData) {
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Checklist option comments
                    foreach ($commentData as $commentIndex => $comment) {
                        if (is_array($comment) && isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin') {
                            if (!static::isRejectionReasonComment($comment, $commentData, $commentKey, $commentIndex)) {
                                // Check if there's a client reply after this admin comment
                                $hasClientReply = false;
                                foreach ($commentData as $idx => $c) {
                                    if ($idx > $commentIndex && (!isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin')) {
                                        $hasClientReply = true;
                                        break;
                                    }
                                }
                                if (!$hasClientReply) {
                                    $count++;
                                }
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field comments
                    if (isset($commentData['commenter_type']) && $commentData['commenter_type'] === 'App\\Models\\Admin') {
                        if (!static::isRejectionReasonComment($commentData, $comments, $commentKey, null)) {
                            // Check if there's a client reply after this admin comment
                            $hasClientReply = false;
                            foreach ($comments as $key => $c) {
                                if (is_numeric($key) && $key > $commentKey && (!isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin')) {
                                    $hasClientReply = true;
                                    break;
                                }
                            }
                            if (!$hasClientReply) {
                                $count++;
                            }
                        }
                    }
                }
            }
        }

        return $count;
    }

    protected static function isRejectionReasonComment($comment, $allComments, $commentKey, $commentIndex): bool
    {
        // Simplified check - in a real implementation, you'd check if there's a rejected client comment before this
        return false;
    }
}
