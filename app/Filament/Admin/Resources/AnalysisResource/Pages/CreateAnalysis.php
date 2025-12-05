<?php
namespace App\Filament\Admin\Resources\AnalysisResource\Pages;
use App\Filament\Admin\Resources\AnalysisResource;
use App\Models\Manager\Manager;
use App\Notifications\AnalysisCreatedNotification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Notification;
class CreateAnalysis extends CreateRecord
{
    protected static string $resource = AnalysisResource::class;
    protected function afterCreate(): void
    {
        $managers = Manager::whereHas('branches', function ($query) {
            $query->where('branches.id', $this->record->branch_id);
        })->get();
        Notification::send($managers, new AnalysisCreatedNotification($this->record));
    }
}
