<?php

use App\Http\Controllers\CaixaController;
use Illuminate\Support\Facades\Route;

Route::prefix('caixa')->name('caixa.')->group(function () {
    Route::get('/', [CaixaController::class, 'index'])->name('index');
    Route::get('/filtro', [CaixaController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [CaixaController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('/abrir', [CaixaController::class, 'create'])->name('create');
    Route::post('abrir', [CaixaController::class, 'abrir'])->name('abrir');
    Route::post('{caixa}/movimentar', [CaixaController::class, 'movimentar'])->name('movimentar');
    Route::post('{caixa}/fechar', [CaixaController::class, 'fechar'])->name('fechar');
    Route::delete('movimentacoes/{movimentacao}', [CaixaController::class, 'destroyMovimentacao'])->name('movimentacao.destroy');
});
