<?php

use App\Http\Controllers\ImportacaoAlunosController;
use Illuminate\Support\Facades\Route;

Route::prefix('importacao')->name('importacao.')->group(function () {
    Route::get('/', [ImportacaoAlunosController::class, 'index'])->name('index');
    Route::get('modelo', [ImportacaoAlunosController::class, 'modelo'])->name('modelo');
    Route::post('preview', [ImportacaoAlunosController::class, 'preview'])->name('preview');
    Route::post('confirmar', [ImportacaoAlunosController::class, 'confirmar'])->name('confirmar');
});
