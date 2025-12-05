<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->segment(1), [
            'livewire', 'admin', 'storage', 'select-language', 'client', 'api'
        ]))
            return $next($request);
        if (in_array($request->segment(1), array_keys(config('app.locales')))){
            session()->put('locale', $request->segment(1));
        }else{
            if (!session()->has('locale'))
                session()->put('locale', config('app.locale'));
            return redirect('/' . session('locale') . "/" . $request->path());
        }
        app()->setLocale(session('locale'));
        \URL::defaults(['locale' => session('locale')]);
        if ($request->get('fallbackPlaceholder'))
            return redirect('/' . $request->get('fallbackPlaceholder'));
        return $next($request);
    }
}
