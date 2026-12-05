<?php

use App\Http\Controllers\ContratoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('contratos/filtro', [ContratoController::class, 'filtro'])->name('contrato.filtro');
    Route::match(['get', 'post'], 'contratos/filtro/remover', [ContratoController::class, 'removerFiltro'])->name('contrato.removerFiltro');
    Route::get('contratos', [ContratoController::class, 'index'])->name('contrato.index');
    Route::post('contratos', [ContratoController::class, 'store'])->name('contrato.store');
    Route::get('contratos/{id}/pdf', [ContratoController::class, 'pdf'])->name('contrato.pdf');
    Route::post('contratos/{id}/assinar-anexo', [ContratoController::class, 'assinarAnexo'])->name('contrato.assinar-anexo');
    Route::post('contratos/{id}/assinar-digital', [ContratoController::class, 'assinarDigital'])->name('contrato.assinar-digital');
    Route::get('contratos/{id}/anexo', [ContratoController::class, 'anexo'])->name('contrato.anexo');
    Route::delete('contratos/{id}', [ContratoController::class, 'cancelar'])->name('contrato.cancelar');
});
