<?php

use App\Http\Controllers\HorarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('horarios')->name('horarios.')->group(function () {
    Route::get('/', [HorarioController::class, 'index'])->name('index');
    Route::get('/filtro', [HorarioController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], '/removerfiltro', [HorarioController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('exportar', [HorarioController::class, 'exportar'])->name('exportar');
    Route::put('{turma}/vincular', [HorarioController::class, 'vincular'])->name('vincular');
    Route::post('gerar', [HorarioController::class, 'gerarTodas'])->name('gerar_todas');
    Route::post('{turma}/gerar', [HorarioController::class, 'gerar'])->name('gerar');
});
