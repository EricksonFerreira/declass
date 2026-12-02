<?php

use App\Http\Controllers\ReguaCobrancaController;
use Illuminate\Support\Facades\Route;

Route::prefix('financeiro/regua-cobranca')->name('regua_cobranca.')->group(function () {
    Route::get('/', [ReguaCobrancaController::class, 'index'])->name('index');
    Route::post('/', [ReguaCobrancaController::class, 'store'])->name('store');
    Route::put('/{id}', [ReguaCobrancaController::class, 'update'])->name('update');
    Route::delete('/{id}', [ReguaCobrancaController::class, 'destroy'])->name('destroy');
});
