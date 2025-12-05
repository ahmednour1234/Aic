<?php
namespace App\Filament\Admin\Resources\AdminResource\Pages;
use App\Filament\Admin\Resources\AdminResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditAdmin extends EditRecord
{
    protected static string $resource = AdminResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_audits')
                ->label(__('View Audit Logs'))
                ->icon('heroicon-o-clock')
                ->color('info')
                ->modalHeading(__('Audit Logs: :name', ['name' => $this->record->name]))
                ->modalContent(view('filament.components.livewire-wrapper', [
                    'component' => 'admin-audit-logs',
                    'params' => ['admin' => $this->record]
                ]))
                ->modalWidth('7xl')
                ->slideOver(),
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['password_confirmation']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        return $data;
    }
}
