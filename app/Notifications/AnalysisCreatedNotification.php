<?php
namespace App\Notifications;
use App\Models\Analysis;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
class AnalysisCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    public function __construct(
        public Analysis $analysis
    ) {}
    public function via($notifiable): array
    {
        return ['database'];
    }
    public function toDatabase($notifiable): array
    {
        return FilamentNotification::make()
            ->title(__('New Analysis Added'))
            ->body(__('A new :type analysis has been added for branch :branch', [
                'type' => match($this->analysis->type_of_analysis) {
                    'chemical' => __('Chemical'),
                    'micro' => __('Micro'),
                    default => $this->analysis->type_of_analysis
                },
                'branch' => $this->analysis->branch->name ?? 'N/A'
            ]))
            ->icon('heroicon-o-document-text')
            ->iconColor('success')
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label(__('View'))
                    ->url(fn (): string => route('filament.client.pages.dashboard'))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}






