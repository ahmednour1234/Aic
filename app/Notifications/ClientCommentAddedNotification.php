<?php
namespace App\Notifications;
use App\Models\Visit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Filament\Notifications\Notification as FilamentNotification;
class ClientCommentAddedNotification extends Notification
{
    use Queueable;
    protected $visit;
    protected $comment;
    protected $clientName;
    protected $fieldId;
    protected $optionIndex;
    
    public function __construct(Visit $visit, $comment, $clientName, $fieldId = null, $optionIndex = null)
    {
        $this->visit = $visit;
        $this->comment = $comment;
        $this->clientName = $clientName;
        $this->fieldId = $fieldId;
        $this->optionIndex = $optionIndex;
    }
    public function via($notifiable)
    {
        return ['database'];
    }
    public function toDatabase($notifiable)
    {
        // Build URL with auto-scroll parameters
        $url = route('filament.admin.resources.visits.form-submission', ['record' => $this->visit->id]);
        
        if ($this->fieldId) {
            $params = [
                'comment_field' => $this->fieldId,
                'auto_scroll' => 'true'
            ];
            
            if ($this->optionIndex !== null) {
                $params['comment_option'] = "option_{$this->optionIndex}";
            }
            
            $url .= '?' . http_build_query($params);
        }
        
        return FilamentNotification::make()
            ->title(__('New Comment Added By ' . $this->visit->client->name))
            ->body($this->comment)
            ->icon('heroicon-o-document-text')
            ->iconColor('success')
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label(__('View'))
                    ->link()
                    ->url($url)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
