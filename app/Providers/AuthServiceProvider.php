<?php
namespace App\Providers;
use App\View\Components\Layout\HeaderImage;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        \App\Models\Admin::class => \App\Policies\AdminPolicy::class,
        \App\Models\Client::class => \App\Policies\ClientPolicy::class,
        \App\Models\Analysis::class => \App\Policies\AnalysisPolicy::class,
        \App\Models\Visit::class => \App\Policies\VisitPolicy::class,
        \App\Models\Branch\Branch::class => \App\Policies\Branch\BranchPolicy::class,
        \App\Models\Manager\Manager::class => \App\Policies\Manager\ManagerPolicy::class,
        \App\Models\Translation\Translation::class => \App\Policies\Translation\TranslationPolicy::class,
        \App\Models\Translation\TranslationCategory::class => \App\Policies\Translation\TranslationCategoryPolicy::class,
        \App\Models\Form::class => \App\Policies\FormPolicy::class,
        \Awcodes\Curator\Models\Media::class => \App\Policies\MediaPolicy::class,
        \App\Models\FileExtension::class => \App\Policies\FileExtensionPolicy::class,
        \Spatie\Permission\Models\Role::class => \App\Policies\RolePolicy::class,
        \OwenIt\Auditing\Models\Audit::class => \App\Policies\AuditPolicy::class,
    ];
    public function boot(): void
    {
    }
}
