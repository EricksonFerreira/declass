<?php

use App\Http\Controllers\ApiTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('configuracoes/api-tokens', [ApiTokenController::class, 'index'])->name('api_token.index');
    Route::post('configuracoes/api-tokens', [ApiTokenController::class, 'store'])->name('api_token.store');
    Route::delete('configuracoes/api-tokens/{id}', [ApiTokenController::class, 'revogar'])->name('api_token.revogar');
});
