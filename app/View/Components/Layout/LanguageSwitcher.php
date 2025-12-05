<?php
namespace App\View\Components\Layout;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
class LanguageSwitcher extends Component
{
    public string $route;
    public function __construct()
    {
        $this->route = request()->route()?->getName() ?: "site.index";
    }
    public function render(): View|Closure|string
    {
        return view('components.layout.language-switcher');
    }
}
