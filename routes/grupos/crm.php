<?php

use App\Http\Controllers\CrmCaptacaoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('captacao', [CrmCaptacaoController::class, 'index'])->name('crm.index');
    Route::post('captacao/leads', [CrmCaptacaoController::class, 'store'])->name('crm.store');
    Route::get('captacao/leads/{id}', [CrmCaptacaoController::class, 'show'])->name('crm.show');
    Route::put('captacao/leads/{id}', [CrmCaptacaoController::class, 'update'])->name('crm.update');
    Route::post('captacao/leads/{id}/mover', [CrmCaptacaoController::class, 'mover'])->name('crm.mover');
    Route::post('captacao/leads/{id}/interacoes', [CrmCaptacaoController::class, 'interacao'])->name('crm.interacao');
    Route::post('captacao/etapas', [CrmCaptacaoController::class, 'storeEtapa'])->name('crm.etapas.store');
    Route::delete('captacao/etapas/{id}', [CrmCaptacaoController::class, 'destroyEtapa'])->name('crm.etapas.destroy');
});
