<?php
namespace App\Filament\Middlewares;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class AdminPanelVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        visitor()->visit();
        return $next($request);
    }
}
