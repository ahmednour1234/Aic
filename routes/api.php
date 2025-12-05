<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (JWT authentication required)
// These routes work with both api_admin and api_manager guards
Route::middleware(['auth:api_admin,api_manager'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/profile', [AuthController::class, 'profile']);
    
    // Visit routes
    Route::get('/visits', [\App\Http\Controllers\Api\VisitController::class, 'index']);
    Route::post('/visits', [\App\Http\Controllers\Api\VisitController::class, 'store']);
    Route::get('/visits/{visit}', [\App\Http\Controllers\Api\VisitController::class, 'show']);
    Route::put('/visits/{visit}', [\App\Http\Controllers\Api\VisitController::class, 'update']);
    Route::delete('/visits/{visit}', [\App\Http\Controllers\Api\VisitController::class, 'destroy']);
    Route::post('/visits/{visit}/check-in', [\App\Http\Controllers\Api\VisitController::class, 'checkIn']);
    
    // Form submission routes
    Route::get('/visits/{visit}/form', [\App\Http\Controllers\Api\SubmissionController::class, 'getForm']);
    Route::get('/visits/{visit}/submission', [\App\Http\Controllers\Api\SubmissionController::class, 'show']);
    Route::post('/visits/{visit}/submission', [\App\Http\Controllers\Api\SubmissionController::class, 'store']);
    Route::post('/visits/{visit}/calculate-score', [\App\Http\Controllers\Api\SubmissionController::class, 'calculateScore']);
    
    // Comment routes
    Route::post('/visits/{visit}/comments', [\App\Http\Controllers\Api\SubmissionController::class, 'addComment']);
    Route::put('/visits/{visit}/comments/{field_key}/{comment_index}', [\App\Http\Controllers\Api\SubmissionController::class, 'updateComment']);
    Route::delete('/visits/{visit}/comments/{field_key}/{comment_index}', [\App\Http\Controllers\Api\SubmissionController::class, 'deleteComment']);
    
    // Filter data routes
    Route::get('/filters/branches', [\App\Http\Controllers\Api\FilterController::class, 'getBranches']);
    Route::get('/filters/forms', [\App\Http\Controllers\Api\FilterController::class, 'getForms']);
    Route::get('/filters/clients', [\App\Http\Controllers\Api\FilterController::class, 'getClients']);
});
