<?php
namespace App\Filament\Client\Pages\Auth;
use App\Models\Manager\Manager;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Notifications\Notification;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
class Login extends \Filament\Pages\Auth\Login
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $data = $this->form->getState();
            $login_data = $this->getCredentialsFromFormData($data);
            
            // Check if manager exists and is active before attempting authentication
            $manager = Manager::whereEmail($login_data['email'])->first();
            if (!$manager || $manager->status !== 'active') {
                throw new AuthenticationException(__("Please Contact Admin"));
            }
            
            $response = parent::authenticate();
            $user = Filament::auth()->user();
            
            if (!$user) {
                $this->throwFailureValidationException();
            }
            
            // Double-check status after authentication (in case status changed during login)
            if ($user->status !== 'active') {
                Filament::auth()->logout();
                throw new AuthenticationException(__("Please Contact Admin"));
            }
            
            $user->ip_address = \Request::ip();
            $user->last_logged_at = Carbon::now();
            $user->save();
            
            return $response;
        }catch (ValidationException $e){
            Notification::make()
                ->title(__("Login Attempt Failed"))
                ->body(__("Either Username Or Password is Invalid"))
                ->danger()
                ->send();
            return null;
        }catch (AuthenticationException $e){
            Notification::make()
                ->title(__("Contact Administrator"))
                ->body(__("Your Account Is Inactive. Please contact the administrator."))
                ->danger()
                ->send();
            return null;
        }
    }
}
