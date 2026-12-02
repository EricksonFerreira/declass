<?php

use App\Http\Controllers\WhatsappCobrancaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('financeiro/whatsapp', [WhatsappCobrancaController::class, 'index'])->name('whatsapp_cobranca.index');
    Route::post('financeiro/whatsapp/{id}/enviar', [WhatsappCobrancaController::class, 'enviar'])->name('whatsapp_cobranca.enviar');
    Route::post('financeiro/whatsapp/{id}/cancelar', [WhatsappCobrancaController::class, 'cancelar'])->name('whatsapp_cobranca.cancelar');
});
