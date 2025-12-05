<?php
namespace App\View\Components\Layout;
use App\Models\Menu\Menu;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
class TopHeaderMenu extends Component
{
    public ?Menu $menu = null;
    public function __construct()
    {
        $this->menu = Menu::where([
            'category' => Menu::TOP_HEADER_MENU,
        ])->active()->first();
    }
    public function render(): View|Closure|string
    {
        return view('components.layout.top-header-menu');
    }
}
