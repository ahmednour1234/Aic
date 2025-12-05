<?php
namespace App\Notifications;
use App\Models\Visit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Filament\Notifications\Notification as FilamentNotification;
class FormSubmittedNotification extends Notification
{
    use Queueable;
    protected $visit;
    public function __construct(Visit $visit)
    {
        $this->visit = $visit;
    }
    public function via($notifiable)
    {
        return ['database'];
    }
    public function toDatabase($notifiable)
    {
        return FilamentNotification::make()
            ->title(__('New Inspection Score'))
            ->body(false)
            ->icon('heroicon-o-document-text')
            ->iconColor('success')
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label(__('View'))
                    ->url(fn (): string => route('filament.client.resources.visits.view', ['record' => $this->visit]))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
