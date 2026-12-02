<?php

use App\Http\Controllers\PlanoContaController;
use Illuminate\Support\Facades\Route;

Route::prefix('plano-contas')->name('plano_contas.')->group(function () {
    Route::get('/', [PlanoContaController::class, 'index'])->name('index');
    Route::post('/', [PlanoContaController::class, 'store'])->name('store');
    Route::put('{planoConta}', [PlanoContaController::class, 'update'])->name('update');
    Route::delete('{planoConta}', [PlanoContaController::class, 'destroy'])->name('destroy');
});
