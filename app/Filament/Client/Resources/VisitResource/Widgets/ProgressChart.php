<?php

namespace App\Filament\Client\Resources\VisitResource\Widgets;

use App\Models\Visit;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ProgressChart extends ChartWidget
{
    protected static ?string $heading = 'Average Score Progress by Month';

    protected static ?int $sort = 2;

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
                'total_score' => 0,
                'count' => 0,
                'average_score' => 0,
            ];
        }

        // Process each visit
        foreach ($visits as $visit) {
            if (!$visit->formSubmission) {
                continue;
            }

            $month = $visit->formSubmission->submitted_at->month;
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
                    'label' => 'Average Score',
                    'data' => $averageScores,
                    'backgroundColor' => 'rgba(168, 85, 247, 0.1)', // Light purple fill
                    'borderColor' => 'rgba(168, 85, 247, 1)', // Purple line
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
                        'text' => 'Average Score (%)'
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
}
