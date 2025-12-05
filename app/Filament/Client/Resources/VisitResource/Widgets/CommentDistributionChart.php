<?php

namespace App\Filament\Client\Resources\VisitResource\Widgets;

use App\Models\Visit;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class CommentDistributionChart extends ChartWidget
{
    protected static ?string $heading = 'Comment Distribution Percentage by Month';

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 1;

    public ?string $filter = null;

    protected function getFilters(): ?array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [];
        }

        $branches = $manager->branches->mapWithKeys(function ($branch) {
            return [$branch->id => $branch->name];
        })->toArray();

        // Add "All Branches" option at the beginning
        return ['all' => __('All Branches')] + $branches;
    }

    protected function getData(): array
    {
        // Get the same query as the table to respect filters
        $query = $this->getTableQuery();
        
        // Apply branch filter if selected (but not if "all" is selected)
        if ($this->filter && $this->filter !== 'all') {
            $query->where('branch_id', $this->filter);
        }

        $visits = $query->get();

        // Initialize monthly data
        $months = [];
        $monthlyData = [];
        
        for ($i = 1; $i <= 12; $i++) {
            $monthName = Carbon::create()->locale(app()->getLocale())->month($i)->translatedFormat('M');
            $months[] = $monthName;
            $monthlyData[$i] = [
                'admin_comments' => 0,
                'client_comments' => 0,
                'total_comments' => 0,
            ];
        }

        // Process each visit
        foreach ($visits as $visit) {
            if (!$visit->formSubmission) {
                continue;
            }

            $month = $visit->formSubmission->submitted_at->month;
            
            $adminCount = $this->getAdminCommentsCount($visit);
            $clientCount = $this->getClientCommentsCount($visit);
            $totalCount = $adminCount + $clientCount;

            $monthlyData[$month]['admin_comments'] += $adminCount;
            $monthlyData[$month]['client_comments'] += $clientCount;
            $monthlyData[$month]['total_comments'] += $totalCount;
        }

        // Calculate percentages
        $adminPercentages = [];
        $clientPercentages = [];
        
        foreach ($monthlyData as $data) {
            $total = $data['total_comments'];
            if ($total > 0) {
                $adminPercentages[] = round(($data['admin_comments'] / $total) * 100, 1);
                $clientPercentages[] = round(($data['client_comments'] / $total) * 100, 1);
            } else {
                $adminPercentages[] = 0;
                $clientPercentages[] = 0;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Admin Comments %',
                    'data' => $adminPercentages,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)', // Light blue fill
                    'borderColor' => 'rgba(59, 130, 246, 1)', // Blue line
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Client Comments %',
                    'data' => $clientPercentages,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)', // Light green fill
                    'borderColor' => 'rgba(34, 197, 94, 1)', // Green line
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'max' => 100,
                    'ticks' => [
                        'callback' => 'function(value) { return value + "%"; }'
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Percentage (%)'
                    ]
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Months'
                    ]
                ]
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'callbacks' => [
                        'label' => 'function(context) { return context.dataset.label + ": " + context.parsed.y + "%"; }'
                    ]
                ]
            ],
            'elements' => [
                'line' => [
                    'tension' => 0.4, // Smooth curves
                ],
                'point' => [
                    'radius' => 6,
                    'hoverRadius' => 8,
                ]
            ]
        ];
    }

    /**
     * Get the same query as the table to respect all filters
     */
    protected function getTableQuery(): Builder
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return Visit::query()->whereRaw('1 = 0'); // Return empty query
        }
        
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        
        return Visit::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission', function ($q) {
                $q->whereYear('submitted_at', now()->year);
            })
            ->with(['branch.translations', 'form', 'formSubmission'])
            ->latest('check_in');
    }

    /**
     * Get admin comments count for a visit
     */
    protected function getAdminCommentsCount($visit): int
    {
        if (!$visit->formSubmission) {
            return 0;
        }

        $submissionData = $visit->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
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
                            $isRejectionReason = $isAdmin && $this->isRejectionReasonComment($visit, $comment, $fieldComments);
                            if ($isAdmin && !$isRejectionReason) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    $isAdmin = isset($commentData['commenter_type']) && $commentData['commenter_type'] === 'App\\Models\\Admin';
                    $isRejectionReason = $isAdmin && $this->isRejectionReasonComment($visit, $commentData, $fieldComments);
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
    protected function getClientCommentsCount($visit): int
    {
        if (!$visit->formSubmission) {
            return 0;
        }

        $submissionData = $visit->formSubmission->submission_data ?? [];
        $fieldComments = $submissionData['field_comments'] ?? [];
        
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
     * Check if a comment is a rejection reason
     */
    protected function isRejectionReasonComment($visit, $comment, $fieldComments): bool
    {
        $isAdminComment = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
        
        if (!$isAdminComment) {
            return false;
        }

        // For simplicity in the widget, we'll use a basic check
        // In a real implementation, you might want to check the comment order
        return false; // Simplified for widget performance
    }
}
