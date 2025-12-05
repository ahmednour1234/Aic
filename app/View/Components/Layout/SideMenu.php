<?php
namespace App\View\Components\Layout;
use App\Models\Menu\Menu;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
class SideMenu extends Component
{
    public Menu $menu;
    public function __construct()
    {
        $this->menu = Menu::where([
            'category' => Menu::SIDE_MENU,
        ])->active()->first();
    }
    public function render(): View|Closure|string
    {
        return view('components.layout.side-menu');
    }
}
