<?php

namespace App\Filament\Client\Widgets;

use App\Models\Form;
use App\Models\Visit;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class CombinedChartsWidget extends Widget
{
    protected static string $view = 'filament.client.widgets.combined-charts-simple';
    
    protected int | string | array $columnSpan = 'full';
    
    public ?string $filterBranch = 'all';
    public ?string $filterForm = 'all';
    
    protected static ?int $sort = 1;
    
    public function updatedFilterBranch()
    {
        $this->dispatch('chartsUpdated');
    }
    
    public function updatedFilterForm()
    {
        $this->dispatch('chartsUpdated');
    }

    public function getBranchFilters(): array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [];
        }

        $branches = $manager->branches->mapWithKeys(function ($branch) {
            return [$branch->id => $branch->name];
        })->toArray();

        return ['all' => __('All Branches')] + $branches;
    }

    public function getFormFilters(): array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [];
        }

        $branchIds = $manager->branches->pluck('id')->toArray();
        
        // Get all forms that have been used in visits
        $formIds = Visit::whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission')
            ->distinct()
            ->pluck('form_id')
            ->filter();
        
        $forms = Form::whereIn('id', $formIds)->get();
        
        // Handle translated titles (title is an array)
        $formOptions = [];
        foreach ($forms as $form) {
            $title = is_array($form->title) 
                ? ($form->title[app()->getLocale()] ?? $form->title['en'] ?? reset($form->title))
                : $form->title;
            $formOptions[$form->id] = $title;
        }
        
        return ['all' => __('All Forms')] + $formOptions;
    }

    protected function getFilteredQuery(): Builder
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return Visit::query()->whereRaw('1 = 0');
        }
        
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        
        $currentYear = now()->year;
        $startOfYear = Carbon::create($currentYear, 1, 1)->startOfDay();
        $endOfYear = Carbon::create($currentYear, 12, 31)->endOfDay();
        
        $query = Visit::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereNotNull('check_in')
            ->whereBetween('check_in', [$startOfYear, $endOfYear])
            ->whereHas('formSubmission')
            ->with(['branch.translations', 'form', 'formSubmission'])
            ->latest('check_in');
        
        // Apply branch filter
        if ($this->filterBranch && $this->filterBranch !== 'all') {
            $query->where('branch_id', $this->filterBranch);
        }
        
        // Apply form filter
        if ($this->filterForm && $this->filterForm !== 'all') {
            $query->where('form_id', $this->filterForm);
        }
        
        return $query;
    }

    public function getCommentDistributionData(): array
    {
        $visits = $this->getFilteredQuery()->get();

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
            if (!$visit->check_in) {
                continue;
            }

            $month = $visit->check_in->month;
            
            $adminCount = $this->getAdminCommentsCount($visit);
            $clientCount = $this->getClientCommentsCount($visit);
            $totalCount = $adminCount + $clientCount;

            $monthlyData[$month]['admin_comments'] += $adminCount;
            $monthlyData[$month]['client_comments'] += $clientCount;
            $monthlyData[$month]['total_comments'] += $totalCount;
        }

        // Calculate ratio: Client Comments / Admin Comments as percentage
        $ratios = [];
        
        foreach ($monthlyData as $data) {
            $adminCount = $data['admin_comments'];
            $clientCount = $data['client_comments'];
            
            if ($adminCount > 0) {
                // Calculate ratio and convert to percentage (capped at 100%)
                $ratio = ($clientCount / $adminCount) * 100;
                $ratios[] = min(round($ratio, 1), 100);
            } else if ($clientCount > 0) {
                // If no admin comments but have client comments, show 100%
                $ratios[] = 100;
            } else {
                // No comments at all
                $ratios[] = 0;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => __('Client/Admin Ratio'),
                    'data' => $ratios,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'borderColor' => 'rgba(34, 197, 94, 1)',
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $months,
        ];
    }

    public function getScoreProgressData(): array
    {
        $visits = $this->getFilteredQuery()->get();

        // Initialize monthly data
        $months = [];
        $monthlyData = [];
        
        for ($i = 1; $i <= 12; $i++) {
            $monthName = Carbon::create()->locale(app()->getLocale())->month($i)->translatedFormat('M');
            $months[] = $monthName;
            $monthlyData[$i] = [
                'total_score' => 0,
                'count' => 0,
            ];
        }

        // Process each visit
        foreach ($visits as $visit) {
            if (!$visit->check_in) {
                continue;
            }

            $month = $visit->check_in->month;
            $score = $visit->formSubmission->total_score ?? 0;
            
            $monthlyData[$month]['total_score'] += $score;
            $monthlyData[$month]['count'] += 1;
        }

        // Calculate average scores
        $averageScores = [];
        
        foreach ($monthlyData as $data) {
            if ($data['count'] > 0) {
                $averageScores[] = round($data['total_score'] / $data['count'], 1);
            } else {
                $averageScores[] = 0;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => __('Average Score'),
                    'data' => $averageScores,
                    'backgroundColor' => 'rgba(168, 85, 247, 0.1)',
                    'borderColor' => 'rgba(168, 85, 247, 1)',
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $months,
        ];
    }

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
                            // Admin comments are ONLY from App\Models\Admin (not Manager)
                            $isAdmin = isset($comment['commenter_type']) && 
                                       $comment['commenter_type'] === 'App\\Models\\Admin';
                            if ($isAdmin) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Admin comments are ONLY from App\Models\Admin (not Manager)
                    $isAdmin = isset($commentData['commenter_type']) &&
                               $commentData['commenter_type'] === 'App\\Models\\Admin';
                    if ($isAdmin) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }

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
                            // Client comments are from Managers (via client panel) or any non-Admin user
                            $isClient = !isset($comment['commenter_type']) || 
                                       $comment['commenter_type'] !== 'App\\Models\\Admin';
                            if ($isClient) {
                                $total++;
                            }
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Client comments are from Managers (via client panel) or any non-Admin user
                    $isClient = !isset($commentData['commenter_type']) ||
                               $commentData['commenter_type'] !== 'App\\Models\\Admin';
                    if ($isClient) {
                        $total++;
                    }
                }
            }
        }

        return $total;
    }
}
