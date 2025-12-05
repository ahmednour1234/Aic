<?php
namespace App\Filament\Admin\Resources\VisitResource\Pages;
use App\Filament\Admin\Resources\VisitResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
class EditVisit extends EditRecord
{
    protected static string $resource = VisitResource::class;
    public function mount(int | string $record): void
    {
        parent::mount($record);
        if ($this->record->isLocked()) {
            Notification::make()
                ->title(__('Cannot Edit Locked Visit'))
                ->body(__('This visit has been locked and cannot be edited.'))
                ->warning()
                ->send();
            $this->redirect(static::getResource()::getUrl('view', ['record' => $record]));
        }
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn () => !$this->record->isLocked()),
        ];
    }
}
