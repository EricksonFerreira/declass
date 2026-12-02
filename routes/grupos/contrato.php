<?php

use App\Http\Controllers\ContratoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('contratos', [ContratoController::class, 'index'])->name('contrato.index');
    Route::post('contratos', [ContratoController::class, 'store'])->name('contrato.store');
    Route::get('contratos/{id}/pdf', [ContratoController::class, 'pdf'])->name('contrato.pdf');
    Route::delete('contratos/{id}', [ContratoController::class, 'cancelar'])->name('contrato.cancelar');
});
