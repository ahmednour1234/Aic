<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
class StatusChecker
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->route()->parameters() as $name => $value) {
            if ($value instanceof Model && !$value->status) {
                throw new NotFoundHttpException();
            }
        }
        return $next($request);
    }
}
