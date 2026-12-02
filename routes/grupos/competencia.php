<?php

use App\Http\Controllers\CompetenciaController;
use Illuminate\Support\Facades\Route;

Route::prefix('competencias')->name('competencia.')->group(function () {
    Route::get('/', [CompetenciaController::class, 'index'])->name('index');
    Route::post('/', [CompetenciaController::class, 'store'])->name('store');
    Route::delete('{competencia}', [CompetenciaController::class, 'destroy'])->name('destroy');
    Route::get('aluno/{aluno}', [CompetenciaController::class, 'avaliar'])->name('avaliar');
    Route::post('aluno/{aluno}', [CompetenciaController::class, 'salvarAvaliacao'])->name('avaliar.salvar');
    Route::get('aluno/{aluno}/relatorio', [CompetenciaController::class, 'relatorio'])->name('relatorio');
});
