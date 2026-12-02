<?php

use App\Http\Controllers\PlanoContaController;
use Illuminate\Support\Facades\Route;

Route::prefix('plano-contas')->name('plano_contas.')->group(function () {
    Route::get('/', [PlanoContaController::class, 'index'])->name('index');
    Route::get('/filtro', [PlanoContaController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [PlanoContaController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('/nova', [PlanoContaController::class, 'create'])->name('create');
    Route::get('/{planoConta}/editar', [PlanoContaController::class, 'edit'])->name('edit');
    Route::post('/', [PlanoContaController::class, 'store'])->name('store');
    Route::put('{planoConta}', [PlanoContaController::class, 'update'])->name('update');
    Route::delete('{planoConta}', [PlanoContaController::class, 'destroy'])->name('destroy');
});
