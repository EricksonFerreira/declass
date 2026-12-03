<?php

use App\Http\Controllers\ReguaCobrancaController;
use Illuminate\Support\Facades\Route;

Route::prefix('financeiro/regua-cobranca')->name('regua_cobranca.')->group(function () {
    Route::get('/', [ReguaCobrancaController::class, 'index'])->name('index');
    Route::get('nova', [ReguaCobrancaController::class, 'create'])->name('create');
    Route::get('filtro', [ReguaCobrancaController::class, 'filtro'])->name('filtro');
    Route::get('removerfiltro', [ReguaCobrancaController::class, 'removerFiltro'])->name('removerFiltro');
    Route::post('/', [ReguaCobrancaController::class, 'store'])->name('store');
    Route::get('{id}/editar', [ReguaCobrancaController::class, 'edit'])->name('edit');
    Route::put('{id}', [ReguaCobrancaController::class, 'update'])->name('update');
    Route::delete('{id}', [ReguaCobrancaController::class, 'destroy'])->name('destroy');
});
