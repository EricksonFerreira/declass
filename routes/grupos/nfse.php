<?php

use App\Http\Controllers\NfseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('financeiro/nfse', [NfseController::class, 'index'])->name('nfse.index');
    Route::post('financeiro/nfse/{id}/reenviar', [NfseController::class, 'reenviar'])->name('nfse.reenviar');
    Route::post('financeiro/nfse/{id}/registrar-manual', [NfseController::class, 'registrarManual'])->name('nfse.registrar-manual');
    Route::post('financeiro/nfse/{id}/cancelar', [NfseController::class, 'cancelar'])->name('nfse.cancelar');
});
