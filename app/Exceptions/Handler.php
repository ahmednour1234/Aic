<?php
namespace App\Exceptions;
use App\Http\Controllers\SiteController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
        });
    }
    function render($request, Throwable $e)
    {
        if ($e instanceof ModelNotFoundException){
            if ($request->route()->getName() == "blogs.show"){
                return redirect()->route('blogs.index');
            }
        }
        if ($this->isHttpException($e)){
            if ($e->getStatusCode() == 404){
                return response()->view('errors.404', [
                    'language' => app()->getLocale(),
                ]);
            }
        }
        return parent::render($request, $e);
    }
}
