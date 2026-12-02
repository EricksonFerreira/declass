<?php

use App\Http\Controllers\RelatorioTransporteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('relatorio-transporte', [RelatorioTransporteController::class, 'index'])
        ->name('relatorio_transporte.index');
    Route::get('relatorio-transporte/export/excel', [RelatorioTransporteController::class, 'exportExcel'])->name('relatorio_transporte.export_excel');
    Route::get('relatorio-transporte/export/pdf', [RelatorioTransporteController::class, 'exportPdf'])->name('relatorio_transporte.export_pdf');
});
