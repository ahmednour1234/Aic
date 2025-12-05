<?php

use App\Models\Translation\Translation;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\VisitPdfController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Admin PDF routes
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/admin/visits/{visit}/pdf', [VisitPdfController::class, 'generateAdminPdfTcpdf'])
        ->name('admin.visit.pdf');
    Route::get('/admin/visits/{visit}/pdf-tcpdf', [VisitPdfController::class, 'generateAdminPdfTcpdf'])
        ->name('admin.visit.pdf.tcpdf');
});

// Client PDF routes  
Route::middleware(['auth:manager'])->group(function () {
    Route::get('/client/visits/{visit}/pdf', [VisitPdfController::class, 'generateClientPdfTcpdf'])
        ->name('client.visit.pdf');
    Route::get('/client/visits/{visit}/pdf-tcpdf', [VisitPdfController::class, 'generateClientPdfTcpdf'])
        ->name('client.visit.pdf.tcpdf');
});


Route::get('/admin/pdf-test', function() {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    try {
        $pdf = new \TCPDF();
        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 12);
        $pdf->Write(0, 'مرحبا بالعالم');
        $pdf->Output(storage_path('test.pdf'), 'F');
        return 'PDF generated!';
    } catch (\Throwable $e) {
        return 'Error: '.$e->getMessage();
    }
});