<?php

use App\Http\Controllers\ChequeController;
use Illuminate\Support\Facades\Route;

Route::prefix('cheque')->name('cheque.')->group(function () {
    Route::get('/', [ChequeController::class, 'index'])->name('index');
    Route::get('/filtro', [ChequeController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [ChequeController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('novo', [ChequeController::class, 'create'])->name('create');
    Route::post('/', [ChequeController::class, 'store'])->name('store');
    Route::post('{cheque}/transicionar', [ChequeController::class, 'transicionar'])->name('transicionar');
    Route::delete('{cheque}', [ChequeController::class, 'destroy'])->name('destroy');
});
