<?php

use App\Http\Controllers\ConciliacaoController;
use Illuminate\Support\Facades\Route;

Route::prefix('conciliacao')->name('conciliacao.')->group(function () {
    Route::get('/', [ConciliacaoController::class, 'index'])->name('index');
    Route::get('/filtro', [ConciliacaoController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [ConciliacaoController::class, 'removerFiltro'])->name('removerFiltro');
    Route::post('importar', [ConciliacaoController::class, 'importar'])->name('importar');
    Route::post('lancamentos/{lancamento}/conciliar', [ConciliacaoController::class, 'conciliar'])->name('conciliar');
    Route::post('lancamentos/{lancamento}/ignorar', [ConciliacaoController::class, 'ignorar'])->name('ignorar');
});
