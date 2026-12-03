<?php

use App\Http\Controllers\BolsaSolicitacaoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('bolsas/solicitacoes', [BolsaSolicitacaoController::class, 'index'])->name('bolsa_solicitacao.index');
    Route::get('bolsas/solicitacoes/filtro', [BolsaSolicitacaoController::class, 'filtro'])->name('bolsa_solicitacao.filtro');
    Route::get('bolsas/solicitacoes/removerfiltro', [BolsaSolicitacaoController::class, 'removerFiltro'])->name('bolsa_solicitacao.removerFiltro');
    Route::put('bolsas/solicitacoes/{id}', [BolsaSolicitacaoController::class, 'update'])->name('bolsa_solicitacao.update');
});
