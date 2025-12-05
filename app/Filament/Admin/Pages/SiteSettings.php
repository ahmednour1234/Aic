<?php
namespace App\Filament\Admin\Pages;
use App\Exports\SiteSettingsExport;
use App\Filament\Components\FileUpload;
use App\Filament\Components\TextInput;
use App\Settings\Site;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;
use Illuminate\Contracts\Support\Htmlable;
class SiteSettings extends SettingsPage
{
    use HasPageShield;
    protected static ?string $navigationGroup = "Settings";
    public static function getNavigationGroup(): string
    {
        return __('Settings');
    }
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string $settings = Site::class;
    public function getTitle(): string|Htmlable
    {
        return __("Site");
    }
    public static function getNavigationLabel(): string
    {
        return __("Site");
    }
    public function getHeaderActions(): array
    {
        return [
            Action::make('Export')
                ->label(__("Export"))
                ->action(function(){
                    return \Maatwebsite\Excel\Facades\Excel::download(new SiteSettingsExport, 'site-settings.xlsx');
                })
        ];
    }
    public function form(Form $form): Form
    {
        $tabs = [];
        foreach (config('app.locales') as $locale => $language){
            $tabs[] = Forms\Components\Tabs\Tab::make($language)->schema([
                Forms\Components\Grid::make()
                    ->columns(3)
                    ->schema([
                        FileUpload::make("fav_icon")
                            ->multiple(false)
                            ->label(__("Fav Icon")),
                        FileUpload::make("logo.{$locale}")
                            ->multiple(false)
                            ->label(__("Logo")),
                        FileUpload::make("footer_logo.{$locale}")
                            ->multiple(false)
                            ->label(__("Footer Logo"))
                    ]),
                Forms\Components\Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make("email")
                            ->label(__("Email"))
                            ->email(),
                        TextInput::make("phone")
                            ->label(__("Phone"))
                    ])
            ]);
        }
        return $form
            ->schema([
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\Tabs::make()
                        ->tabs($tabs)
                        ->columnSpan(1),
                    Forms\Components\Section::make()
                        ->schema([
                            TextInput::make('facebook_link')
                                ->label(__("Facebook")),
                            TextInput::make('instagram_link')
                                ->label(__("Instagram")),
                            TextInput::make('twitter_link')
                                ->label(__("Twitter")),
                            TextInput::make('youtube_link')
                                ->label(__("Youtube")),
                            TextInput::make('whatsapp_link')
                                ->label(__("Whatsapp")),
                            TextInput::make('linkedin_link')
                                ->label(__("LinkedIn")),
                        ])
                        ->columnSpan(1)
                        ->columns(1),
                ])
            ]);
    }
}
