<?php

use App\Http\Controllers\RelatorioAproveitamentoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('relatorio-aproveitamento', [RelatorioAproveitamentoController::class, 'index'])
        ->name('relatorio_aproveitamento.index');
    Route::get('relatorio-aproveitamento/export/excel', [RelatorioAproveitamentoController::class, 'exportExcel'])->name('relatorio_aproveitamento.export_excel');
    Route::get('relatorio-aproveitamento/export/pdf', [RelatorioAproveitamentoController::class, 'exportPdf'])->name('relatorio_aproveitamento.export_pdf');
});
