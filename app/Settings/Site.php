<?php
namespace App\Settings;
use App\Helpers\TranslatableSettings;
use Spatie\LaravelSettings\Settings;
class Site extends Settings
{
    use TranslatableSettings;
    private array $translatable = [
        'fav_icon', 'logo', 'mobile_logo', 'footer_logo', 'address', 'footer_description', 'company_profile'
    ];
    private array $uploads = [
        'fav_icon', 'logo', 'mobile_logo', 'footer_logo', 'company_profile'
    ];
    public function translatable()
    {
        return $this->translatable;
    }
    public function uploads(){
        return $this->uploads;
    }
    public ?string $fav_icon;
    public ?array $logo;
    public ?array $mobile_logo;
    public ?array $footer_logo;
    public ?array $address;
    public ?string $address_map_link;
    public bool $maintenance;
    public ?array $footer_description;
    public ?string $email;
    public ?string $phone;
    public ?string $phone_2;
    public ?string $facebook_link;
    public ?string $instagram_link;
    public ?string $twitter_link;
    public ?string $youtube_link;
    public ?string $linkedin_link;
    public ?string $whatsapp_link;
    public ?string $app_store_link;
    public ?string $play_store_link;
    public ?string $app_gallery_link;
    public ?array $company_profile;
    public ?string $captcha_secret_key;
    public ?string $captcha_site_key;
    public bool $enable_captcha;
    public static function group(): string
    {
        return 'site';
    }
}
