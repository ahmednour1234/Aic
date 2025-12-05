<?php
namespace App\Filament\Admin\Widgets;
use App\Models\Admin;
use App\Models\Analysis;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Manager\Manager;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class SystemOverviewWidget extends BaseWidget
{
    use HasWidgetShield;
    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';
    protected function getStats(): array
    {
        $admin = auth('admin')->user();
        
        // Eager load admin relationships once
        if ($admin && !$admin->is_super_admin) {
            $admin->load(['branches', 'clients']);
        }
        
        $adminQuery = Admin::query();
        $clientQuery = Client::query();
        $branchQuery = Branch::query();
        $managerQuery = Manager::query();
        $analysisQuery = Analysis::query();
        
        if (!$admin->is_super_admin) {
            $adminBranchIds = $admin->branches->pluck('id');
            $clientIds = $admin->clients->pluck('id');
            
            $clientQuery->whereIn('clients.id', $clientIds);
            $branchQuery->whereIn('branches.id', $adminBranchIds);
            $managerQuery->whereHas('branches', function ($q) use ($adminBranchIds) {
                $q->whereIn('branches.id', $adminBranchIds);
            });
            $analysisQuery->whereIn('branch_id', $adminBranchIds);
        }
        
        // Execute all count queries
        $adminCount = $adminQuery->count();
        $adminActiveCount = (clone $adminQuery)->where('status', 'active')->count();
        $clientCount = $clientQuery->count();
        $clientActiveCount = (clone $clientQuery)->where('status', 'active')->count();
        $branchCount = $branchQuery->count();
        $branchActiveCount = (clone $branchQuery)->where('status', 'active')->count();
        $managerCount = $managerQuery->count();
        $managerActiveCount = (clone $managerQuery)->where('status', 'active')->count();
        $analysisCount = $analysisQuery->count();
        $chemicalCount = (clone $analysisQuery)->where('type_of_analysis', 'chemical')->count();
        $microCount = (clone $analysisQuery)->where('type_of_analysis', 'micro')->count();
        
        return [
            Stat::make(__('Admins'), $adminCount)
                ->description($adminActiveCount . ' ' . __('active'))
                ->descriptionIcon('heroicon-o-user-group')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3])
                ->color('primary'),
            Stat::make(__('Clients'), $clientCount)
                ->description($clientActiveCount . ' ' . __('active'))
                ->descriptionIcon('heroicon-o-building-office-2')
                ->chart([3, 5, 7, 4, 6, 8, 7, 9])
                ->color('success'),
            Stat::make(__('Branches'), $branchCount)
                ->description($branchActiveCount . ' ' . __('active'))
                ->descriptionIcon('heroicon-o-building-office')
                ->chart([5, 6, 3, 7, 4, 8, 5, 6])
                ->color('info'),
            Stat::make(__('Managers'), $managerCount)
                ->description($managerActiveCount . ' ' . __('active'))
                ->descriptionIcon('heroicon-o-users')
                ->chart([4, 6, 5, 7, 8, 6, 7, 5])
                ->color('success'),
            Stat::make(__('Analyses'), $analysisCount)
                ->description($chemicalCount . ' ' . __('chemical') . ', ' . $microCount . ' ' . __('micro'))
                ->descriptionIcon('heroicon-o-document-text')
                ->color('info'),
        ];
    }
}
