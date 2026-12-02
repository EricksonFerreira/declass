<?php

use App\Http\Controllers\RenegociacaoController;
use Illuminate\Support\Facades\Route;

Route::prefix('financeiro/renegociacao')->name('renegociacao.')->group(function () {
    Route::get('/', [RenegociacaoController::class, 'index'])->name('index');
    Route::get('/filtro', [RenegociacaoController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [RenegociacaoController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('/nova', [RenegociacaoController::class, 'create'])->name('create');
    Route::post('/', [RenegociacaoController::class, 'store'])->name('store');
    Route::post('/{id}/cancelar', [RenegociacaoController::class, 'cancelar'])->name('cancelar');
});
