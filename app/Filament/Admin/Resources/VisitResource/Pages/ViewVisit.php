<?php
namespace App\Filament\Admin\Resources\VisitResource\Pages;
use App\Filament\Admin\Resources\VisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
class ViewVisit extends ViewRecord
{
    protected static string $resource = VisitResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => !$this->record->isLocked()),
            Actions\Action::make('unlock')
                ->label(__('Unlock Visit'))
                ->icon('heroicon-o-lock-open')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(__('Unlock Visit'))
                ->modalDescription(__('Are you sure you want to unlock this visit? It will become editable again.'))
                ->action(function () {
                    $submission = $this->record->formSubmission;
                    if ($submission) {
                        $submissionData = $submission->submission_data ?? [];
                        $submissionData['is_locked'] = false;
                        $submission->update(['submission_data' => $submissionData]);
                    }
                    \Filament\Notifications\Notification::make()
                        ->title(__('Visit Unlocked'))
                        ->body(__('The visit has been unlocked and can now be edited.'))
                        ->success()
                        ->send();
                    $this->redirect($this->getResource()::getUrl('view', ['record' => $this->record]));
                })
                ->visible(fn () => $this->record->isLocked() && (auth()->user()->is_super_admin ?? false)),
        ];
    }
}
